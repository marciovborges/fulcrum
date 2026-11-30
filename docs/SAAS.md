# Administração SaaS
Planos e assinaturas no banco central. Limites e mensalidades são configuráveis; nenhum preço comercial predefinido. A migração não altera organizações existentes. Nesta etapa não há cobrança automática nem bloqueio por assinatura. Antes de ativar limites, cadastrar planos e vincular organizações, validar concorrência e acesso. Provisionamento Hostinger permanece manual até verificar permissões de criação de bancos.

## Transição para Proventus

A opção `PROVENTUS_HABILITADO=true` no ambiente Fulcrum oculta integralmente o grupo Plataforma SaaS, sem link para o Proventus no menu, redireciona as consultas antigas de administradores e bloqueia gravações na rota SaaS antiga. O padrão é `false`, preservando o funcionamento atual. Ativar somente após homologação na Hostinger. Para reversão, voltar a `false`; os dados centrais permanecem compartilhados. Cadastros operacionais e administração de usuários não são removidos nesta etapa.
