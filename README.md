# WP Convertion Theme

**Versão:** 1.0.1 · **Contrato com Convertion Visual:** 1.0.0 · **Licença:** GPL-2.0-or-later.

O tema é o esqueleto leve do site institucional. Ele decide onde ficam navegação, corpo e rodapé, ordena as regiões e oferece uma apresentação neutra caso o plugin Convertion Visual não esteja instalado. O conteúdo é do WordPress; não fica preso dentro do tema. Identidade, modelos, regras de exibição, menus e edição visual pertencem ao plugin independente. Não é um tema de loja virtual nem substitui um plugin de SEO, servidor, backup ou segurança.

## Instalação e uso

Requisitos de execução declarados: WordPress 6.6+ e PHP 7.4+. Para atualizações verificadas, também é necessário suporte à validação Ed25519 (preferencialmente extensão Sodium nativa; a implementação do próprio WordPress pode disponibilizar a função) e extensão ZipArchive. Use sempre versões do WordPress e PHP ainda suportadas pelo fornecedor; o requisito mínimo de compatibilidade não é recomendação de segurança.

1. Faça backup dos arquivos e banco, registre o tema ativo e teste em homologação.
2. Baixe o ZIP oficial da release revisada em [Releases](https://github.com/renanlima-convertion/wp-convertion-theme/releases). Se ainda não houver release assinada, o repositório disponibiliza o [ZIP inicial 1.0.1](dist/wp-convertion-theme-1.0.1.zip) e [SHA256SUMS](dist/SHA256SUMS) para bootstrap em homologação; obtenha o ZIP e confirme seu SHA-256 por um canal autenticado oficial do mantenedor antes de confiar nele. O checksum publicado junto ao ZIP ajuda a detectar corrupção, mas não é assinatura de produção nem substitui a confirmação independente de origem. A atualização automática exige provisionamento da chave pública e futuras releases assinadas. **Não use os zips de código-fonte automáticos do GitHub**: a pasta interna pode mudar e eles não são a distribuição revisada.
3. Em WordPress → Aparência → Temas → Adicionar tema → Enviar tema, instale o ZIP. O diretório instalado precisa ser `convertion-wp-tema-base` para manter menus e configurações.
4. Ative o tema. Na ausência do plugin Convertion Visual, ele exibe uma notificação e continua utilizável pelo editor nativo de blocos. Para o fluxo visual completo, instale separadamente o [Convertion Visual](https://github.com/renanlima-convertion/convertion-visual).
5. Crie duas páginas publicadas, escolha Início e Blog em Configurações → Leitura e atribua menus em Aparência → Menus. A página de posts exibe o índice, não o corpo da página. A opção de posts recentes na raiz também funciona pelo loop.
6. Teste páginas, artigos, pesquisa, arquivos, categorias, tags, 404 (inclusive o código de resposta), teclado e tela pequena.

O tema registra oito posições de menu. Quando há menus principal e móvel, a exibição alterna em 60rem para navegadores com `:has()`. Sem menus, o nome do site leva à página inicial; o logo nativo tem precedência. Em artigos e arquivos, a área central usa oito de doze colunas, intervalo de uma coluna e lateral de três colunas; em tela menor a sidebar vem abaixo. Sem menu lateral, apresenta busca.

## Atualizações sem reinstalar ZIP manualmente

A versão 1.0.0 foi entregue sem verificador. A 1.0.1 adiciona a integração com o mecanismo nativo do WordPress e pode ser instalada inicialmente por um ZIP confiável, preservando o nome da pasta. O fluxo abaixo aplica-se às próximas versões estáveis, numeradas e assinadas.

**Verificação automática:** o WordPress consulta atualizações em sua programação normal e também em Painel → Atualizações. O tema verifica a assinatura dos metadados da release estável mais recente e apresenta a nova versão **somente** se for compatível e mais recente do que a instalada.

**Instalação automática opcional:** depois de provisionar a chave e existir uma release assinada, use Aparência → Temas → Detalhes do tema → Ativar atualizações automáticas (rótulo pode variar conforme versão). Assim o próprio WordPress instala as releases válidas quando seu agendamento e permissões permitirem. A opção é voluntária e pode ser desativada. Em homologação, recomendo começar com atualização sob demanda pelo próprio painel. Sites com restrições de hospedagem, multisite, `DISALLOW_FILE_MODS` ou WP-Cron/automação bloqueados podem exigir intervenção do administrador.

### Configuração de confiança (uma única vez por chave)

O responsável pela publicação deve gerar **uma chave dedicada ao tema**, fora do repositório, em uma máquina de confiança com OpenSSL compatível com Ed25519 (1.1.1 ou posterior):

```sh
umask 077
mkdir -p "$HOME/convertion-signing"
openssl genpkey -algorithm ED25519 -aes-256-cbc -out "$HOME/convertion-signing/theme-private.pem"
python3 tools/release.py public-key --key "$HOME/convertion-signing/theme-private.pem"
```

O comando com OpenSSL pedirá uma senha para proteger a chave privada. Guarde arquivo e senha em local seguro e tenha backup offline separado. O script imprime **só a chave pública** de 32 bytes em Base64. O administrador confirma a chave pública por um canal confiável independente do GitHub (por exemplo, uma troca direta autenticada com o mantenedor). Então, em `wp-config.php`, antes do carregamento do WordPress:

```php
define( 'CVTB_UPDATE_PUBLIC_KEY', 'SUBSTITUA_PELA_CHAVE_PUBLICA_BASE64_CONFIRMADA' );
```

O exemplo acima é intencionalmente inválido. **Não coloque a chave privada no WordPress, no GitHub, em um log ou em commit.** Não há chave pública predefinida nem confiança automática na chave fornecida por um servidor remoto. Sem chave válida, sem suporte criptográfico ou sem ZipArchive, a atualização externa é bloqueada; o tema ainda funciona normalmente.

### O que protege a atualização?

- `Update URI` aponta para este repositório fixo. O filtro oficial de atualização do WordPress reconhece apenas o diretório e URI do tema.
- São consultados exclusivamente os assets `update.json` e `update.sig` em `/releases/latest/download/` do repositório. O primeiro contém versão, requisitos, endereço do ZIP e SHA-256; o segundo é uma assinatura Ed25519 em Base64 dos **bytes exatos** do JSON. Só depois de confirmar a assinatura o sistema interpreta o manifesto.
- Mesmo que a conta GitHub seja comprometida, substituir o arquivo ou o checksum publicado juntos não basta para enganar o verificador sem a chave privada. Comprometimento da chave privada, servidor ou código instalado continua sendo um risco. Assinaturas não impedem a ocultação de updates nem a reapresentação de uma versão antiga já assinada que ainda seja superior à instalada; acompanhe avisos de segurança e a versão mais recente por canal independente.
- As URLs são fixadas ao repositório e a HTTPS; redirecionamentos só para hosts GitHub de assets conhecidos, com limite, validação de TLS e proteção da API HTTP do WP. Não há tokens e nenhuma descarga iniciada a partir de endereço de terceiro no manifesto. O servidor precisa permitir HTTPS de saída para GitHub e seus CDNs; respeite políticas de rede do WordPress e da hospedagem.
- Metadados são armazenados em cache curto (15 min para resposta verificável, 10 min em falha) mas validados novamente em cada uso. Ao instalar, uma nova verificação ocorre; uma release alterada entre consulta e instalação bloqueia a tentativa.
- A URL comunicada ao WordPress é um **marcador reservado `.invalid`**, nunca o ZIP remoto. Somente o hook local pode transformar o marcador em um arquivo temporário verificado. Se o tema for inativado e o WordPress mantiver um cache antigo, a tentativa não baixa um ZIP sem verificador.
- O verificador revalida a assinatura e a versão, baixa o pacote temporário e compara SHA-256, verifica a pasta canônica, metadados, caminhos, limites de tamanho e tipo de entradas do ZIP antes que o WordPress extraia qualquer arquivo. Falha implica bloqueio. Sem downgrade.
- O WordPress conduz a atualização, suas verificações, manutenção e recursos de recuperação nativos. Isso não é backup nem garantia de rollback em qualquer falha; mantenha cópia dos arquivos e banco.
- O tema, quando não está ativo nem é o pai de um tema filho ativo, não executa seu PHP. Nesse estado, ele não oferece novas atualizações pelo seu próprio código. O marcador **falha fechado** para caches antigos; reative em homologação para verificar ou faça atualização manual por ZIP oficial verificado.

### Publicar uma nova versão

Mantenedor:

1. Abra uma branch, revise as mudanças e rode os testes em WordPress de homologação com e sem Convertion Visual. Registre versão testada, ambiente e limitações. Aumente `Version` no `style.css` e `CONVERTION_BASE_VERSION` em `functions.php` para a mesma nova versão estável (por exemplo 1.0.2). Mantenha o contrato 1.0.0 para mudanças compatíveis; alterações incompatíveis precisam ser coordenadas com o plugin.
2. Faça merge e crie um tag Git `vX.Y.Z` que aponte para o commit revisado. Empacote usando Python 3.9+ (não requer pacotes externos):
   ```sh
   python3 tools/release.py build --out ../dist/X.Y.Z
   ```
   A pasta de saída deve ser nova. O script inclui somente arquivos de runtime e documentação, não a pasta Git, testes, configs, ZIPs, logs ou chaves.
3. Em máquina confiável com a chave privada fora do checkout, verifique o código e execute:
   ```sh
   python3 tools/release.py sign --package ../dist/X.Y.Z/wp-convertion-theme-X.Y.Z.zip --key "$HOME/convertion-signing/theme-private.pem" --out ../dist/X.Y.Z
   ```
   Substitua X.Y.Z pela versão real. O script exige que os arquivos do ZIP correspondam aos arquivos revisados do checkout e assina os bytes do manifesto.
4. Crie uma release **rascunho** no GitHub para o tag exato; anexe os três arquivos: `wp-convertion-theme-X.Y.Z.zip`, `update.json`, `update.sig`. Confirme a revisão e os assets; só então publique como release estável/latest. Não marque pré-release como latest nem reutilize tags ou assets de versão já publicada. Se a segurança exigir correção, publique outra versão.
5. Teste uma instalação anterior com a chave pública configurada e atualizações automáticas desativadas. Confirme o aviso e atualização nativa, a pasta do tema, menus e conteúdo. Só então habilite autoatualização em ambientes que optarem por isso.

Nenhum commit dispara automaticamente distribuição em produção. GitHub Actions pode executar lint/testes de PR, mas não deve ter a chave privada offline. Releases deliberadas e assinadas são a barreira entre um merge e uma atualização que pode executar código em vários sites.

**Formato técnico do manifesto (exemplo não assinado; não use para instalar):**

```json
{
  "schema": 1,
  "repository": "renanlima-convertion/wp-convertion-theme",
  "version": "1.0.2",
  "requires_wp": "6.6",
  "requires_php": "7.4",
  "package": "https://github.com/renanlima-convertion/wp-convertion-theme/releases/download/v1.0.2/wp-convertion-theme-1.0.2.zip",
  "sha256": "hash SHA-256 real do ZIP (64 caracteres hexadecimais minúsculos)"
}
```

Os campos `schema`, `repository`, `version`, `requires_wp`, `requires_php`, `package` e `sha256` são obrigatórios e os tipos e URLs são validados. A assinatura é separada, de 64 bytes codificados em Base64. Não altere nem reformate o JSON depois de assinar.

**Recuperação/rotação:** se houver falha, aguarde o cache expirar, limpe a cache de updates pelo WordPress e consulte novamente. Se a release continuar indisponível, não desative a segurança. Verifique o PHP, a chave, os 3 assets e a tag. Quando necessário, restaure backup e instale um ZIP validado por canal confiável. Se a chave privada for perdida ou exposta, remova imediatamente a chave pública do wp-config dos sites, desative a autoatualização, revogue acessos ao GitHub, gere nova chave e distribua a nova chave pública por canal independente. Alterar apenas a chave em uma release não é rotação segura.

## Mapa do código

```text
convertion-wp-tema-base/
  functions.php           Carrega constantes e módulos do tema
  style.css               Cabeçalhos WordPress, layout, responsividade e acessibilidade
  theme.json              Configurações e estilos nativos do editor
  header.php / footer.php Estrutura HTML e modelos de navegação/rodapé
  index.php               Estrutura de corpo, grade, hero, breadcrumbs e sidebar
  loop.php                Conteúdo nativo de páginas, posts, busca, arquivos e 404
  sidebar.php             Menus laterais ou busca nativa
  comments.php            Comentários nativos e proteção de conteúdo por senha
  home.php / front-page.php / page.php / single.php
  archive.php / search.php / 404.php
                          Entradas da hierarquia WP que encaminham para index.php
  inc/setup.php           Recursos do WP, menus, compatibilidade legada
  inc/assets.php          CSS e comentário encadeado
  inc/integration.php     Detecta o editor e renderiza modelos com fallback
  inc/contract.php        Contrato, contexto e interpretação do manifesto do editor
  inc/updates.php         Atualizações de distribuição assinada
  assets/css/editor.css   Aparência básica no editor nativo
  tools/release.py        Empacotamento e assinatura exclusivamente do mantenedor
  tests/                 Testes isolados; não incluídos no ZIP instalável
  Contrato.md             API de integração em detalhes
  LICENSE / SECURITY.md   Licença e orientações de segurança
```

## Entenda as funções e os dados

O tema carrega `functions.php` e seus quatro módulos originais (setup, assets, integration, contract) mais atualizações. As constantes namespaced `CONVERTION_BASE_VERSION` (versão do tema), `CONVERTION_BASE_DIR` (caminho local) e `CONVERTION_BASE_URI` (URL pública do tema) permitem atualizar referências sem repetir valores.

### Recursos nativos (inc/setup.php e inc/assets.php)

| Função | O que faz / dados importantes |
|---|---|
| `convertion_base_setup()` | No hook `after_setup_theme`, carrega tradução e declara suporte a título, imagem destacada, logo, feeds, HTML5, alinhamentos, embeds responsivos, estilos do editor de blocos e oito menus. |
| `convertion_base_content_width()` | Define `$GLOBALS['content_width']` inicialmente 760, filtrável por `convertion_base_content_width`. Limita o tamanho esperado do conteúdo nativo. |
| `cvtb_legacy_locations($locations)` | Compatibilidade de leitura: quando `$locations` for array, associa os índices antigos `primary` e `footer` às novas posições se elas não estiverem definidas. `$old`, `$new` são os nomes das posições. Não grava opções. |
| `convertion_base_enqueue_assets()` | Carrega estilo do pai, estilo do filho depois do pai (se houver) e `comment-reply` quando comentários encadeados estiverem habilitados. Versão do CSS acompanha a versão do código. |

As posições de menu são `header_primary`, `header_secondary`, `header_auxiliary`, `mobile_primary`, `sidebar_primary`, `sidebar_secondary`, `footer_primary` e `footer_secondary`. IDs são parte do contrato: não renomeie sem migração.

### Integração (inc/integration.php)

| Função | O que faz / dados importantes |
|---|---|
| `convertion_base_integration_contract()` | Descreve os nomes históricos do tema, versão do contrato, regiões, slots e hooks de extensibilidade. |
| `convertion_base_render_region($region)` | Só dispara ação para uma região permitida: `site_header`, `site_main`, `site_footer`. `$allowed` é a lista de segurança. |
| `cvtb_ready()` | Obtém `$status` pelo filtro do editor; exige função de manifesto existente, estado `active` e versão compatível do contrato. |
| `cvtb_notice()` | Notifica um administrador autorizado se o editor estiver ausente, inativo ou incompatível. `$file` é o basename do plugin esperado, `$found`/ `$active` indicam se foi encontrado/ativado, `$message`, `$url`, `$label` montam a orientação e ação com nonce. Nunca instala sozinho. |
| `cvtb_plan()` | Cria e memoriza `$plan` por requisição. Começa com largura boxed, sidebar right em blog/arquivo/artigo e sem breadcrumb. Se o editor estiver pronto, obtém `$data` do manifesto e valida cada chave de layout contra `$valid`; copia os slots/popups. Em erro, mantém plano neutro. |
| `cvtb_slot($key, $model=null)` | Escolhe `$id` de um modelo explícito ou da posição indicada em `$plan`, obtém `$html` via filtros de renderização com `$context`, higieniza o HTML com `wp_kses_post` e imprime. Retorna `true` somente se houve conteúdo válido; `false` permite fallback. |
| `cvtb_menu($key)` | Primeiro tenta renderizar slot do editor; na ausência de modelo, renderiza um menu nativo atribuído à posição. Evita IDs duplicados. |

### Contrato e contexto (inc/contract.php)

| Função | O que faz / dados importantes |
|---|---|
| `convertion_base_get_contract()` | Expõe ID `convertion-wp-editor`, versão do contrato 1.0.0, versão/ID do tema, regiões, menus e capacidades suportadas. |
| `cvtb_context()` | Memoiza `$context` com `type` e `object_id` do objeto consultado. `$type` segue ordem explícita das condições WP: 404, pesquisa, blog, home estática, página, artigo, arquivos de categoria, tag, autor, data, arquivo, singular. `$extra` só acrescenta campos pelo filtro de contexto. |
| `cvtb_version_ok($value)` | Aceita apenas versões estáveis do contrato de major 1. Não interpreta versões de produto. |
| `cvtb_manifest($defaults)` | Pede manifesto ao editor com `$context`; recusa chave/versão/contexto incompatíveis. `$resolved` são regras já resolvidas pelo plugin. `$slots` mapeia IDs de modelos de navegação/corpo/rodapé, `$layout` é o modelo de layout; `$settings` obtém configurações de layout via filtro. `$plan` recebe somente os campos de layout permitidos, IDs saneados e `$popups` únicos válidos. |
| `cvtb_model_id($value)` | Aceita identificadores alfanuméricos, hífen e sublinhado de 1 a 128 caracteres; devolve string vazia se inválido. |
| `cvtb_popup()` | No `wp_footer`, percorre IDs dos popups resolvidos e usa `cvtb_slot` para renderização individual. |

Veja [Contrato.md](Contrato.md) para os hooks específicos e o formato detalhado do manifesto do editor. IDs e regiões são estáveis para contrato 1.x; não duplique conteúdo nem altere a precedência da resolução dentro do tema. O nome público é Convertion Visual, mas a pasta e o basename históricos do plugin permanecem `convertion-editor-visual/convertion-editor-visual.php` para preservar a compatibilidade de instalações existentes.

### Atualizações (inc/updates.php)

| Constante | Significado |
|---|---|
| `CVTB_UPDATE_REPOSITORY` | Nome fixo do proprietário/repositório autorizado. |
| `CVTB_UPDATE_SLUG` | Pasta instalada que o atualizador deve proteger. |
| `CVTB_UPDATE_BASE` | URL HTTPS canônica do repositório. |
| `CVTB_UPDATE_MARKER` | Marcador não baixável, associado à versão, para exigir o verificador local. |
| `CVTB_UPDATE_CACHE` | Nome do transient de rede com bytes assinados. |
| `CVTB_UPDATE_MAX_ZIP` | Limite de 20 MiB do arquivo compactado. |
| `CVTB_UPDATE_PUBLIC_KEY` | Configuração externa do administrador. Chave pública Ed25519 em Base64; não existe valor padrão. |

| Função | O que faz / dados importantes |
|---|---|
| `cvtb_update_error($code)` | Produz um WP_Error genérico com código de diagnóstico, sem vazar respostas HTTP ou URLs temporárias. |
| `cvtb_update_key()` | Valida disponibilidade de Ed25519 e ZipArchive, decodifica a chave pública. `$key` tem 32 bytes, ou retorna false. |
| `cvtb_update_version($value,$minimum=false)` | Verifica formato estável numérico; `$minimum` permite requisitos com dois componentes. |
| `cvtb_update_package_url($version)` | Gera exclusivamente o URL do ZIP da tag versionada no repositório. |
| `cvtb_update_validate($raw,$signature,$key,$installed,$wordpress,$php)` | Verifica assinatura Ed25519 dos bytes `$raw` originais com `$key` e `$sig`, antes de ler JSON. Valida `$data` (7 campos), identidade, URL canônica, SHA-256, versão superior à `$installed` e requisitos mínimos para o WP/PHP atuais. Retorna array válido ou WP_Error. |
| `cvtb_update_safe_url($url)` | Valida esquema, host e caminho; `$parts` vem do parser WordPress; `$host` precisa ser GitHub ou CDN permitido. Rejeita portas, credenciais e fragmentos. |
| `cvtb_update_get($url,$max,$filename='')` | Usa a API HTTP segura, TLS, limites de corpo e tempo de espera. `$args` define parâmetros HTTP; `$hop` contabiliza redirects, `$response`, `$status`, `$location` são resposta, status e destino; `$filename` ativa gravação temporária. Retorna bytes, caminho verificado em tamanho ou erro. |
| `cvtb_update_manifest($fresh=false)` | `$theme` e `$installed` vêm do cadastro WP; `$fingerprint` vincula cache à chave atual; `$cache` preserva bytes assinados. Lê manifesto e assinatura, revalida e grava transient temporário. `$fresh` ignora cache na instalação. |
| `cvtb_update_response($update,$theme_data,$stylesheet,$locales)` | Hook nativo `update_themes_github.com`: para o tema/URI exatos, oferece metadados verificados e marcador de pacote; nunca força instalação automática. Respeita respostas de outros produtos. |
| `cvtb_update_check_zip($file,$data)` | Abre o ZIP sem extrair. `$seen` impede nomes repetidos, `$root` define prefixo de pasta, `$stat`, `$name`, `$total` verificam entradas e tamanho expandido, `$opsys`, `$attrs`, `$mode` rejeitam tipos Unix especiais. `$style` e os grupos de regex conferem versão, requisitos e URI. |
| `cvtb_update_download($reply,$package,$upgrader,$hook_extra)` | Intercepta o download do alvo exato. `$our_marker`, `$target` distinguem pacote próprio de outros. `$data` é manifesto novo, `$file` temporário, `$return` resultado HTTP. Compara hash e valida ZIP, apaga arquivo em falha e entrega caminho local ao instalador nativo somente em sucesso. `$upgrader` é passado pelo WordPress. |
| `cvtb_update_auto_allowed($allowed,$item)` | Hook `auto_update_theme`. Mantém decisão de autoatualização do WordPress quando a chave e marcador são válidos; bloqueia quando não são. Outros temas não são afetados. |

### Templates e variáveis principais

- `header.php` inicia HTML, declara idioma, viewport, `wp_head`, `wp_body_open`, link de acessibilidade, hooks de região e fallback de logo/menu. `$menu` percorre posições superiores.
- `index.php` é o *layout* central: `$layout` é o resultado de `cvtb_plan`, contendo `width`, `sidebar`, `breadcrumb`, `slots`, `popups`. Renderiza o corpo e sua sidebar; breadcrumb só aparece se habilitado e não for a home inicial. Conteúdo do editor prevalece; se vazio, chama `loop.php`.
- `loop.php` verifica 404, busca, arquivo, singular e listagem. `$blog` é ID da página definida para posts; `$title` é título atual (ou Sem título). Exibe imagem, data, autor, categorias, tags, conteúdo, comentários ou resumo/paginação nativos.
- `sidebar.php` tenta o modelo do editor, depois menus e busca. `footer.php` encerra documento, oferece modelo do editor ou menus/identidade, dispara `wp_footer`. `comments.php` protege conteúdo por senha, exibe comentários e formulário nativos conforme configurações.
- `home.php`, `front-page.php`, `page.php`, `single.php`, `archive.php`, `search.php`, `404.php` delegam a `index.php`; os contextos do WP continuam distintos, inclusive status 404.
- `style.css` fornece grade fluida de 12 colunas, classes `.cv-full`, `.cv-right`, `.cv-left`, menus, larguras acessíveis, foco visível e links para leitor de tela. `theme.json` v3 estabelece largura, cores tipográficas e estilos nativos, mantendo o tema neutro.

### Ferramenta de release

Em `tools/release.py`, `ROOT`, `SLUG`, `REPOSITORY`, `BASE` definem checkout, diretório canônico e URL; `VERSION` e `MIN_VERSION` validam versões; `DER_PREFIX` identifica a estrutura binária da chave pública Ed25519. Funções:

- `header(style,field)`: lê campo único dos metadados do CSS.
- `metadata()`: confere versão/requisitos e sincronismo entre arquivos PHP/CSS.
- `source_files()`: lista os arquivos de runtime autorizados, excluindo chaves e configs.
- `build(out)`: produz ZIP com nomes e datas consistentes, sem sobrescrever versões.
- `public_key(key)`: usa OpenSSL para imprimir só chave pública Base64 a partir da chave privada local.
- `sign(package,key,out)`: confere o conteúdo do ZIP contra a fonte, gera JSON determinístico com checksum, usa OpenSSL em área temporária para assinar e produz os 2 assets. Não aceita chave privada dentro do repositório.
- `main()`: interface de terminal, escolhe os subcomandos `build`, `public-key`, `sign`.

## Manutenção e contribuição

Crie tema filho com `Template: convertion-wp-tema-base` para personalizar arquivos e CSS; o CSS do filho carrega depois. Não edite os arquivos do pai diretamente na instalação, pois atualizações substituem o ZIP. A solução preserva o editor nativo. O tema não grava tabelas ou opções de negócio e não remove conteúdo ao ser trocado.

Use commits pequenos, explique o contexto nos PRs, mantenha o contrato estável, preserve escaping/sanitização em saída, capacidade e nonce nas ações administrativas e evite dependências de rede sem explicação. Teste todas as páginas e breakpoints. Vinhetas de SEO/GEO não garantem classificação. Não publique senhas, chaves, dados de clientes ou fixtures do laboratório.

Para reportar vulnerabilidade consulte [SECURITY.md](SECURITY.md), sem publicá-la em issue aberta. Veja [tests/README.md](tests/README.md) para executar o teste isolado do atualizador. O ZIP instalável não inclui testes ou scripts de release.

## Referências oficiais

- [Hierarquia de templates clássicos](https://developer.wordpress.org/themes/classic-themes/basics/template-hierarchy/)
- [Escape de saída em WordPress](https://developer.wordpress.org/apis/security/escaping-data/)
- [Filtro de atualização de tema com Update URI](https://developer.wordpress.org/reference/hooks/update_themes_hostname/)
- [Filtro antes do download do atualizador](https://developer.wordpress.org/reference/hooks/upgrader_pre_download/)
- [API HTTP segura do WordPress](https://developer.wordpress.org/reference/functions/wp_safe_remote_get/)
- [Releases do GitHub](https://docs.github.com/pt/repositories/releasing-projects-on-github/about-releases)
