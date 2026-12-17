CREATE TABLE contratos_itens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 servico_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(180) NOT NULL,
 descricao TEXT NULL,
 quantidade DECIMAL(18,4) NOT NULL,
 preco DECIMAL(15,2) NOT NULL,
 desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
 total DECIMAL(15,2) NOT NULL,
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 FOREIGN KEY(contrato_id) REFERENCES contratos(id),
 FOREIGN KEY(servico_id) REFERENCES estoque_servicos(id),
 INDEX idx_contrato_itens(empresa_id,contrato_id,id),
 CHECK(quantidade>0 AND preco>=0 AND desconto>=0 AND total>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
