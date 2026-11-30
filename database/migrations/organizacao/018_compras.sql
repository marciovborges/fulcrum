-- Compras: aplicar somente apos 017_estoque.sql em ambiente homologado.
CREATE TABLE compras_pedidos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 fornecedor_id BIGINT UNSIGNED NOT NULL,
 situacao ENUM('RASCUNHO','APROVADO','PARCIAL','RECEBIDO','CANCELADO') NOT NULL DEFAULT 'RASCUNHO',
 usuario_id BIGINT UNSIGNED NOT NULL,
 observacoes VARCHAR(1000) NOT NULL DEFAULT '',
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_compras_pedido_empresa(empresa_id,id),
 INDEX idx_compras_situacao(empresa_id,situacao,id),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 FOREIGN KEY(fornecedor_id) REFERENCES pessoas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE compras_itens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 pedido_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 quantidade DECIMAL(18,4) NOT NULL,
 recebido DECIMAL(18,4) NOT NULL DEFAULT 0,
 custo_unitario DECIMAL(18,6) NOT NULL,
 UNIQUE KEY uq_compras_item(empresa_id,pedido_id,id),
 UNIQUE KEY uq_compras_produto(pedido_id,produto_id),
 FOREIGN KEY(empresa_id,pedido_id) REFERENCES compras_pedidos(empresa_id,id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos_empresas(empresa_id,produto_id),
 CHECK(quantidade>0 AND recebido>=0 AND recebido<=quantidade AND custo_unitario>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE compras_recebimentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 pedido_id BIGINT UNSIGNED NOT NULL,
 chave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_compras_recebimento_chave(empresa_id,chave),
 UNIQUE KEY uq_compras_recebimento_pedido(empresa_id,pedido_id,id),
 FOREIGN KEY(empresa_id,pedido_id) REFERENCES compras_pedidos(empresa_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE compras_recebimentos_itens (
 empresa_id BIGINT UNSIGNED NOT NULL,
 pedido_id BIGINT UNSIGNED NOT NULL,
 recebimento_id BIGINT UNSIGNED NOT NULL,
 item_id BIGINT UNSIGNED NOT NULL,
 local_id BIGINT UNSIGNED NOT NULL,
 movimento_id BIGINT UNSIGNED NOT NULL UNIQUE,
 quantidade DECIMAL(18,4) NOT NULL,
 PRIMARY KEY(recebimento_id,item_id,local_id),
 FOREIGN KEY(empresa_id,pedido_id,recebimento_id) REFERENCES compras_recebimentos(empresa_id,pedido_id,id),
 FOREIGN KEY(empresa_id,pedido_id,item_id) REFERENCES compras_itens(empresa_id,pedido_id,id),
 FOREIGN KEY(empresa_id,local_id) REFERENCES estoque_locais(empresa_id,id),
 FOREIGN KEY(movimento_id) REFERENCES estoque_movimentos(id),
 CHECK(quantidade>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
