-- Tabela de usuários do Amigo oculto 2026
-- A senha NUNCA é gravada em texto puro: guarde o hash gerado por password_hash().

CREATE TABLE IF NOT EXISTS usuarios (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo          ENUM('admin', 'participante') NOT NULL DEFAULT 'participante',
    nome          VARCHAR(100) NOT NULL,
    login         VARCHAR(50)  NOT NULL,
    senha         VARCHAR(255) NOT NULL COMMENT 'hash gerado por password_hash()',
    ativo         TINYINT(1)   NOT NULL DEFAULT 1,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_usuarios_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
