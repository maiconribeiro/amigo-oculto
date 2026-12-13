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

/** Data e hora atuais de Brasília, no formato do MySQL (o relógio do servidor pode estar em outro fuso). */
function agora_brasilia(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');
}

/** A coluna visualizado_em já existe? (a página funciona com ou sem ela) */
function tem_coluna_visualizado(): bool
{
    static $tem = null;
    if ($tem === null) {
        $tem = db()->query("SHOW COLUMNS FROM sorteio_participantes LIKE 'visualizado_em'")->fetch() !== false;
    }
    return $tem;
}

/** Apaga os pares do sorteio (volta ao estado "não sorteado"). */
function desfazer_sorteio(int $sorteioId): void
{
    $extra = tem_coluna_visualizado() ? ', visualizado_em = NULL' : '';
    db()->prepare("UPDATE sorteio_participantes SET amigo_id = NULL{$extra} WHERE sorteio_id = ?")->execute([$sorteioId]);
    db()->prepare('UPDATE sorteio SET sorteado_em = NULL WHERE id = ?')->execute([$sorteioId]);
}

/**
 * Calcula quem tira quem respeitando as restrições.
 * Tenta primeiro uma roda única (A→B→C→…→A); se for impossível, aceita grupos menores.
 *
 * @param int[]              $ids        participantes
 * @param array<int, int[]>  $proibidos  usuario_id => [quem ele não pode tirar]
 * @return array<int, int>|null  usuario_id => amigo_id, ou null se for impossível
 */
function calcular_pares(array $ids, array $proibidos): ?array
{
    $pode = static fn (int $a, int $b): bool => $a !== $b && !in_array($b, $proibidos[$a] ?? [], true);

    // 1) Roda única: caminho que passa por todos e volta ao início.
    for ($tentativa = 0; $tentativa < 30; $tentativa++) {
        $ordem = $ids;
        shuffle($ordem);
        $inicio = array_shift($ordem);
        $caminho = [$inicio];
        $passos = 0;
        $buscar = function (array $restantes) use (&$buscar, &$caminho, $inicio, $pode, &$passos): bool {
            if (++$passos > 200000) {
                return false;
            }
            $atual = end($caminho);
            if (!$restantes) {
                return $pode($atual, $inicio);
            }
            shuffle($restantes);
            foreach ($restantes as $i => $proximo) {
                if ($pode($atual, $proximo)) {
                    $caminho[] = $proximo;
                    $resto = $restantes;
                    unset($resto[$i]);
                    if ($buscar(array_values($resto))) {
                        return true;
                    }
                    array_pop($caminho);
                }
            }
            return false;
        };
        if ($buscar($ordem)) {
            $pares = [];
            foreach ($caminho as $i => $a) {
                $pares[$a] = $caminho[($i + 1) % count($caminho)];
            }
            return $pares;
        }
    }

    // 2) Qualquer arranjo válido (pode formar grupos menores).
    $ordem = $ids;
    shuffle($ordem);
    $pares = [];
    $usados = [];
    $atribuir = function (int $k) use (&$atribuir, $ordem, &$pares, &$usados, $pode, $ids): bool {
        if ($k === count($ordem)) {
            return true;
        }
        $a = $ordem[$k];
        $candidatos = $ids;
        shuffle($candidatos);
        foreach ($candidatos as $b) {
            if (!isset($usados[$b]) && $pode($a, $b)) {
                $pares[$a] = $b;
                $usados[$b] = true;
                if ($atribuir($k + 1)) {
                    return true;
                }
                unset($pares[$a], $usados[$b]);
            }
        }
        return false;
    };
    return $atribuir(0) ? $pares : null;
}

/**
 * Faz (ou refaz) o sorteio. Devolve null se deu certo, ou a mensagem de erro.
 * Só entram participantes marcados E ativos.
 */
function sortear(int $sorteioId): ?string
{
    $stmt = db()->prepare(
        'SELECT u.id, u.nome FROM sorteio_participantes sp
           JOIN usuarios u ON u.id = sp.usuario_id
          WHERE sp.sorteio_id = ? AND u.ativo = 1'
    );
    $stmt->execute([$sorteioId]);
    $nomes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $ids = array_map('intval', array_keys($nomes));

    if (count($ids) < 3) {
        return 'São necessários pelo menos 3 participantes ativos para sortear.';
    }

    $proibidos = [];
    foreach (restricoes_mapa() as $a => $lista) {
        $proibidos[$a] = $lista;
    }

    // Diagnóstico simples para a mensagem de erro: quem não tem ninguém possível.
    foreach ($ids as $a) {
        $opcoes = array_filter($ids, static fn (int $b): bool => $b !== $a && !in_array($b, $proibidos[$a] ?? [], true));
        if (!$opcoes) {
            return 'Sorteio impossível: ' . $nomes[$a] . ' não pode tirar nenhum dos participantes. Revise as restrições.';
        }
    }

    $pares = calcular_pares($ids, $proibidos);
    if ($pares === null) {
        return 'Sorteio impossível com as restrições atuais. Revise as restrições em "Gerenciar usuários".';
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        desfazer_sorteio($sorteioId);
        $gravar = $pdo->prepare('UPDATE sorteio_participantes SET amigo_id = ? WHERE sorteio_id = ? AND usuario_id = ?');
        foreach ($pares as $a => $b) {
            $gravar->execute([$b, $sorteioId, $a]);
        }
        $pdo->prepare('UPDATE sorteio SET sorteado_em = ? WHERE id = ?')->execute([agora_brasilia(), $sorteioId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return null;
}
