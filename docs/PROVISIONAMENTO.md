# Provisionamento semiautomatizado
1. Cadastre a organização e anote seu ID.
2. Crie banco e usuário exclusivos no hPanel; não reutilize bancos de outros clientes.
3. Utilize o procedimento de migração autorizado para a versão candidata, incluindo a identidade da organização. Não aplique manualmente migrações além da barreira operacional vigente.
4. Configure DB_ORG_<id>_HOST, PORTA, NOME, USUARIO e SENHA no .env privado.
5. Use Administração da plataforma > Verificar provisionamento. O diagnóstico valida a identidade do banco operacional e verifica os nomes das tabelas básicas. Não certifica colunas, versão integral do esquema ou disponibilidade de todos os módulos. Retorna IDENTIDADE_INVALIDA, CONEXAO_INDISPONIVEL, ESTRUTURA_INCOMPLETA ou ESTRUTURA_BASE_OK, sem expor credenciais.
6. Vincule administrador e configure empresa e perfis pela administração existente; cadastre assinatura vigente antes de liberar acesso comercial.
Não exponha credenciais nem execute migrações sobre bancos existentes sem backup. A verificação não cria bancos nem altera dados.

## Critérios de liberação
O diagnóstico ESTRUTURA_BASE_OK é necessário, mas não suficiente. Antes da liberação comercial, verificar assinatura vigente, limites do plano, identidade exclusiva do banco, migrações autorizadas, usuário master, vínculo empresarial, backup recuperável e testes funcionais. Os testes automatizados de provisionamento utilizam exclusivamente bancos descartáveis da CI e verificam autorização da plataforma, identidade incompatível e indisponibilidade de conexão.
