#!/usr/bin/env python3
"""Teste reproduzível usando WordPress Playground descartável; nenhuma release é publicada."""
import argparse
import base64
from http.cookiejar import CookieJar
import importlib.util
import json
import os
from pathlib import Path
import shutil
import socket
import subprocess
import sys
from tempfile import TemporaryDirectory
import time
from urllib.request import build_opener, HTTPCookieProcessor
from zipfile import ZipFile, ZipInfo

ROOT = Path(__file__).resolve().parent.parent
SPEC = importlib.util.spec_from_file_location("release", ROOT / "tools/release.py")
release = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(release)


def run(cli: str) -> None:
    """Sobe site isolado, prepara release fictícia assinada, valida e testa install/update."""
    version, _, _ = release.metadata()
    major, minor, patch = map(int, version.split("."))
    next_version = f"{major}.{minor}.{patch + 1}"
    with TemporaryDirectory(prefix="cvtb-test-") as tmp:
        work = Path(tmp)
        lab = work / "lab"
        private = work / "private"
        private.mkdir(mode=0o700)
        package = release.build(lab)
        fixture = work / "fixture"
        fixture.mkdir()
        for source in [*release.source_files(), ROOT / "tools/release.py"]:
            target = fixture / source.relative_to(ROOT)
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(source, target)
        for name in ("style.css", "functions.php"):
            file = fixture / name
            file.write_text(file.read_text().replace(version, next_version, 1))
        key = private / "test-only.pem"
        subprocess.run(["openssl", "genpkey", "-algorithm", "ED25519", "-out", str(key)], check=True)
        key.chmod(0o600)
        tool = fixture / "tools/release.py"
        subprocess.run([sys.executable, str(tool), "build", "--out", str(lab)], check=True)
        next_package = lab / f"wp-convertion-theme-{next_version}.zip"
        subprocess.run([sys.executable, str(tool), "sign", "--package", str(next_package), "--key", str(key), "--out", str(lab)], check=True, stdout=subprocess.DEVNULL)
        (lab / "pub.txt").write_text(release.public_key(key))
        (lab / "settings.json").write_text(json.dumps({"baseline": version, "next": next_version}))
        data = json.loads((lab / "update.json").read_bytes())
        for name, changes in [
            ("wrong-repo", {"repository": "untrusted/theme"}),
            ("same-version", {"version": version, "package": f"{release.BASE}/releases/download/v{version}/{package.name}"}),
            ("new-php", {"requires_php": "99.0"}),
            ("new-wp", {"requires_wp": "99.0"}),
            ("bad-url", {"package": "https://attacker.invalid/test.zip"}),
            ("bad-hash", {"sha256": "a" * 64}),
        ]:
            changed = dict(data, **changes)
            path = lab / f"{name}.json"
            path.write_text(json.dumps(changed, separators=(",", ":"), sort_keys=True) + "\n")
            sig = subprocess.check_output(["openssl", "pkeyutl", "-sign", "-rawin", "-inkey", str(key), "-in", str(path)])
            (lab / f"{name}.sig").write_bytes(base64.b64encode(sig) + b"\n")
        # Os casos têm a versão correta, mas caminhos ou tipos de arquivo proibidos.
        for name, forbidden, symlink in [
            ("traversal", release.SLUG + "/../forbidden.php", False),
            ("symlink", release.SLUG + "/link.txt", True),
        ]:
            with ZipFile(next_package) as source, ZipFile(lab / (name + ".zip"), "w") as bad:
                for file in source.infolist():
                    bad.writestr(file, source.read(file.filename))
                extra = ZipInfo(forbidden)
                extra.create_system = 3
                extra.external_attr = (0o120777 if symlink else 0o100644) << 16
                bad.writestr(extra, "forbidden")
        shutil.copy2(ROOT / "tests/update-harness.php", lab / "test.php")
        # A chave privada é destruída antes de subir o servidor.
        key.unlink()
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        env = dict(os.environ)
        env["NO_PROXY"] = "127.0.0.1,localhost"
        if not os.access(Path.home(), os.W_OK):
            home = work / "home"
            home.mkdir()
            env["HOME"] = str(home)
        log = work / "server.log"
        with log.open("w") as output:
            process = subprocess.Popen([
                cli, "server", "--workers=2", f"--port={port}", f"--mount={lab}:/wordpress/theme-lab",
                "--define-bool", "CVTB_TEST_ONLY", "true",
                "--define-bool", "WP_HTTP_BLOCK_EXTERNAL", "true",
                "--define-bool", "WP_DEBUG", "true",
            ], env=env, stdout=output, stderr=subprocess.STDOUT)
            try:
                for _ in range(180):
                    if "Ready!" in log.read_text(errors="replace"):
                        break
                    if process.poll() is not None:
                        raise RuntimeError(log.read_text(errors="replace"))
                    time.sleep(1)
                else:
                    raise RuntimeError("WordPress Playground não iniciou")
                opener = build_opener(HTTPCookieProcessor(CookieJar()))
                for mode in ("install", "nokey", "test", "upgrade"):
                    response = opener.open(f"http://127.0.0.1:{port}/theme-lab/test.php?mode={mode}", timeout=120).read().decode()
                    print(mode, response)
                    if mode == "install":
                        assert response == "INSTALLED " + version
                    else:
                        result = json.loads(response)
                        if mode == "nokey":
                            assert result["theme"] == version and result["key"] is False and result["blocked"] is True
                        else:
                            assert all(value is True for value in result["tests"].values()), result
                            if mode == "upgrade":
                                assert result["version"] == next_version
            finally:
                process.terminate()
                try:
                    process.wait(timeout=10)
                except subprocess.TimeoutExpired:
                    process.kill()
                    process.wait()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--cli", default="wp-playground-cli", help="Caminho executável do WordPress Playground CLI")
    args = parser.parse_args()
    run(args.cli)
