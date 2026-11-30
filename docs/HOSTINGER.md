# Implantação em diretórios separados

Copiar o conteúdo de public/ para public_html/fulcrum/ (incluindo .htaccess). Copiar app/, bootstrap/ e demais arquivos privados para fulcrum_app/, no mesmo nível de public_html/. O index.php reconhece ambas as estruturas. Preservar o .env privado existente; nunca copiar credenciais ao GitHub. Para esta atualização não há migração SQL. Fazer backup antes de substituir arquivos. Validar login, painel, administração, menu recolhível e logout. Ambiente restrito de homologação: proteção contra força bruta e testes de isolamento ainda pendentes.

## Transição SaaS para Proventus

Manter PROVENTUS_HABILITADO=false durante a instalação e homologação do Proventus. Após validar HTTPS, autenticação, MFA, permissões, operações com dados de teste e auditoria, configurar PROVENTUS_HABILITADO=true no ambiente privado do Fulcrum. Verificar menu de administrador, redirecionamento das rotas antigas e ausência do menu para usuários comuns. Em caso de falha, restaurar false. Não remover tabelas centrais nem credenciais compartilhadas. A CI do commit 8692ef3 aprovou as duas execuções 46357868407 e 46357861250; isso não equivale à homologação na hospedagem.
