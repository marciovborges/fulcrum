ALTER TABLE contratos
 ADD COLUMN acrescimo_percentual_original DECIMAL(5,2) NULL,
 ADD COLUMN desconto_percentual_original DECIMAL(5,2) NULL,
 ADD CONSTRAINT chk_contratos_percentuais CHECK ((acrescimo_percentual_original IS NULL OR acrescimo_percentual_original BETWEEN 0 AND 100) AND (desconto_percentual_original IS NULL OR desconto_percentual_original BETWEEN 0 AND 100));
