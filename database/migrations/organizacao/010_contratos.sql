CREATE TABLE contratos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 pessoa_id BIGINT UNSIGNED NOT NULL,
 categoria_id BIGINT UNSIGNED NOT NULL,
 centro_custo_id BIGINT UNSIGNED NULL,
 numero VARCHAR(80) NOT NULL,
 descricao VARCHAR(180) NOT NULL,
 inicio DATE NOT NULL,
 termino DATE NULL,
 primeira_competencia DATE NOT NULL,
 dia_geracao TINYINT UNSIGNED NOT NULL,
 dia_vencimento TINYINT UNSIGNED NOT NULL,
 mes_cobranca ENUM('PROPRIO','SEGUINTE') NOT NULL,
 proporcional TINYINT(1) NOT NULL DEFAULT 0,
 situacao ENUM('ATIVO','SUSPENSO','ENCERRADO','CANCELADO') NOT NULL DEFAULT 'ATIVO',
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_contrato_numero(empresa_id,numero),
 UNIQUE KEY uq_contrato_empresa_id(empresa_id,id),
 FOREIGN KEY(empresa_id,pessoa_id) REFERENCES pessoas(empresa_id,id),
 FOREIGN KEY(empresa_id,categoria_id) REFERENCES categorias_financeiras(empresa_id,id),
 FOREIGN KEY(empresa_id,centro_custo_id) REFERENCES centros_custo(empresa_id,id),
 CHECK(termino IS NULL OR termino>=inicio),
 CHECK(DAY(primeira_competencia)=1 AND dia_geracao BETWEEN 1 AND 31 AND dia_vencimento BETWEEN 1 AND 31)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE contratos_valores (
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 competencia DATE NOT NULL,
 valor DECIMAL(15,2) NOT NULL,
 PRIMARY KEY(empresa_id,contrato_id,competencia),
 FOREIGN KEY(empresa_id,contrato_id) REFERENCES contratos(empresa_id,id),
 CHECK(DAY(competencia)=1 AND valor>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE feriados_empresas (
 empresa_id BIGINT UNSIGNED NOT NULL,
 data DATE NOT NULL,
 descricao VARCHAR(150) NOT NULL,
 PRIMARY KEY(empresa_id,data),
 FOREIGN KEY(empresa_id) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE contratos_cobrancas (
 empresa_id BIGINT UNSIGNED NOT NULL,
 contrato_id BIGINT UNSIGNED NOT NULL,
 competencia DATE NOT NULL,
 titulo_id BIGINT UNSIGNED NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(empresa_id,contrato_id,competencia),
 UNIQUE KEY uq_cobranca_titulo(empresa_id,titulo_id),
 FOREIGN KEY(empresa_id,contrato_id) REFERENCES contratos(empresa_id,id),
 FOREIGN KEY(empresa_id,titulo_id) REFERENCES titulos_financeiros(empresa_id,id),
 CHECK(DAY(competencia)=1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
