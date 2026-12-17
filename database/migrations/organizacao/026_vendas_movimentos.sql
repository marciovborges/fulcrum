CREATE TABLE vendas_movimentos (
 empresa_id BIGINT UNSIGNED NOT NULL,
 venda_id BIGINT UNSIGNED NOT NULL,
 movimento_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(empresa_id,venda_id,movimento_id),
 UNIQUE KEY uq_venda_movimento(movimento_id),
 FOREIGN KEY(empresa_id,venda_id) REFERENCES vendas(empresa_id,id),
 FOREIGN KEY(movimento_id) REFERENCES estoque_movimentos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
