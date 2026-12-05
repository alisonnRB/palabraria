-- Aplicado por bin/preparar.php a cada início do container (é idempotente).
-- As tabelas palavras, palavras_mod e usuarios mantêm o formato do projeto original,
-- então um dump antigo pode ser importado sem conversão.

CREATE TABLE IF NOT EXISTS usuarios (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user VARCHAR(200) NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo VARCHAR(100) NOT NULL DEFAULT 'instituicao',
    cadastrante INT(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS palavras (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    palavra VARCHAR(200) NOT NULL,
    traducao VARCHAR(200) NOT NULL,
    descricao TEXT NOT NULL,
    imagem1 VARCHAR(200) DEFAULT NULL,
    imagem2 VARCHAR(200) DEFAULT NULL,
    imagem3 VARCHAR(200) DEFAULT NULL,
    imagem4 VARCHAR(200) DEFAULT NULL,
    imagem5 VARCHAR(200) DEFAULT NULL,
    imagem6 VARCHAR(200) DEFAULT NULL,
    classificacao1 VARCHAR(200) NOT NULL,
    classificacao2 VARCHAR(200) DEFAULT NULL,
    transcricao VARCHAR(200) DEFAULT NULL,
    expressao1 VARCHAR(2000) DEFAULT NULL,
    expressao2 VARCHAR(2000) DEFAULT NULL,
    expressao3 VARCHAR(2000) DEFAULT NULL,
    expressao4 VARCHAR(2000) DEFAULT NULL,
    cadastrante INT(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Fila de moderação.
CREATE TABLE IF NOT EXISTS palavras_mod LIKE palavras;

-- Sessões ficam no servidor: o cookie leva um valor aleatório e aqui guardamos só o hash dele.
CREATE TABLE IF NOT EXISTS sessoes (
    token_hash CHAR(64) NOT NULL PRIMARY KEY,
    usuario_id INT(11) NOT NULL,
    ultimo_uso BIGINT NOT NULL,
    expira_em BIGINT NOT NULL,
    INDEX idx_sessoes_usuario (usuario_id),
    CONSTRAINT fk_sessoes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tentativas_login (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    chave CHAR(64) NOT NULL,
    quando BIGINT NOT NULL,
    INDEX idx_tentativas (chave, quando)
) ENGINE=InnoDB;

ALTER TABLE usuarios MODIFY senha VARCHAR(255) NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_usuarios_user ON usuarios (user);
