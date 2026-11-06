-- V10: cenários de demonstração persistentes por dispositivo.
-- Execute UMA vez após backup; não reimporte schema.sql.
CREATE TABLE IF NOT EXISTS simulacao_config (
 dispositivo_id INT NOT NULL PRIMARY KEY,
 cenario ENUM('normal','falha','consumo') NOT NULL DEFAULT 'normal',
 atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_simulacao_device FOREIGN KEY (dispositivo_id) REFERENCES dispositivos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
