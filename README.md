# Convertion Base

**Versão:** 1.0.1 · **Contrato de apresentação:** 1.0.0 · **Licença:** GPL-2.0-or-later.

Tema clássico PHP leve para sites institucionais, compatível com o editor de blocos do WordPress. Ele define a estrutura de navegação, corpo e rodapé, com oito posições de menu, páginas, blog, pesquisa e arquivos. Funciona por si só, sem depender de plugins. Não inclui formulários comerciais, SEO, criação de tipos de conteúdo, rastreamento, gestão de loja ou instalação de plugins.

## Instalação e manutenção

1. Em um site de homologação faça backup dos arquivos e banco e registre o tema ativo.
2. Em WordPress → Aparência → Temas → Adicionar tema, instale a distribuição oficial ou envie seu ZIP. O diretório instalado e domínio de tradução desta edição são `convertion-base`.
3. Ative o tema. Configure a identidade do site, escolha a página inicial e a página do blog em Configurações → Leitura, e menu(s) em Aparência → Menus. O editor nativo de blocos permanece disponível para páginas e posts.
4. Teste o site em tela pequena, blog, arquivos, categorias, tags, pesquisa, 404, links e formulários nativos e navegação por teclado.
5. As atualizações são geridas exclusivamente pelo mecanismo nativo do WordPress quando o tema estiver disponível no diretório oficial. O administrador escolhe quando atualizar e se habilita as atualizações automáticas no painel.

Requisitos declarados: WordPress 6.6+ e PHP 7.4+. O mínimo de compatibilidade não é recomendação de segurança: mantenha as versões suportadas e atualizadas pelo fornecedor. O tema não coleta nem rastreia dados de usuários e não realiza requisições remotas próprias.

## Atenção ao migrar uma instalação anterior

Esta edição usa a pasta `convertion-base`, diferente da pasta `convertion-wp-tema-base` das distribuições anteriores. WordPress trata as pastas como temas diferentes; opções de tema, atribuição de menus, logo nativo e temas-filhos podem estar vinculados ao slug antigo.

Faça backup completo e copie/valide manualmente as configurações necessárias em homologação. Se houver tema-filho, revise seu cabeçalho `Template` e seus overrides. Preserve o tema antigo até confirmar a migração. Não há cópia, exclusão, ativação ou migração automáticas; o conteúdo de páginas/posts permanece do WordPress. O identificador lógico histórico no contrato permanece estável e não representa o novo nome de pasta.

## Mapa do código

```text
convertion-base/
  style.css                Cabeçalhos WordPress, layout, foco e responsividade
  theme.json               Configurações e estilos do editor nativo
  functions.php            Constantes e bootstrap
  header.php / footer.php  HTML e regiões de navegação/rodapé
  index.php                Grade, landmarks, hero, breadcrumbs, sidebar
  loop.php                 Páginas, posts, pesquisa, arquivos, 404
  sidebar.php              Menus laterais, widgets ou busca nativa
  comments.php             Comentários e proteção por senha
  home.php, front-page.php, page.php, single.php,
  archive.php, search.php, 404.php
                           Entradas da hierarquia nativa
  inc/setup.php            Suportes, menus, tradução e compatibilidade legada
  inc/assets.php           Enfileiramento de CSS e script nativo de comentário
  inc/integration.php      Integração opcional e fallback
  inc/contract.php         Contrato e interpretação do contexto
  assets/css/editor.css    Estilos do editor
  languages/              Modelo POT e tradução pt_BR
  screenshot.png          Captura real da aparência padrão sem recursos externos
  readme.txt               Metadados e documentação de diretório
  README.md                Guia de manutenção em português
  Contrato.md              API de apresentação
  LICENSE                  GPLv2 ou posterior
```

## Entenda as funções e os dados

O tema carrega `functions.php` e seus quatro módulos (setup, assets, integration, contract). As constantes namespaced `CONVERTION_BASE_VERSION` (versão do tema), `CONVERTION_BASE_DIR` (caminho local) e `CONVERTION_BASE_URI` (URL pública do tema) permitem atualizar referências sem repetir valores.

### Recursos nativos (inc/setup.php e inc/assets.php)

| Função | O que faz / dados importantes |
|---|---|
| `convertion_base_setup()` | No hook `after_setup_theme`, carrega tradução e declara suporte a título, imagem destacada, logo, fundo personalizado, feeds, HTML5, alinhamentos, embeds responsivos, estilos do editor de blocos e oito menus. |
| `convertion_base_content_width()` | Define `$GLOBALS['content_width']` inicialmente 760, filtrável por `convertion_base_content_width`. Limita o tamanho esperado do conteúdo nativo. |
| `cvtb_legacy_locations($locations)` | Compatibilidade de leitura: quando `$locations` for array, associa os índices antigos `primary` e `footer` às novas posições se elas não estiverem definidas. `$old`, `$new` são os nomes das posições. Não grava opções. |
| `convertion_base_widgets()` | Registra a área nativa `convertion-base-sidebar` para widgets de blog/artigos; os wrappers mantêm o HTML semântico. |
| `convertion_base_enqueue_assets()` | Carrega estilo do pai, estilo do filho depois do pai (se houver) e `comment-reply` quando comentários encadeados estiverem habilitados. Versão do CSS acompanha a versão do código. |

