#!/usr/bin/env python3
"""Empacota a versão declarada; assina com Ed25519 somente quando explicitamente pedido."""
from __future__ import annotations
import argparse
import base64
import hashlib
import json
import re
from pathlib import Path
import subprocess
import tempfile
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

ROOT = Path(__file__).resolve().parent.parent
SLUG = "convertion-wp-tema-base"
REPOSITORY = "renanlima-convertion/wp-convertion-theme"
BASE = f"https://github.com/{REPOSITORY}"
VERSION = re.compile(r"(?:0|[1-9][0-9]{0,7})\.(?:0|[1-9][0-9]{0,7})\.(?:0|[1-9][0-9]{0,7})\Z")
MIN_VERSION = re.compile(r"(?:0|[1-9][0-9]{0,7})\.(?:0|[1-9][0-9]{0,7})(?:\.(?:0|[1-9][0-9]{0,7}))?\Z")
DER_PREFIX = bytes.fromhex("302a300506032b6570032100")


def header(style: str, field: str) -> str:
    """Lê um campo exato de style.css; exige ocorrência única."""
    found = re.findall(rf"^{re.escape(field)}:[ \t]*([^\r\n]+)$", style, re.M)
    if len(found) != 1:
        raise ValueError(f"Cabeçalho ausente ou repetido: {field}")
    return found[0].strip()


def metadata() -> tuple[str, str, str]:
    """Confere versão e requisitos do tema antes de empacotá-lo."""
    style = (ROOT / "style.css").read_text(encoding="utf-8")
    version = header(style, "Version")
    requires_wp = header(style, "Requires at least")
    requires_php = header(style, "Requires PHP")
    boot = (ROOT / "functions.php").read_text(encoding="utf-8")
    if not VERSION.fullmatch(version) or not MIN_VERSION.fullmatch(requires_wp) or not MIN_VERSION.fullmatch(requires_php):
        raise ValueError("Versão/requisitos inválidos")
    if header(style, "Update URI") != BASE or f"CONVERTION_BASE_VERSION', '{version}'" not in boot:
        raise ValueError("Update URI ou versão PHP divergente de style.css")
    return version, requires_wp, requires_php


def source_files() -> list[Path]:
    """Allowlist: somente código do tema e documentação; nunca chaves/configs/testes."""
    files = [
        *ROOT.glob("*.php"), ROOT / "style.css", ROOT / "theme.json",
        ROOT / "README.md", ROOT / "Contrato.md", ROOT / "LICENSE", ROOT / "SECURITY.md",
        *ROOT.glob("inc/*.php"), *ROOT.glob("assets/css/*.css"),
    ]
    for path in files:
        if not path.is_file() or path.is_symlink():
            raise ValueError(f"Arquivo inesperado: {path.name}")
    return sorted(set(files))


def build(out: Path) -> Path:
    """Cria ZIP de pasta canônica com nomes/data consistentes."""
    version, _, _ = metadata()
    out.mkdir(parents=True, exist_ok=True)
    package = out / f"wp-convertion-theme-{version}.zip"
    with ZipFile(package, "x", compression=ZIP_DEFLATED, compresslevel=9) as zip_file:
        for path in source_files():
            name = f"{SLUG}/{path.relative_to(ROOT).as_posix()}"
            info = ZipInfo(name, date_time=(2025, 1, 1, 0, 0, 0))
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            info.compress_type = ZIP_DEFLATED
            zip_file.writestr(info, path.read_bytes(), compresslevel=9)
    return package


def public_key(key: Path) -> str:
    """Extrai apenas os 32 bytes da chave pública Ed25519 e codifica em Base64."""
    der = subprocess.check_output(["openssl", "pkey", "-in", str(key), "-pubout", "-outform", "DER"])
    if not der.startswith(DER_PREFIX) or len(der) != len(DER_PREFIX) + 32:
        raise ValueError("A chave não é Ed25519")
    return base64.b64encode(der[len(DER_PREFIX):]).decode("ascii")


def sign(package: Path, key: Path, out: Path) -> None:
    """Produz o manifesto e assinatura separada para a mesma versão e ZIP."""
    version, requires_wp, requires_php = metadata()
    if key.resolve().is_relative_to(ROOT):
        raise ValueError("Mantenha a chave privada FORA do repositório")
    if package.name != f"wp-convertion-theme-{version}.zip":
        raise ValueError("Nome do pacote incorreto")
    with ZipFile(package, "r") as zip_file:
        expected = {f"{SLUG}/{p.relative_to(ROOT).as_posix()}": p for p in source_files()}
        names = zip_file.namelist()
        if sorted(names) != sorted(expected) or any(zip_file.read(name) != path.read_bytes() for name, path in expected.items()):
            raise ValueError("O ZIP não corresponde exatamente ao código revisado")
    pub = public_key(key)
    manifest = {
        "schema": 1,
        "repository": REPOSITORY,
        "version": version,
        "requires_wp": requires_wp,
        "requires_php": requires_php,
        "package": f"{BASE}/releases/download/v{version}/{package.name}",
        "sha256": hashlib.sha256(package.read_bytes()).hexdigest(),
    }
    out.mkdir(parents=True, exist_ok=True)
    raw_path = out / "update.json"
    sig_path = out / "update.sig"
    if raw_path.exists() or sig_path.exists():
        raise FileExistsError("Manifesto/assinatura já existem; nunca sobrescreva uma release")
    raw = json.dumps(manifest, ensure_ascii=True, separators=(",", ":"), sort_keys=True).encode("utf-8") + b"\n"
    # Assine em área temporária para não deixar release parcial em caso de falha.
    with tempfile.TemporaryDirectory() as temp:
        source = Path(temp) / "manifest.json"
        source.write_bytes(raw)
        sig = subprocess.check_output(["openssl", "pkeyutl", "-sign", "-rawin", "-inkey", str(key), "-in", str(source)])
        if len(sig) != 64:
            raise ValueError("Assinatura inválida")
    with raw_path.open("xb") as handle:
        handle.write(raw)
    with sig_path.open("xb") as handle:
        handle.write(base64.b64encode(sig) + b"\n")
    print("Manifesto:", raw_path)
    print("Assinatura:", sig_path)
    print("Chave pública (para wp-config.php):", pub)


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest="action", required=True)
    build_cmd = sub.add_parser("build", help="Empacota a versão atual")
    build_cmd.add_argument("--out", type=Path, required=True)
    key_cmd = sub.add_parser("public-key", help="Imprime somente a chave pública em Base64")
    key_cmd.add_argument("--key", type=Path, required=True)
    sign_cmd = sub.add_parser("sign", help="Assina manifesto de ZIP revisado")
    sign_cmd.add_argument("--package", type=Path, required=True)
    sign_cmd.add_argument("--key", type=Path, required=True)
    sign_cmd.add_argument("--out", type=Path, required=True)
    args = parser.parse_args()
    if args.action == "build":
        print(build(args.out))
    elif args.action == "public-key":
        if args.key.resolve().is_relative_to(ROOT):
            raise ValueError("Mantenha a chave privada FORA do repositório")
        print(public_key(args.key))
    else:
        sign(args.package, args.key, args.out)


if __name__ == "__main__":
    main()
