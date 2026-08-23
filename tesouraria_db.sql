-- ============================================================
-- Banco de Dados: tesouraria_db
-- Sistema: Tesouraria Pro - Gestão Financeira
-- Descrição: Criação do banco e tabelas com índices, chaves
--            estrangeiras e dados iniciais.
-- ============================================================

-- Criação do banco de dados
CREATE DATABASE IF NOT EXISTS tesouraria_db
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE tesouraria_db;

-- -----------------------------------------------------------
-- Tabela: usuarios
-- Armazena os usuários do sistema (admin, tesoureiro, consulta)
-- -----------------------------------------------------------
CREATE TABLE usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    senha_hash  VARCHAR(255) NOT NULL,
    perfil      ENUM('admin', 'tesoureiro', 'consulta') NOT NULL DEFAULT 'consulta',
    ativo       TINYINT(1) NOT NULL DEFAULT 1,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuarios_email (email),
    INDEX idx_usuarios_perfil (perfil),
    INDEX idx_usuarios_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Usuários do sistema';

-- -----------------------------------------------------------
-- Tabela: categorias_membros
-- Tipos de membros/associados com valor de mensalidade
-- -----------------------------------------------------------
CREATE TABLE categorias_membros (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(80) NOT NULL,
    valor_mensalidade DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    INDEX idx_cat_membros_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Categorias de membros';

-- -----------------------------------------------------------
-- Tabela: membros
-- Dados pessoais e situação de cada membro
-- -----------------------------------------------------------
CREATE TABLE membros (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(120) NOT NULL,
    cpf              VARCHAR(14) NULL UNIQUE,
    email            VARCHAR(100),
    telefone         VARCHAR(20),
    endereco         TEXT,
    data_nascimento  DATE,
    data_associacao  DATE NOT NULL DEFAULT (CURRENT_DATE),
    situacao         ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    categoria_id     INT NOT NULL,
    criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_membros_email (email),
    INDEX idx_membros_situacao (situacao),
    INDEX idx_membros_categoria (categoria_id),
    CONSTRAINT fk_membros_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias_membros(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Membros da associação';

-- -----------------------------------------------------------
-- Tabela: categorias_financeiras
-- Classificação de receitas/despesas
-- -----------------------------------------------------------
CREATE TABLE categorias_financeiras (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(80) NOT NULL,
    tipo      ENUM('receita', 'despesa') NOT NULL,
    descricao TEXT,
    INDEX idx_cat_fin_tipo (tipo),
    INDEX idx_cat_fin_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Categorias financeiras';

-- -----------------------------------------------------------
-- Tabela: contas_bancarias
-- Contas bancárias ou caixa da entidade
-- -----------------------------------------------------------
CREATE TABLE contas_bancarias (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(80) NOT NULL,
    banco       VARCHAR(50),
    agencia     VARCHAR(20),
    conta       VARCHAR(20),
    saldo_atual DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tipo        ENUM('banco', 'caixa') NOT NULL,
    INDEX idx_contas_nome (nome),
    INDEX idx_contas_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Contas bancárias e caixa';

-- -----------------------------------------------------------
-- Tabela: receitas
-- Registro de receitas recebidas
-- -----------------------------------------------------------
CREATE TABLE receitas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    descricao       VARCHAR(255) NOT NULL,
    valor           DECIMAL(10,2) NOT NULL,
    data_recebimento DATE NOT NULL,
    categoria_id    INT NOT NULL,
    conta_id        INT NOT NULL,
    membro_id       INT DEFAULT NULL,
    forma_pagamento VARCHAR(50),
    comprovante     VARCHAR(255) COMMENT 'Caminho do arquivo',
    observacoes     TEXT,
    usuario_id      INT NOT NULL,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_receitas_data (data_recebimento),
    INDEX idx_receitas_categoria (categoria_id),
    INDEX idx_receitas_conta (conta_id),
    INDEX idx_receitas_membro (membro_id),
    INDEX idx_receitas_usuario (usuario_id),
    CONSTRAINT fk_receitas_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias_financeiras(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_receitas_conta FOREIGN KEY (conta_id)
        REFERENCES contas_bancarias(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_receitas_membro FOREIGN KEY (membro_id)
        REFERENCES membros(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_receitas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Receitas registradas';

-- -----------------------------------------------------------
-- Tabela: despesas
-- Registro de despesas pagas
-- -----------------------------------------------------------
CREATE TABLE despesas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    descricao       VARCHAR(255) NOT NULL,
    valor           DECIMAL(10,2) NOT NULL,
    data_pagamento  DATE NOT NULL,
    categoria_id    INT NOT NULL,
    conta_id        INT NOT NULL,
    fornecedor      VARCHAR(120),
    forma_pagamento VARCHAR(50),
    comprovante     VARCHAR(255),
    observacoes     TEXT,
    usuario_id      INT NOT NULL,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_despesas_data (data_pagamento),
    INDEX idx_despesas_categoria (categoria_id),
    INDEX idx_despesas_conta (conta_id),
    INDEX idx_despesas_usuario (usuario_id),
    CONSTRAINT fk_despesas_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias_financeiras(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_despesas_conta FOREIGN KEY (conta_id)
        REFERENCES contas_bancarias(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_despesas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Despesas registradas';

-- -----------------------------------------------------------
-- Tabela: mensalidades
-- Controle de mensalidades dos membros
-- -----------------------------------------------------------
CREATE TABLE mensalidades (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    membro_id       INT NOT NULL,
    mes_referencia  TINYINT UNSIGNED NOT NULL COMMENT 'Mês (1-12)',
    ano_referencia  SMALLINT UNSIGNED NOT NULL,
    valor           DECIMAL(10,2) NOT NULL,
    data_vencimento DATE NOT NULL,
    data_pagamento  DATE DEFAULT NULL,
    status          ENUM('pendente', 'pago', 'atrasado') NOT NULL DEFAULT 'pendente',
    receita_id      INT DEFAULT NULL,
    INDEX idx_mensalidades_membro (membro_id),
    INDEX idx_mensalidades_status (status),
    INDEX idx_mensalidades_referencia (ano_referencia, mes_referencia),
    INDEX idx_mensalidades_vencimento (data_vencimento),
    CONSTRAINT fk_mensalidades_membro FOREIGN KEY (membro_id)
        REFERENCES membros(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_mensalidades_receita FOREIGN KEY (receita_id)
        REFERENCES receitas(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Mensalidades dos membros';

-- -----------------------------------------------------------
-- Tabela: fechamento_caixa
-- Registro de fechamentos periódicos de caixa
-- -----------------------------------------------------------
CREATE TABLE fechamento_caixa (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    data_fechamento DATE NOT NULL,
    saldo_anterior  DECIMAL(10,2) NOT NULL,
    total_receitas  DECIMAL(10,2) NOT NULL,
    total_despesas  DECIMAL(10,2) NOT NULL,
    saldo_final     DECIMAL(10,2) NOT NULL,
    usuario_id      INT NOT NULL,
    observacoes     TEXT,
    INDEX idx_fechamento_data (data_fechamento),
    INDEX idx_fechamento_usuario (usuario_id),
    CONSTRAINT fk_fechamento_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fechamentos de caixa';

-- -----------------------------------------------------------
-- Tabela: logs_auditoria
-- Auditoria de ações dos usuários
-- -----------------------------------------------------------
CREATE TABLE logs_auditoria (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT DEFAULT NULL,
    acao            VARCHAR(100) NOT NULL,
    tabela_afetada  VARCHAR(80) NOT NULL,
    registro_id     INT DEFAULT NULL,
    dados_anteriores JSON,
    dados_novos     JSON,
    data_hora       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip              VARCHAR(45),
    INDEX idx_logs_data (data_hora),
    INDEX idx_logs_usuario (usuario_id),
    INDEX idx_logs_tabela (tabela_afetada),
    CONSTRAINT fk_logs_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Logs de auditoria';

-- -----------------------------------------------------------
-- Tabela: notificacoes
-- Notificações do sistema para usuários/membros
-- -----------------------------------------------------------
CREATE TABLE notificacoes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT DEFAULT NULL,
    membro_id   INT DEFAULT NULL,
    tipo        VARCHAR(50) NOT NULL,
    mensagem    TEXT NOT NULL,
    lida        TINYINT(1) NOT NULL DEFAULT 0,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notificacoes_usuario (usuario_id),
    INDEX idx_notificacoes_membro (membro_id),
    INDEX idx_notificacoes_lida (lida),
    CONSTRAINT fk_notificacoes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notificacoes_membro FOREIGN KEY (membro_id)
        REFERENCES membros(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Notificações do sistema';

-- -----------------------------------------------------------
-- Tabela: tokens_recuperacao
-- Tokens de recuperação de senha (com expiração e flag de uso)
-- -----------------------------------------------------------
CREATE TABLE tokens_recuperacao (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    token       VARCHAR(64) NOT NULL,
    expira_em   DATETIME NOT NULL,
    usado       TINYINT(1) NOT NULL DEFAULT 0,
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tokens_token (token),
    INDEX idx_tokens_usuario (usuario_id),
    CONSTRAINT fk_tokens_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tokens de recuperação de senha';

-- ============================================================
-- DADOS INICIAIS
-- ============================================================

-- Usuário administrador padrão
-- Senha: password (hash bcrypt gerado pelo Laravel)
INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo)
VALUES
    ('Administrador', 'admin@tesourariapro.com',
     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
     'admin', 1);

-- Categorias de membros padrão
INSERT INTO categorias_membros (nome, valor_mensalidade) VALUES
    ('Membro Titular', 50.00),
    ('Membro Dependente', 25.00),
    ('Associado', 80.00);

-- Categorias financeiras padrão
INSERT INTO categorias_financeiras (nome, tipo, descricao) VALUES
    ('Mensalidade', 'receita', 'Receitas de mensalidades de membros'),
    ('Doação', 'receita', 'Doações recebidas'),
    ('Outras Receitas', 'receita', 'Receitas diversas'),
    ('Manutenção', 'despesa', 'Despesas com manutenção predial'),
    ('Contas de Consumo', 'despesa', 'Água, luz, telefone, internet'),
    ('Salários', 'despesa', 'Salários e encargos'),
    ('Outras Despesas', 'despesa', 'Despesas diversas');

-- Conta bancária inicial (caixa)
INSERT INTO contas_bancarias (nome, banco, agencia, conta, saldo_atual, tipo)
VALUES ('Caixa', NULL, NULL, NULL, 0.00, 'caixa');




CREATE TABLE tokens_recuperacao ( id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NOT NULL, token VARCHAR(64) NOT NULL, expira_em DATETIME NOT NULL, usado TINYINT(1) NOT NULL DEFAULT 0, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_tokens_token (token), INDEX idx_tokens_usuario (usuario_id), CONSTRAINT fk_tokens_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tokens de recuperação de senha';

-- ============================================================
-- CONFIGURAÇÕES GLOBAIS DO SISTEMA
-- ============================================================

CREATE TABLE configuracoes (
    chave       VARCHAR(80) NOT NULL PRIMARY KEY,
    valor       TEXT NULL,
    descricao   VARCHAR(255) NULL,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO configuracoes (chave, valor, descricao) VALUES
    ('instituicao_nome', 'Tesouraria Pro', 'Nome da instituição exibido no cabeçalho e título'),
    ('notificacao_limite_saldo', '100.00', 'Limite de saldo (R$) para alerta de conta com saldo baixo');

COMMIT;
