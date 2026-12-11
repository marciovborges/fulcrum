CREATE TABLE identidade_organizacao (id TINYINT UNSIGNED NOT NULL PRIMARY KEY, organizacao_id BIGINT UNSIGNED NOT NULL, CHECK (id=1), CHECK (organizacao_id>0)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Inserir manualmente a identidade verificada deste banco antes de atualizar o PHP.
