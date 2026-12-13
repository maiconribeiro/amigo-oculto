<?php
declare(strict_types=1);

/** O sorteio mais recente (é o que vale no site), ou null se não houver nenhum. */
function sorteio_atual(): ?array
{
    $sorteio = db()->query(
        'SELECT * FROM sorteio ORDER BY id DESC LIMIT 1'
    )->fetch();
    return $sorteio ?: null;
}

/** Participantes marcados em um sorteio, em ordem alfabética. */
function participantes_do_sorteio(int $sorteioId): array
{
    $stmt = db()->prepare(
        'SELECT u.id, u.nome
           FROM sorteio_participantes sp
           JOIN usuarios u ON u.id = sp.usuario_id
          WHERE sp.sorteio_id = ? AND u.ativo = 1
          ORDER BY u.nome'
    );
    $stmt->execute([$sorteioId]);
    return $stmt->fetchAll();
}

/** O sorteio já foi feito E liberado para os participantes verem quem tiraram? */
function sorteio_liberado(?array $sorteio): bool
{
    return $sorteio !== null
        && $sorteio['sorteado_em'] !== null
        && ($sorteio['liberado_em'] ?? null) !== null;
}

/** Valor máximo formatado (ex.: "R$ 100,00"), ou null se não definido. */
function valor_maximo_formatado(?array $sorteio): ?string
{
    if ($sorteio === null || $sorteio['valor_maximo'] === null) {
        return null;
    }
    return 'R$ ' . number_format((float) $sorteio['valor_maximo'], 2, ',', '.');
}

/** Quem o usuário tirou no sorteio (id e nome), ou null. */
function amigo_do_usuario(int $sorteioId, int $usuarioId): ?array
{
    $stmt = db()->prepare(
        'SELECT u.id, u.nome
           FROM sorteio_participantes sp
           JOIN usuarios u ON u.id = sp.amigo_id
          WHERE sp.sorteio_id = ? AND sp.usuario_id = ?'
    );
    $stmt->execute([$sorteioId, $usuarioId]);
    return $stmt->fetch() ?: null;
}

/** Registra a primeira vez que o participante viu quem tirou. */
function marcar_visualizado(int $sorteioId, int $usuarioId): void
{
    db()->prepare(
        'UPDATE sorteio_participantes SET visualizado_em = NOW()
          WHERE sorteio_id = ? AND usuario_id = ? AND visualizado_em IS NULL'
    )->execute([$sorteioId, $usuarioId]);
}
