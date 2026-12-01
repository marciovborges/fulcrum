CREATE TABLE vendas_finalizacoes (
 empresa_id BIGINT UNSIGNED NOT NULL,
 venda_id BIGINT UNSIGNED NOT NULL,
 titulo_id BIGINT UNSIGNED NOT NULL,
 local_id BIGINT UNSIGNED NOT NULL,
 categoria_id BIGINT UNSIGNED NOT NULL,
 emissao DATE NOT NULL,
 vencimento DATE NOT NULL,
 total DECIMAL(15,2) NOT NULL,
 finalizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(empresa_id,venda_id),
 UNIQUE KEY uq_venda_finalizacao_titulo(titulo_id),
 FOREIGN KEY(empresa_id,venda_id) REFERENCES vendas(empresa_id,id),
 FOREIGN KEY(titulo_id) REFERENCES titulos_financeiros(id),
 CHECK(total>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
