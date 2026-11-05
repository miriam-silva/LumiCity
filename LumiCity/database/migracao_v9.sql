-- Executar uma vez no banco lumicity, apos backup.
ALTER TABLE usuarios ADD COLUMN google_sub VARCHAR(80) NULL UNIQUE;
