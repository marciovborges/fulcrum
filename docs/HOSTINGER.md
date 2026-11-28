# Implantação em diretórios separados

Copiar o conteúdo de public/ para public_html/fulcrum/ (incluindo .htaccess). Copiar app/, bootstrap/ e demais arquivos privados para fulcrum_app/, no mesmo nível de public_html/. O index.php reconhece ambas as estruturas. Preservar o .env privado existente; nunca copiar credenciais ao GitHub. Para esta atualização não há migração SQL. Fazer backup antes de substituir arquivos. Validar login, painel, administração, menu recolhível e logout. Ambiente restrito de homologação: proteção contra força bruta e testes de isolamento ainda pendentes.
