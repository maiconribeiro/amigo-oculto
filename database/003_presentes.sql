-- Presentes que cada usuário quer ganhar (zero ou muitos por usuário)

CREATE TABLE presentes (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    usuario_id    INT UNSIGNED  NOT NULL,
    titulo        VARCHAR(150)  NOT NULL,
    detalhes      TEXT          NULL,
    link          VARCHAR(2048) NULL COMMENT 'somente http:// ou https://',
    foto          VARCHAR(255)  NULL COMMENT 'caminho do arquivo enviado, ex.: uploads/presentes/abc123.jpg',
    criado_em     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_presentes_usuario (usuario_id),
    CONSTRAINT fk_presentes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
