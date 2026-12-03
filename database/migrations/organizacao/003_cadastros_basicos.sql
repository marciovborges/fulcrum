-- Estrutura inicial de cadastros financeiros, ainda sem interface.
CREATE TABLE pessoas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(180) NOT NULL,
 tipo ENUM('FISICA','JURIDICA') NOT NULL,
 documento VARCHAR(20) NULL,
 email VARCHAR(190) NULL,
 telefone VARCHAR(40) NULL,
 cliente TINYINT(1) NOT NULL DEFAULT 0,
 fornecedor TINYINT(1) NOT NULL DEFAULT 0,
 ativa TINYINT(1) NOT NULL DEFAULT 1,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 UNIQUE KEY uq_pessoa_documento(empresa_id,documento),
 INDEX idx_pessoa_nome(empresa_id,nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE categorias_financeiras (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(150) NOT NULL,
 natureza ENUM('RECEITA','DESPESA') NOT NULL,
 ativa TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 UNIQUE KEY uq_categoria(empresa_id,natureza,nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE centros_custo (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(150) NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(empresa_id) REFERENCES empresas(id),
 UNIQUE KEY uq_centro(empresa_id,nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
