# Convertion Base ↔ integrações de apresentação · Contrato implementado 1.0.0

A função convertion_base_get_contract() de inc/contract.php declara contract_id convertion-wp-editor, contract_version 1.0.0, theme.id convertion-wp-tema-base, theme.version igual à versão instalada do tema (1.0.1 nesta release) e as listas regions, menu_slots e capabilities. As versões do tema e plugin são independentes. O tema aceita versões numéricas estáveis 1.x.y do contrato. Adições compatíveis incrementam a versão menor, correções a de patch e quebras a maior.

| Região | Menus | Outras posições |
|---|---|---|
| navigation | header_primary, header_secondary, header_auxiliary, mobile_primary | content substitui o interior da navegação |
| body | sidebar_primary, sidebar_secondary | breadcrumbs, hero, content, sidebar, layout |
| footer | footer_primary, footer_secondary | content substitui o interior do rodapé |

O popup é uma lista independente no wp_footer, prioridade 5. Capacidades declaradas para integração com o plugin incluem contextual_templates, reusable_models, inclusion_exclusion_rules, device_conditions, hero, sidebar, breadcrumbs, responsive_grid e popup_insertion. A resolução e a persistência são do plugin.

## Sequência por requisição

1. Uma integração opcional registra o filtro convertion_base_editor_status e devolve um array com state igual a active e contract_version igual a 1.0.0. Deve declarar convertion_editor_get_render_manifest. A integração é detectada por interface ativa, não por nome de pasta. O tema não instala, ativa, recomenda ou consulta plugins externos nesta edição. Sem integração, utiliza a apresentação nativa.
2. convertion_base_context recebe array com type e object_id inteiro. Permite acrescentar campos, preservando os dois originais. Ordem de classificação 404, search, home (índice), front_page, page, single, category, tag, author, date, archive, singular, index. A identificação fina de busca, data ou dispositivo cabe ao Editor pelas APIs nativas.
3. O tema solicita uma vez por requisição convertion_editor_get_render_manifest($context). Retorno em array associativo PHP equivalente ao exemplo abaixo.

~~~json
{"contract_version":"1.0.0","context":{"type":"single","object_id":125},"resolved":{"navigation":{"header_primary":"model-nav-001"},"body":{"hero":"model-hero-009","breadcrumbs":"model-breadcrumb-001","sidebar":"model-sidebar-003","layout":"model-layout-002"},"footer":{"footer_primary":"model-footer-001"},"popup":[]},"device_profiles":{"desktop":{},"tablet":{},"mobile":{}}}
~~~

4. O Editor considera apenas modelos publicados. Deve aplicar exclusões e inclusão por item, contexto e site, com desempate determinístico e prioridade item > contexto > global > padrão nativo. Dispositivos e seus perfis são responsabilidade do Editor, incluindo variações de cache. O tema ignora device_profiles e consome apenas resolved. Não consulta catálogo, não armazena regras e não executa os IDs.
5. Manifesto com contexto divergente, versão inválida ou resolved não associável retorna à apresentação nativa. IDs são strings de 1 a 128 caracteres ASCII alfanuméricos, hífen ou sublinhado. A lista popup elimina IDs inválidos e repetidos. A ausência de posição ou HTML vazio conserva a alternativa nativa quando existe. A lateral nativa aceita os menus e a área de widgets convertion-base-sidebar, ou busca quando não há nenhum destes.
6. Filtro convertion_base_layout($defaults, $layout_id, $context) retorna width entre boxed e full, sidebar entre left, right e none, breadcrumb booleano. O padrão é boxed, breadcrumb falso, lateral direita para blog, arquivos e posts, ausente nos demais. Breadcrumb não aparece na primeira página do site. Se habilitado e sem modelo, usa Início e título do documento.
7. Filtro convertion_base_render_slot($html, $slot, $id, $context) recebe string vazia e retorna HTML. Filtros finais convertion_base_hero, convertion_base_sidebar e convertion_base_breadcrumbs recebem ($html, $id, $context). O tema aplica wp_kses_post. O Editor deve escapar valores, cuidar de permissões e senhas, enfileirar scripts e estilos separadamente e preservar landmarks, títulos e conteúdo quando substitui content. Formulários, SVG e scripts podem ser removidos. Não imprima diretamente nos filtros. HTML de posição completa tem prioridade e suprime as posições nativas internas.
8. Ações convertion_base_before_region e convertion_base_after_region recebem ($region, $context). Ações convertion_base_before_slot e convertion_base_after_slot recebem ($slot, $id, $context) em modelos que produzem saída. Use para observação ou decoração, sem ecoar o modelo novamente.

## Compatibilidade e decisões

Permanecem convertion_base_integration_contract(), convertion_base_render_region(), ações convertion_base_region_site_header, convertion_base_region_site_main e convertion_base_region_site_footer e pares before/after de header, content e footer com prefixo convertion_base_. A leitura de primary e footer antigos supre header_primary e footer_primary não definidos. Não associe simultaneamente o mesmo conteúdo por gancho antigo e manifesto.

A pasta oficial é convertion-base e o domínio gettext também. O identificador lógico histórico convertion-wp-tema-base foi preservado no contrato público para não quebrar integrações que já o consomem. O nome e o basename das integrações são independentes do tema. O contrato oferece apenas pontos de apresentação; interface de edição, política de consentimento, controle de foco de modal e resolução por dispositivo não são implementados no tema.
