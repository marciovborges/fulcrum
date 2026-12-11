ALTER TABLE vendas_formas_pagamento ADD CONSTRAINT fk_forma_conta_empresa FOREIGN KEY(empresa_id,conta_id) REFERENCES contas_financeiras(empresa_id,id);
CREATE TABLE vendas_pagamentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 venda_id BIGINT UNSIGNED NOT NULL,
 forma_id BIGINT UNSIGNED NOT NULL,
 nome_forma VARCHAR(120) NOT NULL,
 modalidade ENUM('DINHEIRO','PIX','DEBITO','CREDITO','TRANSFERENCIA','BOLETO','A_PRAZO') NOT NULL,
 conta_id BIGINT UNSIGNED NULL,
 parcela_id BIGINT UNSIGNED NOT NULL,
 baixa_id BIGINT UNSIGNED NULL,
 valor DECIMAL(15,2) NOT NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_pagamento_venda(empresa_id,venda_id,id),
 UNIQUE KEY uq_pagamento_baixa(baixa_id),
 FOREIGN KEY(empresa_id,venda_id) REFERENCES vendas(empresa_id,id),
 FOREIGN KEY(empresa_id,forma_id) REFERENCES vendas_formas_pagamento(empresa_id,id),
 FOREIGN KEY(empresa_id,conta_id) REFERENCES contas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,parcela_id) REFERENCES parcelas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,baixa_id) REFERENCES baixas_financeiras(empresa_id,id),
 CHECK(valor>0),
 CHECK(baixa_id IS NULL OR conta_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
