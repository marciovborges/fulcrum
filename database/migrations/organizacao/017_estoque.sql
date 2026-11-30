-- Estoque: estrutura inicial, sem ativacao operacional.
CREATE TABLE estoque_configuracoes (
 empresa_id BIGINT UNSIGNED PRIMARY KEY,
 permite_negativo TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 CHECK(permite_negativo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_grupos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(150) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_estoque_grupo_nome(nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_unidades (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sigla VARCHAR(12) NOT NULL,
 nome VARCHAR(100) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_estoque_unidade_sigla(sigla)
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
 grupo_id BIGINT UNSIGNED NULL,
 unidade_id BIGINT UNSIGNED NOT NULL,
 codigo_referencia VARCHAR(80) NULL,
 codigo_barras VARCHAR(50) NULL,
 marca VARCHAR(100) NULL,
 modelo VARCHAR(100) NULL,
 descricao TEXT NULL,
 observacoes TEXT NULL,
 movimenta_estoque TINYINT(1) NOT NULL DEFAULT 1,
 habilita_fiscal TINYINT(1) NOT NULL DEFAULT 0,
 vendido_separadamente TINYINT(1) NOT NULL DEFAULT 1,
 comercializavel_pdv TINYINT(1) NOT NULL DEFAULT 1,
 peso_liquido DECIMAL(12,4) NULL,
 peso_bruto DECIMAL(12,4) NULL,
 largura DECIMAL(12,4) NULL,
 altura DECIMAL(12,4) NULL,
 comprimento DECIMAL(12,4) NULL,
 ncm CHAR(8) NULL,
 cest CHAR(7) NULL,
 nome VARCHAR(180) NOT NULL,
 tipo ENUM('REVENDA','CONSUMO','USO_INTERNO') NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 INDEX idx_estoque_produto_barras(codigo_barras),
 INDEX idx_estoque_produto_nome(nome),
 FOREIGN KEY(grupo_id) REFERENCES estoque_grupos(id),
 FOREIGN KEY(unidade_id) REFERENCES estoque_unidades(id),
 CHECK(peso_liquido IS NULL OR peso_liquido>=0),
 CHECK(peso_bruto IS NULL OR peso_bruto>=0),
 CHECK(largura IS NULL OR largura>=0),
 CHECK(altura IS NULL OR altura>=0),
 CHECK(comprimento IS NULL OR comprimento>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_produtos_empresas (
 empresa_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 estoque_minimo DECIMAL(18,4) NOT NULL DEFAULT 0,
 estoque_maximo DECIMAL(18,4) NULL,
 custo_aquisicao DECIMAL(18,6) NOT NULL DEFAULT 0,
 despesas_acessorias DECIMAL(18,6) NOT NULL DEFAULT 0,
 outras_despesas DECIMAL(18,6) NOT NULL DEFAULT 0,
 preco_varejo DECIMAL(15,2) NOT NULL DEFAULT 0,
 comissao DECIMAL(7,4) NOT NULL DEFAULT 0,
 PRIMARY KEY(empresa_id,produto_id),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 FOREIGN KEY(produto_id) REFERENCES estoque_produtos(id),
 CHECK(estoque_minimo>=0 AND (estoque_maximo IS NULL OR estoque_maximo>=estoque_minimo)),
 CHECK(custo_aquisicao>=0 AND despesas_acessorias>=0 AND outras_despesas>=0 AND preco_varejo>=0),
 CHECK(comissao BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_saldos (
 empresa_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 local_id BIGINT UNSIGNED NOT NULL,
 quantidade DECIMAL(18,4) NOT NULL DEFAULT 0,
 PRIMARY KEY(empresa_id,produto_id,local_id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos_empresas(empresa_id,produto_id),
 FOREIGN KEY(empresa_id,local_id) REFERENCES estoque_locais(empresa_id,id)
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
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos_empresas(empresa_id,produto_id),
 FOREIGN KEY(empresa_id,local_id) REFERENCES estoque_locais(empresa_id,id),
 CHECK(quantidade>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE estoque_transferencias (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 saida_id BIGINT UNSIGNED NOT NULL UNIQUE,
 entrada_id BIGINT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY(saida_id) REFERENCES estoque_movimentos(id),
 FOREIGN KEY(entrada_id) REFERENCES estoque_movimentos(id),
 CHECK(saida_id<>entrada_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_estornos (
 original_id BIGINT UNSIGNED PRIMARY KEY,
 compensacao_id BIGINT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY(original_id) REFERENCES estoque_movimentos(id),
 FOREIGN KEY(compensacao_id) REFERENCES estoque_movimentos(id),
 CHECK(original_id<>compensacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE estoque_fornecedores (
 empresa_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 pessoa_id BIGINT UNSIGNED NOT NULL,
 referencia VARCHAR(80) NULL,
 ultimo_custo DECIMAL(18,6) NULL,
 prazo_dias SMALLINT UNSIGNED NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 PRIMARY KEY(empresa_id,produto_id,pessoa_id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos_empresas(empresa_id,produto_id),
 FOREIGN KEY(pessoa_id) REFERENCES pessoas(id),
 CHECK(ultimo_custo IS NULL OR ultimo_custo>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE estoque_tabelas_precos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(150) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_tabela_empresa_id(empresa_id,id),
 UNIQUE KEY uq_tabela_nome(empresa_id,nome),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE estoque_precos (
 empresa_id BIGINT UNSIGNED NOT NULL,
 tabela_id BIGINT UNSIGNED NOT NULL,
 produto_id BIGINT UNSIGNED NOT NULL,
 preco DECIMAL(15,2) NOT NULL,
 PRIMARY KEY(empresa_id,tabela_id,produto_id),
 FOREIGN KEY(empresa_id,tabela_id) REFERENCES estoque_tabelas_precos(empresa_id,id),
 FOREIGN KEY(empresa_id,produto_id) REFERENCES estoque_produtos_empresas(empresa_id,produto_id),
 CHECK(preco>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE estoque_servicos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(180) NOT NULL,
 descricao TEXT NULL,
 preco DECIMAL(15,2) NOT NULL DEFAULT 0,
 custo DECIMAL(18,6) NOT NULL DEFAULT 0,
 comissao DECIMAL(7,4) NOT NULL DEFAULT 0,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 comercializavel_pdv TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 INDEX idx_servicos_empresa(empresa_id,id),
 CHECK(preco>=0 AND custo>=0 AND comissao BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE estoque_grupos_servicos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(150) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_grupo_servico_nome(empresa_id,nome),
 UNIQUE KEY uq_grupo_servico_id(empresa_id,id),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE estoque_servicos ADD COLUMN grupo_id BIGINT UNSIGNED NULL,
 ADD FOREIGN KEY(empresa_id,grupo_id) REFERENCES estoque_grupos_servicos(empresa_id,id);
