CREATE TABLE contratos_documentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('CONTRATO','ADITIVO','PROPOSTA','RENOVACAO','DISTRATO','OUTRO') NOT NULL,
 descricao VARCHAR(180) NOT NULL,
 nome_original VARCHAR(255) NOT NULL,
 mime VARCHAR(100) NOT NULL,
 tamanho INT UNSIGNED NOT NULL,
 sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 conteudo MEDIUMBLOB NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 arquivado_em DATETIME NULL,
 FOREIGN KEY(empresa_id,contrato_id) REFERENCES contratos(empresa_id,id),
 INDEX idx_documentos_contrato(empresa_id,contrato_id,arquivado_em),
 CHECK(tamanho BETWEEN 1 AND 10485760)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
