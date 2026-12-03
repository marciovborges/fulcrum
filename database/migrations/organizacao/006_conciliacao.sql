CREATE TABLE extratos_importados (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 conta_id BIGINT UNSIGNED NOT NULL,
 origem VARCHAR(10) NOT NULL,
 identificador CHAR(64) NOT NULL,
 data_movimento DATE NOT NULL,
 descricao VARCHAR(500) NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_importacao(empresa_id,conta_id,identificador),
 UNIQUE KEY uq_extrato_empresa_conta(empresa_id,conta_id,id),
 FOREIGN KEY(empresa_id,conta_id) REFERENCES contas_financeiras(empresa_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE conciliacoes_bancarias (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 conta_id BIGINT UNSIGNED NOT NULL,
 extrato_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('BAIXA','TRANSFERENCIA') NOT NULL,
 movimento_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_extrato(extrato_id),
 UNIQUE KEY uq_movimento(empresa_id,conta_id,tipo,movimento_id),
 FOREIGN KEY(empresa_id,conta_id,extrato_id) REFERENCES extratos_importados(empresa_id,conta_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
