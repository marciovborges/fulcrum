CREATE TABLE limites_login (
 chave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 janela BIGINT UNSIGNED NOT NULL,
 tentativas INT UNSIGNED NOT NULL,
 PRIMARY KEY(chave,janela),
 INDEX idx_janela(janela)
) ENGINE=InnoDB;
