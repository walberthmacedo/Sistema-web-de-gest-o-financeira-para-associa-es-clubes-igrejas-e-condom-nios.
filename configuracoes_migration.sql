-- ============================================================
-- Migração: tabela de configurações globais (Tesouraria Pro)
-- Aplica apenas a tabela configuracoes sem recriar o banco.
-- Execute com o usuário que tem permissão de escrita no banco:
--   mysql -u <usuario> -p <banco> < configuracoes_migration.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS configuracoes (
    chave         VARCHAR(80) NOT NULL PRIMARY KEY,
    valor         TEXT NULL,
    descricao     VARCHAR(255) NULL,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO configuracoes (chave, valor, descricao) VALUES
    ('instituicao_nome', 'Tesouraria Pro', 'Nome da instituição exibido no cabeçalho e título'),
    ('notificacao_limite_saldo', '100.00', 'Limite de saldo (R$) para alerta de conta com saldo baixo');
