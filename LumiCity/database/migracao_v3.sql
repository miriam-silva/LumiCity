-- V3: importe UMA VEZ no phpMyAdmin, banco lumicity, após fazer backup.
USE lumicity;
ALTER TABLE postes ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE luminarias ADD COLUMN categoria ENUM('poste_led','luminaria_led','luminaria_convencional') NOT NULL DEFAULT 'poste_led';
ALTER TABLE usuarios ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1, ADD COLUMN trocar_senha TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE ocorrencias ADD COLUMN cidadao_id INT NULL, ADD COLUMN ultimo_alerta_em DATETIME NULL, ADD COLUMN ultima_movimentacao_em DATETIME NULL, ADD CONSTRAINT fk_ocorrencias_cidadao FOREIGN KEY (cidadao_id) REFERENCES usuarios(id);
