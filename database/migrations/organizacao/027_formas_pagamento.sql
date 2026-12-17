CREATE TABLE vendas_formas_pagamento (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(120) NOT NULL,
 modalidade ENUM('DINHEIRO','PIX','DEBITO','CREDITO','TRANSFERENCIA','BOLETO','A_PRAZO') NOT NULL,
 conta_id BIGINT UNSIGNED NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_forma_nome(empresa_id,nome),
 UNIQUE KEY uq_forma_empresa_id(empresa_id,id),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 FOREIGN KEY(conta_id) REFERENCES contas_financeiras(id),
 CHECK (ativo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
