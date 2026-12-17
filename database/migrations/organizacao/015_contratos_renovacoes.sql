CREATE TABLE contratos_renovacoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 termino_anterior DATE NOT NULL,
 termino_novo DATE NULL,
 motivo VARCHAR(250) NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX ix_renovacoes(empresa_id,contrato_id,id),
 FOREIGN KEY(empresa_id,contrato_id) REFERENCES contratos(empresa_id,id),
 CHECK(termino_novo IS NULL OR termino_novo>termino_anterior)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
