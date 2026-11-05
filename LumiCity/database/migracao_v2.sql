-- Execute UMA ÚNICA VEZ no banco lumicity pelo phpMyAdmin, aba SQL.
-- Esta ampliação adiciona o perfil Cidadão. Preserve usuários e registros existentes.
USE lumicity;
ALTER TABLE usuarios MODIFY COLUMN perfil ENUM('administrador','gestor','manutencao','cidadao') NOT NULL DEFAULT 'gestor';
