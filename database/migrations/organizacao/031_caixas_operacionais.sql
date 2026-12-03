CREATE TABLE vendas_caixas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 conta_id BIGINT UNSIGNED NOT NULL,
 operador_id BIGINT UNSIGNED NOT NULL,
 aberto_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 fechado_em TIMESTAMP NULL,
 saldo_inicial DECIMAL(15,2) NOT NULL,
 saldo_informado DECIMAL(15,2) NULL,
 saldo_esperado DECIMAL(15,2) NULL,
 encerrado_por BIGINT UNSIGNED NULL,
 conta_aberta BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN fechado_em IS NULL THEN conta_id ELSE NULL END) STORED,
 UNIQUE KEY uq_caixa_aberto(empresa_id,conta_aberta),
 UNIQUE KEY uq_caixa_empresa_id(empresa_id,id),
 FOREIGN KEY(empresa_id,conta_id) REFERENCES contas_financeiras(empresa_id,id),
 CHECK(saldo_inicial>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE vendas_caixas_movimentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 caixa_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('SUPRIMENTO','SANGRIA') NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 motivo VARCHAR(200) NOT NULL,
 chave CHAR(64) NOT NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_caixa_operacao(empresa_id,chave),
 FOREIGN KEY(empresa_id,caixa_id) REFERENCES vendas_caixas(empresa_id,id),
 CHECK(valor>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
