ALTER TABLE estoque_servicos
 ADD COLUMN codigo_interno VARCHAR(80) NULL,
 ADD COLUMN unidade_cobranca VARCHAR(40) NOT NULL DEFAULT 'UNIDADE',
 ADD UNIQUE KEY uq_servico_codigo_empresa(empresa_id,codigo_interno);
