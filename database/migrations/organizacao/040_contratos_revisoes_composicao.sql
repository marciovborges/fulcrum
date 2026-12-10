CREATE TABLE contratos_revisoes_composicao (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 competencia DATE NOT NULL,
 anterior LONGTEXT NOT NULL,
 nova LONGTEXT NOT NULL,
 motivo VARCHAR(250) NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(empresa_id,contrato_id) REFERENCES contratos(empresa_id,id),
 INDEX idx_revisoes_composicao(empresa_id,contrato_id,id),
 CHECK(DAY(competencia)=1),
 CHECK(JSON_VALID(anterior) AND JSON_VALID(nova))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
