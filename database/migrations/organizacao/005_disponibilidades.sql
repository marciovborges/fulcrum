CREATE TABLE saldos_iniciais (
 empresa_id BIGINT UNSIGNED NOT NULL,
 conta_id BIGINT UNSIGNED NOT NULL,
 data_base DATE NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 PRIMARY KEY(empresa_id,conta_id),
 FOREIGN KEY(empresa_id,conta_id) REFERENCES contas_financeiras(empresa_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE transferencias_financeiras (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 conta_origem_id BIGINT UNSIGNED NOT NULL,
 conta_destino_id BIGINT UNSIGNED NOT NULL,
 data_movimento DATE NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 estorno_de BIGINT UNSIGNED NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_transferencia_empresa(empresa_id,id),
 UNIQUE KEY uq_transferencia_estorno(estorno_de),
 INDEX idx_transferencia_data(empresa_id,data_movimento),
 FOREIGN KEY(empresa_id,conta_origem_id) REFERENCES contas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,conta_destino_id) REFERENCES contas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,estorno_de) REFERENCES transferencias_financeiras(empresa_id,id),
 CHECK(valor>0 AND conta_origem_id<>conta_destino_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
