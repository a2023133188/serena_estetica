-- =====================================================================
-- Serena Estética - esquema da base de dados (SQLite)
-- Executado pelo setup.php (ou por bd/criar-bd.php). É seguro correr mais do que uma vez
-- (CREATE ... IF NOT EXISTS).
-- =====================================================================

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- Utilizadores (clientes e administradores)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nome          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    telefone      TEXT    NOT NULL,
    nascimento    TEXT    NOT NULL,                       -- AAAA-MM-DD
    password_hash TEXT    NOT NULL,                       -- password_hash() do PHP
    role          TEXT    NOT NULL DEFAULT 'cliente' CHECK (role IN ('cliente', 'admin')),
    newsletter    INTEGER NOT NULL DEFAULT 0,
    vale          INTEGER NOT NULL DEFAULT 0,                 -- 1 = vale de boas-vindas por usar (contas novas)
    criado_em     TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- ---------------------------------------------------------------------
-- Serviços (usados nas páginas Início, Serviços e Marcações)
-- dias: lista de dias da semana separados por vírgula (0 = domingo ... 6 = sábado)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS servicos (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    chave           TEXT    NOT NULL UNIQUE,              -- usada no nome da imagem: img/servico-<chave>.png
    nome            TEXT    NOT NULL,
    descricao_curta TEXT    NOT NULL,
    descricao       TEXT    NOT NULL,
    duracao_min     INTEGER NOT NULL,                     -- minutos reservados na agenda
    duracao_texto   TEXT    NOT NULL,                     -- texto mostrado ao cliente
    preco           REAL    NOT NULL,                     -- preço base ("desde")
    dias            TEXT    NOT NULL,
    hora_inicio     TEXT    NOT NULL,                     -- HH:MM
    hora_fim        TEXT    NOT NULL,                     -- HH:MM
    ativo           INTEGER NOT NULL DEFAULT 1,
    imagem          TEXT                                  -- ficheiro em uploads/ (serviços criados no painel)
);

-- ---------------------------------------------------------------------
-- Marcações
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS marcacoes (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    referencia  TEXT    NOT NULL UNIQUE,
    user_id     INTEGER REFERENCES users(id) ON DELETE SET NULL,   -- NULL = marcação sem conta
    servico_id  INTEGER NOT NULL REFERENCES servicos(id),
    nome        TEXT    NOT NULL,
    email       TEXT    NOT NULL,
    telefone    TEXT    NOT NULL,
    data        TEXT    NOT NULL,                         -- AAAA-MM-DD
    hora        TEXT    NOT NULL,                         -- HH:MM
    observacoes TEXT,                                     -- opcional (máx. 300 caracteres)
    imagem      TEXT,                                     -- opcional: ficheiro em uploads/
    estado      TEXT    NOT NULL DEFAULT 'pendente' CHECK (estado IN ('pendente', 'confirmada', 'cancelada')),
    criado_em   TEXT    NOT NULL DEFAULT (datetime('now', 'localtime')),
    -- Pagamento: 'local' = em dinheiro no momento do atendimento; 'online' = no ato da marcação (simulado)
    pagamento    TEXT    NOT NULL DEFAULT 'local' CHECK (pagamento IN ('local', 'online')),
    pago         INTEGER NOT NULL DEFAULT 0,              -- 1 = já pago
    valor        REAL,                                    -- preço a pagar (já com o desconto do vale, se houve)
    desconto_pct INTEGER NOT NULL DEFAULT 0,              -- % de desconto do vale de boas-vindas (0 = sem vale)
    pago_ref     TEXT,                                    -- referência do pagamento online (simulado)
    cartao_final TEXT                                     -- só os 4 últimos dígitos; o número completo nunca é guardado
);

CREATE INDEX IF NOT EXISTS idx_marcacoes_slot ON marcacoes (servico_id, data);
CREATE INDEX IF NOT EXISTS idx_marcacoes_user ON marcacoes (user_id);

-- ---------------------------------------------------------------------
-- Mensagens do formulário de contactos
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mensagens (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nome      TEXT    NOT NULL,
    email     TEXT    NOT NULL,
    telefone  TEXT,
    assunto   TEXT    NOT NULL,
    mensagem  TEXT    NOT NULL,
    lida      INTEGER NOT NULL DEFAULT 0,
    criado_em TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

