# Testes do atualizador

O script usa WordPress Playground CLI descartável, PHP, OpenSSL e Python 3.9+; não requer conta GitHub, WordPress de produção, conexão real com o repositório nem chave de produção.

```sh
python3 tests/run-update-test.py --cli /caminho/para/wp-playground-cli
```

O script empacota o tema e gera uma versão superior fictícia, uma chave Ed25519 temporária (apagada antes de iniciar o serviço local), manifestos e ZIPs inválidos, e inicia um WordPress local. Não publique os arquivos temporários. O arquivo `update-harness.php` exige uma constante de teste específica e fica fora do ZIP instalável. A API HTTP do WordPress é interceptada exclusivamente no laboratório, de modo que nenhum asset de GitHub é acessado nem alterado.

Testes: instalação sem chave; assinatura correta; manifesto adulterado; assinatura/chave erradas; repositório inválido; versão repetida; PHP/WP incompatíveis; pacote/URL incorretos; ZIP com caminho fora da pasta canônica ou symlink; redirect não permitido; descoberta de atualização via WP; escopo do tema; marcador obrigatório; hash diferente; ZIP verificado; respeito ao opt-in; e instalação da versão fictícia via Theme_Upgrader nativo.

Para lint, execute `php -l` em cada arquivo PHP do tema e do laboratório. Não execute esse harness em ambiente público ou reutilize a chave gerada para produção.
