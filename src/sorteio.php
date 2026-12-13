<?php
declare(strict_types=1);

/** O sorteio mais recente (é o que vale no site), ou null se não houver nenhum. */
function sorteio_atual(): ?array
{
    $sorteio = db()->query(
        'SELECT id, titulo, data_evento, valor_maximo, sorteado_em FROM sorteio ORDER BY id DESC LIMIT 1'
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
