ALTER TABLE api_keys
    ADD COLUMN key_prefix CHAR(6) NULL AFTER name;
