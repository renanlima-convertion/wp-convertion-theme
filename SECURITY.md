# Segurança

Não envie credenciais, dados pessoais ou detalhes exploráveis em issues públicas.
Relate possíveis vulnerabilidades pelo recurso privado de aviso de segurança do repositório, se habilitado pelo mantenedor, ou contate o mantenedor em canal privado conhecido.

A atualização automática exige confiança inicial no ZIP instalado e na chave pública Ed25519 inserida localmente no WordPress. A chave privada fica fora do repositório, do servidor WordPress e de logs. O modo automático nunca é forçado. Não instale ZIPs gerados automaticamente de branches/tags pelo GitHub: eles não preservam necessariamente o diretório canônico. Leia o README para o protocolo de releases, rotação e recuperação.

O tema não manipula pagamentos, não contém tokens e não envia conteúdo, chaves ou dados da empresa para o GitHub. Não existe promessa de segurança absoluta. Revise commits, dependências do ambiente e backups; mantenha WordPress e PHP atualizados.
