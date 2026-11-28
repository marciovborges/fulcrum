# Provisionamento semiautomatizado
1. Cadastre a organização e anote seu ID.
2. Crie banco e usuário exclusivos no hPanel; não reutilize bancos de outros clientes.
3. Importe as migrações de organização 001 a 006 em ordem.
4. Configure DB_ORG_<id>_HOST, PORTA, NOME, USUARIO e SENHA no .env privado.
5. Use Administração da plataforma > Verificar provisionamento. O diagnóstico verifica conexão e nomes de tabelas, não identidade do tenant, colunas ou versão de esquema.
6. Vincule administrador e configure empresa e perfis pela administração existente; cadastre assinatura vigente antes de liberar acesso comercial.
Não exponha credenciais nem execute migrações sobre bancos existentes sem backup. A verificação não cria bancos nem altera dados.
