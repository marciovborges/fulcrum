CREATE TABLE vendas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 pessoa_id BIGINT UNSIGNED NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 chave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 situacao ENUM('RASCUNHO','FINALIZADA','CANCELADA') NOT NULL DEFAULT 'RASCUNHO',
 origem ENUM('ERP','PDV') NOT NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_venda_empresa_id(empresa_id,id),
 UNIQUE KEY uq_venda_chave(empresa_id,chave),
 INDEX idx_venda_situacao(empresa_id,situacao,id),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 FOREIGN KEY(pessoa_id) REFERENCES pessoas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE vendas_itens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 venda_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NULL,
 servico_id BIGINT UNSIGNED NULL,
 descricao VARCHAR(180) NOT NULL,
 quantidade DECIMAL(18,4) NOT NULL,
 preco_unitario DECIMAL(15,2) NOT NULL,
 desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
 total DECIMAL(15,2) NOT NULL,
 FOREIGN KEY(empresa_id,venda_id) REFERENCES vendas(empresa_id,id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos_empresas(empresa_id,produto_id),
 FOREIGN KEY(servico_id) REFERENCES estoque_servicos(id),
 CHECK((produto_id IS NULL) <> (servico_id IS NULL)),
 CHECK(quantidade>0 AND preco_unitario>=0 AND desconto>=0 AND total>=0),
 CHECK(total=ROUND(quantidade*preco_unitario,2)-desconto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
