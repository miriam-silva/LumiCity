-- Execute uma única vez após fazer backup do banco lumicity.
USE lumicity;
CREATE TABLE IF NOT EXISTS ocorrencia_fotos (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 ocorrencia_id BIGINT NOT NULL,
 arquivo VARCHAR(100) NOT NULL UNIQUE,
 mime VARCHAR(30) NOT NULL,
 criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(ocorrencia_id) REFERENCES ocorrencias(id),
 INDEX idx_ocorrencia_fotos_ocorrencia (ocorrencia_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
