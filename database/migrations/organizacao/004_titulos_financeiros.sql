-- Modelo inicial; aplicar somente após revisão e homologação.
ALTER TABLE pessoas ADD UNIQUE KEY uq_pessoa_empresa_id (empresa_id,id);
ALTER TABLE categorias_financeiras ADD UNIQUE KEY uq_categoria_empresa_id (empresa_id,id);
ALTER TABLE centros_custo ADD UNIQUE KEY uq_centro_empresa_id (empresa_id,id);
ALTER TABLE contas_financeiras ADD UNIQUE KEY uq_conta_empresa_id (empresa_id,id);
CREATE TABLE titulos_financeiros (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 pessoa_id BIGINT UNSIGNED NOT NULL,
 categoria_id BIGINT UNSIGNED NOT NULL,
 centro_custo_id BIGINT UNSIGNED NULL,
 natureza ENUM('RECEITA','DESPESA') NOT NULL,
 descricao VARCHAR(250) NOT NULL,
 documento VARCHAR(100) NULL,
 data_emissao DATE NOT NULL,
 data_competencia DATE NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 cancelado TINYINT(1) NOT NULL DEFAULT 0,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_titulo_empresa_id(empresa_id,id),
 FOREIGN KEY(empresa_id,pessoa_id) REFERENCES pessoas(empresa_id,id),
 FOREIGN KEY(empresa_id,categoria_id) REFERENCES categorias_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,centro_custo_id) REFERENCES centros_custo(empresa_id,id),
 CHECK(valor>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE parcelas_financeiras (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 titulo_id BIGINT UNSIGNED NOT NULL,
 numero INT UNSIGNED NOT NULL,
 vencimento DATE NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 UNIQUE KEY uq_parcela_empresa_id(empresa_id,id),
 UNIQUE KEY uq_parcela_numero(titulo_id,numero),
 INDEX idx_parcela_vencimento(empresa_id,vencimento),
 FOREIGN KEY(empresa_id,titulo_id) REFERENCES titulos_financeiros(empresa_id,id),
 CHECK(valor>0 AND numero>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE baixas_financeiras (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 parcela_id BIGINT UNSIGNED NOT NULL,
 conta_id BIGINT UNSIGNED NOT NULL,
 data_baixa DATE NOT NULL,
 principal DECIMAL(15,2) NOT NULL,
 juros DECIMAL(15,2) NOT NULL DEFAULT 0,
 multa DECIMAL(15,2) NOT NULL DEFAULT 0,
 desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
 estorno_de BIGINT UNSIGNED NULL,
 criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_baixa_empresa_id(empresa_id,id),
 UNIQUE KEY uq_estorno(estorno_de),
 INDEX idx_baixa_conta_data(empresa_id,conta_id,data_baixa),
 FOREIGN KEY(empresa_id,parcela_id) REFERENCES parcelas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,conta_id) REFERENCES contas_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,estorno_de) REFERENCES baixas_financeiras(empresa_id,id),
 CHECK(principal>0 AND juros>=0 AND multa>=0 AND desconto>=0 AND desconto<=principal+juros+multa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
