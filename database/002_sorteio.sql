-- Sorteio, participantes do sorteio e restrições (quem não pode tirar quem)

CREATE TABLE sorteio (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    titulo        VARCHAR(100)  NOT NULL DEFAULT 'Natal 2026',
    data_evento   DATETIME      NOT NULL COMMENT 'data e hora da troca de presentes',
    valor_maximo  DECIMAL(10,2) NULL     COMMENT 'NULL = sem valor definido',
    sorteado_em   DATETIME      NULL     COMMENT 'NULL = ainda não sorteado',
    criado_em     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sorteio_participantes (
    sorteio_id  INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    amigo_id    INT UNSIGNED NULL COMMENT 'quem o usuário tirou; NULL até sortear',
    PRIMARY KEY (sorteio_id, usuario_id),
    UNIQUE KEY uk_sp_amigo (sorteio_id, amigo_id),
    KEY idx_sp_usuario (usuario_id),
    CONSTRAINT fk_sp_sorteio FOREIGN KEY (sorteio_id) REFERENCES sorteio (id) ON DELETE CASCADE,
    CONSTRAINT fk_sp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
    -- o amigo tirado precisa ser participante do MESMO sorteio
    -- (para apagar um sorteio já sorteado, limpe antes os pares: UPDATE ... SET amigo_id = NULL)
    CONSTRAINT fk_sp_amigo FOREIGN KEY (sorteio_id, amigo_id) REFERENCES sorteio_participantes (sorteio_id, usuario_id),
    CONSTRAINT ck_sp_nao_tira_a_si CHECK (amigo_id IS NULL OR amigo_id <> usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE restricoes (
    usuario_id   INT UNSIGNED NOT NULL COMMENT 'quem sorteia',
    proibido_id  INT UNSIGNED NOT NULL COMMENT 'quem ele NÃO pode tirar',
    PRIMARY KEY (usuario_id, proibido_id),
    KEY idx_restricoes_proibido (proibido_id),
    CONSTRAINT fk_restricoes_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id),
    CONSTRAINT fk_restricoes_proibido FOREIGN KEY (proibido_id) REFERENCES usuarios (id),
    CONSTRAINT ck_restricoes_diferentes CHECK (usuario_id <> proibido_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sorteio "Natal 2026" com todos os usuários ativos marcados
INSERT INTO sorteio (titulo, data_evento) VALUES ('Natal 2026', '2026-12-24 20:00:00');
SET @sorteio = LAST_INSERT_ID();
INSERT INTO sorteio_participantes (sorteio_id, usuario_id)
SELECT @sorteio, id FROM usuarios WHERE ativo = 1;
