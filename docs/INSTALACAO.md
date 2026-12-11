# Fulcrum 0.1.0 — instalação de desenvolvimento
Requisitos: PHP 8.2+ com PDO MySQL e mbstring; MySQL 8.0+; Apache.
1. Defina o DocumentRoot como a pasta `public/`, nunca como a raiz do projeto.
2. Copie `.env.example` para `.env` e configure credenciais privadas.
3. Crie os bancos no hPanel, importe os SQL de `database/migrations/central` e `database/migrations/organizacao`.
4. Cadastre um usuário com hash criado por `password_hash()`, uma organização e o vínculo em `usuarios_organizacoes`.
5. Em desenvolvimento, execute `php tests/verificar.php`.
6. Para testar localmente, execute `php -S localhost:8000 -t public public/index.php`.
Esta versão é um protótipo: faltam proteção contra força bruta, recuperação de senha, MFA, provisionamento e conexão tenant, permissões por empresa e testes integrados. **Não usar em produção.**
