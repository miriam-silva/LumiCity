-- V11: executar APENAS UMA VEZ após backup. Não reaplicar migrações antigas.
USE lumicity;
CREATE TABLE IF NOT EXISTS manutencao_fotos (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 manutencao_id BIGINT NOT NULL,
 arquivo VARCHAR(100) NOT NULL,
 mime VARCHAR(30) NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_manutencao_fotos_ordem FOREIGN KEY (manutencao_id) REFERENCES manutencoes(id)
);
CREATE INDEX idx_manutencao_fotos_ordem ON manutencao_fotos(manutencao_id);
