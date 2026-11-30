-- Estoque: estrutura inicial, sem ativacao operacional.
CREATE TABLE estoque_grupos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(150) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_estoque_grupo_empresa(empresa_id,id),
 UNIQUE KEY uq_estoque_grupo_nome(empresa_id,nome),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_unidades (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 sigla VARCHAR(12) NOT NULL,
 nome VARCHAR(100) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_estoque_unidade_empresa(empresa_id,id),
 UNIQUE KEY uq_estoque_unidade_sigla(empresa_id,sigla),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_locais (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(150) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_estoque_local_empresa(empresa_id,id),
 UNIQUE KEY uq_estoque_local_nome(empresa_id,nome),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_produtos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 grupo_id BIGINT UNSIGNED NULL,
 unidade_id BIGINT UNSIGNED NOT NULL,
 codigo VARCHAR(80) NOT NULL,
 nome VARCHAR(180) NOT NULL,
 tipo ENUM('REVENDA','CONSUMO','USO_INTERNO') NOT NULL,
 estoque_minimo DECIMAL(18,4) NOT NULL DEFAULT 0,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_estoque_produto_empresa(empresa_id,id),
 UNIQUE KEY uq_estoque_produto_codigo(empresa_id,codigo),
 INDEX idx_estoque_produto_nome(empresa_id,nome),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 FOREIGN KEY(empresa_id,grupo_id) REFERENCES estoque_grupos(empresa_id,id),
 FOREIGN KEY(empresa_id,unidade_id) REFERENCES estoque_unidades(empresa_id,id),
 CHECK(estoque_minimo>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_saldos (
 empresa_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 local_id BIGINT UNSIGNED NOT NULL,
 quantidade DECIMAL(18,4) NOT NULL DEFAULT 0,
 PRIMARY KEY(empresa_id,produto_id,local_id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos(empresa_id,id),
 FOREIGN KEY(empresa_id,local_id) REFERENCES estoque_locais(empresa_id,id),
 CHECK(quantidade>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_movimentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 local_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('ENTRADA','SAIDA','AJUSTE_ENTRADA','AJUSTE_SAIDA','TRANSFERENCIA_ENTRADA','TRANSFERENCIA_SAIDA') NOT NULL,
 quantidade DECIMAL(18,4) NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 motivo VARCHAR(250) NOT NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_estoque_movimento(empresa_id,produto_id,local_id,id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos(empresa_id,id),
 FOREIGN KEY(empresa_id,local_id) REFERENCES estoque_locais(empresa_id,id),
 CHECK(quantidade>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
