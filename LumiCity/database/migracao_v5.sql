-- LumiCity V5: execute UMA vez após backup do banco.
USE lumicity;
ALTER TABLE usuarios ADD COLUMN avatar_file VARCHAR(100) NULL;
