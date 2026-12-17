-- Contratos existentes permanecem na modalidade recorrente.
ALTER TABLE contratos ADD COLUMN modalidade_cobranca ENUM('RECORRENTE','ANTECIPADA') NOT NULL DEFAULT 'RECORRENTE';
CREATE TABLE contratos_parcelas (
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 numero INT UNSIGNED NOT NULL,
 parcela_id BIGINT UNSIGNED NOT NULL,
 forma_pagamento_id BIGINT UNSIGNED NOT NULL,
 observacao VARCHAR(250) NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(empresa_id,contrato_id,numero),
 UNIQUE KEY uq_contrato_parcela_financeira(empresa_id,parcela_id),
 FOREIGN KEY(empresa_id,contrato_id) REFERENCES contratos(empresa_id,id),
 FOREIGN KEY(empresa_id,parcela_id) REFERENCES parcelas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,forma_pagamento_id) REFERENCES vendas_formas_pagamento(empresa_id,id),
 CHECK(numero>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
