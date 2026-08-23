-- ============================================================
-- Migração: CPF opcional na tabela membros (Tesouraria Pro)
-- Remove obrigatoriedade do campo CPF.
-- Execute com o usuário que tem permissão de escrita no banco:
--   mysql -u <usuario> -p <banco> < cpf_opcional_migration.sql
-- ============================================================

ALTER TABLE membros
    MODIFY COLUMN cpf VARCHAR(14) NULL UNIQUE;
