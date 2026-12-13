<?php
declare(strict_types=1);

/**
 * Restrições: quem NÃO pode tirar quem. Valem para todos os sorteios e só num sentido.
 *
 * @return array<int, int[]> usuario_id => [proibido_id, ...]
 */
function restricoes_mapa(): array
{
    $mapa = [];
    foreach (db()->query('SELECT usuario_id, proibido_id FROM restricoes') as $r) {
        $mapa[(int) $r['usuario_id']][] = (int) $r['proibido_id'];
    }
    return $mapa;
}

/**
 * Substitui todas as restrições de um usuário pelas da lista informada.
 *
 * @param int[] $proibidos
 */
function salvar_restricoes(int $usuarioId, array $proibidos): void
{
    $proibidos = array_values(array_unique(array_filter(
        array_map('intval', $proibidos),
        static fn (int $id): bool => $id > 0 && $id !== $usuarioId
    )));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM restricoes WHERE usuario_id = ?')->execute([$usuarioId]);

        $inserir = $pdo->prepare(
            'INSERT INTO restricoes (usuario_id, proibido_id)
             SELECT ?, id FROM usuarios WHERE id = ?'
        );
        foreach ($proibidos as $id) {
            $inserir->execute([$usuarioId, $id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
