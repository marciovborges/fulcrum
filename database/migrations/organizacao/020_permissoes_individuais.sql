CREATE TABLE usuarios_empresas_permissoes (
 usuario_id BIGINT UNSIGNED NOT NULL,
 empresa_id BIGINT UNSIGNED NOT NULL,
 permissao VARCHAR(100) NOT NULL,
 permitir TINYINT(1) NOT NULL,
 PRIMARY KEY(usuario_id,empresa_id,permissao),
 FOREIGN KEY(usuario_id,empresa_id) REFERENCES usuarios_empresas(usuario_id,empresa_id),
 CHECK(permitir IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
