ALTER TABLE titulos_financeiros ADD INDEX idx_titulo_competencia (empresa_id,cancelado,data_competencia,natureza,categoria_id), ADD INDEX idx_titulo_natureza (empresa_id,natureza,id);
ALTER TABLE baixas_financeiras ADD INDEX idx_baixa_data (empresa_id,data_baixa,parcela_id);
