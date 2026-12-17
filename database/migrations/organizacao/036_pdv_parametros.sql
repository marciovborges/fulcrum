CREATE TABLE vendas_pdv_parametros (
 empresa_id BIGINT UNSIGNED PRIMARY KEY,
 local_id BIGINT UNSIGNED NOT NULL,
 categoria_id BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 FOREIGN KEY (empresa_id,local_id) REFERENCES estoque_locais(empresa_id,id),
 FOREIGN KEY (empresa_id,categoria_id) REFERENCES categorias_financeiras(empresa_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
