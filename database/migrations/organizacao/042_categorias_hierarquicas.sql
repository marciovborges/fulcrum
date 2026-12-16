-- Categorias existentes permanecem analiticas, sem alterar IDs ou lancamentos.
ALTER TABLE categorias_financeiras
 ADD COLUMN tipo_categoria ENUM('SINTETICA','ANALITICA') NOT NULL DEFAULT 'ANALITICA',
 ADD COLUMN categoria_pai_id BIGINT UNSIGNED NULL,
 ADD UNIQUE KEY uq_categoria_natureza_id (empresa_id,natureza,id),
 ADD INDEX idx_categoria_pai (empresa_id,natureza,categoria_pai_id);
-- A chave autorreferente usa as colunas e indices ja criados.
ALTER TABLE categorias_financeiras
 ADD CONSTRAINT fk_categoria_pai FOREIGN KEY (empresa_id,natureza,categoria_pai_id)
 REFERENCES categorias_financeiras (empresa_id,natureza,id);