As posições de menu são `header_primary`, `header_secondary`, `header_auxiliary`, `mobile_primary`, `sidebar_primary`, `sidebar_secondary`, `footer_primary` e `footer_secondary`. IDs são parte do contrato: não renomeie sem migração.

### Integração (inc/integration.php)

| Função | O que faz / dados importantes |
|---|---|
| `convertion_base_integration_contract()` | Descreve os nomes históricos do tema, versão do contrato, regiões, slots e hooks de extensibilidade. |
| `convertion_base_render_region($region)` | Só dispara ação para uma região permitida: `site_header`, `site_main`, `site_footer`. `$allowed` é a lista de segurança. |
| `cvtb_ready()` | Obtém `$status` pelo filtro do editor; exige função de manifesto existente, estado `active` e versão compatível do contrato. |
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

Veja [Contrato.md](Contrato.md) para os hooks específicos e o formato detalhado do manifesto do editor. IDs e regiões são estáveis para contrato 1.x; não duplique conteúdo nem altere a precedência da resolução dentro do tema. A interface é reconhecida pela função e filtros registrados; não depende do nome do plugin ou da sua pasta.


### Templates e variáveis principais

- `header.php` inicia HTML, declara idioma, viewport, `wp_head`, `wp_body_open`, link de acessibilidade, hooks de região e fallback de logo/menu. `$menu` percorre posições superiores.
- `index.php` é o *layout* central: `$layout` é o resultado de `cvtb_plan`, contendo `width`, `sidebar`, `breadcrumb`, `slots`, `popups`. Renderiza o corpo e sua sidebar; breadcrumb só aparece se habilitado e não for a home inicial. Conteúdo do editor prevalece; se vazio, chama `loop.php`.
- `loop.php` verifica 404, busca, arquivo, singular e listagem. `$blog` é ID da página definida para posts; `$title` é título atual (ou Sem título). Exibe imagem, data, autor, categorias, tags, conteúdo, comentários ou resumo/paginação nativos.
- `sidebar.php` tenta o modelo do editor, depois menus, widgets nativos e, na ausência deles, busca. `footer.php` encerra documento, oferece modelo do editor ou menus/identidade, dispara `wp_footer`. `comments.php` protege conteúdo por senha, exibe comentários e formulário nativos conforme configurações.
- `home.php`, `front-page.php`, `page.php`, `single.php`, `archive.php`, `search.php`, `404.php` delegam a `index.php`; os contextos do WP continuam distintos, inclusive status 404.
- `style.css` fornece grade fluida de 12 colunas, classes `.cv-full`, `.cv-right`, `.cv-left`, menus, larguras acessíveis, foco visível e links para leitor de tela. `theme.json` v3 estabelece largura, cores tipográficas e estilos nativos, mantendo o tema neutro.

## Traduções e contribuição

Os textos de origem são em inglês, translatáveis via gettext com domínio `convertion-base`. A tradução brasileira em `languages/pt_BR.po` e `.mo` acompanha o tema. Ao alterar um texto, use as funções `__`, `esc_html__`, `esc_attr__` e as variantes de impressão com domínio literal. Inclua comentários de tradutor para placeholders e regenere o POT/catálogos. Não traduza identificadores do contrato.

Use tema filho com `Template: convertion-base` para personalizar CSS e templates sem perder alterações na próxima atualização. Em PRs, use commits pequenos, explique a mudança, preserve o contrato 1.x e revise todos os contextos da hierarquia. Escape valores de saída, mantenha pontos de foco, contraste e landmarks, e preserve os hooks nativos. O tema não grava tabelas ou opções de negócio.

Teste com `WP_DEBUG` habilitado, Theme Check da equipe oficial, dados variados e teclado em diferentes tamanhos de viewport. Para relatar vulnerabilidades, comunique o mantenedor por um canal privado, sem postar dados pessoais ou credenciais em tópicos públicos. A compatibilidade com boas práticas não garante posicionamento em buscadores, aprovação de review ou segurança absoluta.

## Referências

- [Requisitos de revisão do diretório](https://make.wordpress.org/themes/handbook/review/required/)
- [Hierarquia de templates clássicos](https://developer.wordpress.org/themes/classic-themes/basics/template-hierarchy/)
- [Escape de saída em WordPress](https://developer.wordpress.org/apis/security/escaping-data/)
- [Internacionalização](https://developer.wordpress.org/themes/advanced-topics/internationalization/)
