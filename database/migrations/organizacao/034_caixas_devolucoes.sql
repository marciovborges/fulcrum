CREATE TABLE vendas_caixas_devolucoes (
 empresa_id BIGINT UNSIGNED NOT NULL,
 pagamento_id BIGINT UNSIGNED NOT NULL,
 caixa_id BIGINT UNSIGNED NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(empresa_id,pagamento_id),
 FOREIGN KEY(pagamento_id) REFERENCES vendas_pagamentos(id),
 FOREIGN KEY(empresa_id,caixa_id) REFERENCES vendas_caixas(empresa_id,id),
 CHECK(valor>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
