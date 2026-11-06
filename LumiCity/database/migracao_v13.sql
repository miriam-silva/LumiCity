-- Execute UMA vez após backup do banco lumicity.
USE lumicity;
CREATE TABLE IF NOT EXISTS ordem_relatos (
 manutencao_id BIGINT NOT NULL,
 ocorrencia_id BIGINT NOT NULL,
 vinculado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (manutencao_id, ocorrencia_id),
 UNIQUE KEY uq_relato_uma_ordem (ocorrencia_id),
 CONSTRAINT fk_v13_ordem FOREIGN KEY(manutencao_id) REFERENCES manutencoes(id),
 CONSTRAINT fk_v13_relato FOREIGN KEY(ocorrencia_id) REFERENCES ocorrencias(id)
);
