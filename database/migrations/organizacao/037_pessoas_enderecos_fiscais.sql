-- Campos opcionais: preserva nome canônico e todos os registros existentes.
ALTER TABLE pessoas
 ADD COLUMN nome_fantasia VARCHAR(180) NULL,
 ADD COLUMN cep CHAR(8) NULL,
 ADD COLUMN logradouro VARCHAR(180) NULL,
 ADD COLUMN numero VARCHAR(30) NULL,
 ADD COLUMN complemento VARCHAR(120) NULL,
 ADD COLUMN bairro VARCHAR(120) NULL,
 ADD COLUMN municipio VARCHAR(120) NULL,
 ADD COLUMN uf CHAR(2) NULL,
 ADD COLUMN inscricao_estadual VARCHAR(30) NULL,
 ADD COLUMN inscricao_municipal VARCHAR(30) NULL;
