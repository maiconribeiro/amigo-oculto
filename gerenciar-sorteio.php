<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';
require __DIR__ . '/src/restricoes.php';
require __DIR__ . '/src/sorteio.php';

$admin = exigir_admin();
$sorteio = sorteio_atual();
$erro = null;

if ($sorteio === null) {
    layout_inicio('Gerenciar sorteio — Amigo oculto 2026');
    layout_cabecalho($admin);
    echo '<main class="relative mx-auto max-w-5xl px-6 pt-10"><h1 class="font-display text-3xl font-extrabold">Nenhum sorteio cadastrado.</h1></main>';
    layout_fim();
    exit;
}

$sid = (int) $sorteio['id'];
$sorteado = $sorteio['sorteado_em'] !== null;
$liberado = sorteio_liberado($sorteio);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erro = 'Sua sessão expirou. Tente de novo.';

    } elseif ($acao === 'dados') {
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $data = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string) ($_POST['data_evento'] ?? ''));
        $valorTexto = str_replace(',', '.', trim((string) ($_POST['valor_maximo'] ?? '')));

        if ($titulo === '' || mb_strlen($titulo) > 100) {
            $erro = 'Informe um título com até 100 caracteres.';
        } elseif ($data === false) {
            $erro = 'Informe a data e a hora da troca de presentes.';
        } elseif ($valorTexto !== '' && (!is_numeric($valorTexto) || (float) $valorTexto < 0 || (float) $valorTexto > 99999999)) {
            $erro = 'Valor máximo inválido.';
        } else {
            db()->prepare('UPDATE sorteio SET titulo = ?, data_evento = ?, valor_maximo = ? WHERE id = ?')
                ->execute([$titulo, $data->format('Y-m-d H:i:00'), $valorTexto === '' ? null : round((float) $valorTexto, 2), $sid]);
            redirecionar('gerenciar-sorteio.php?ok=dados');
        }

    } elseif ($acao === 'participantes') {
        if ($liberado) {
            $erro = 'O sorteio já foi liberado: os participantes não podem mais ser alterados.';
        } else {
            $marcados = array_map('intval', (array) ($_POST['participantes'] ?? []));
            $pdo = db();
            $pdo->beginTransaction();
            try {
                desfazer_sorteio($sid); // mudar participantes desfaz o sorteio
                $pdo->prepare('DELETE FROM sorteio_participantes WHERE sorteio_id = ?')->execute([$sid]);
                $inserir = $pdo->prepare(
                    'INSERT INTO sorteio_participantes (sorteio_id, usuario_id) SELECT ?, id FROM usuarios WHERE id = ?'
                );
                foreach (array_unique($marcados) as $uid) {
                    $inserir->execute([$sid, $uid]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            redirecionar('gerenciar-sorteio.php?ok=' . ($sorteado ? 'participantes-desfeito' : 'participantes'));
        }

    } elseif ($acao === 'sortear') {
        if ($liberado) {
            $erro = 'O sorteio já foi liberado e não pode ser refeito.';
        } else {
            $erro = sortear($sid);
            if ($erro === null) {
                redirecionar('gerenciar-sorteio.php?ok=' . ($sorteado ? 'refeito' : 'sorteado'));
            }
        }

    } elseif ($acao === 'liberar') {
        if (!$sorteado) {
            $erro = 'Faça o sorteio antes de liberar.';
        } elseif (!$liberado) {
            db()->prepare('UPDATE sorteio SET liberado_em = ? WHERE id = ? AND sorteado_em IS NOT NULL')->execute([agora_brasilia(), $sid]);
            redirecionar('gerenciar-sorteio.php?ok=liberado');
        }
    }
}

$aviso = match ($_GET['ok'] ?? '') {
    'dados'                  => 'Dados do sorteio salvos.',
    'participantes'          => 'Participantes salvos.',
    'participantes-desfeito' => 'Participantes salvos. O sorteio anterior foi desfeito: sorteie de novo.',
    'sorteado'               => 'Sorteio realizado! Ninguém vê o resultado até você liberar.',
    'refeito'                => 'Sorteio refeito.',
    'liberado'               => 'Sorteio liberado! Agora cada um já pode ver quem tirou.',
    default                  => null,
};

// Dados para a tela
$temVisualizado = tem_coluna_visualizado();
$usuarios = db()->query('SELECT id, nome, ativo FROM usuarios ORDER BY nome')->fetchAll();
$stmt = db()->prepare('SELECT * FROM sorteio_participantes WHERE sorteio_id = ?');
$stmt->execute([$sid]);
$participacao = [];
foreach ($stmt->fetchAll() as $linha) {
    $participacao[(int) $linha['usuario_id']] = $linha;
}
$nomes = array_column($usuarios, 'nome', 'id');
$qtdPresentes = db()->query('SELECT usuario_id, COUNT(*) FROM presentes GROUP BY usuario_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$mapaRestricoes = restricoes_mapa();

$ativosMarcados = 0;
$inativosMarcados = [];
$viram = 0;
foreach ($usuarios as $u) {
    if (isset($participacao[(int) $u['id']])) {
        if ($u['ativo']) {
            $ativosMarcados++;
            if (!empty($participacao[(int) $u['id']]['visualizado_em'])) {
                $viram++;
            }
        } else {
            $inativosMarcados[] = $u['nome'];
        }
    }
}

// Pares em ordem de corrente: A tirou B, B tirou C, ... até voltar ao A.
// Se o sorteio formou mais de uma roda, cada uma vira um bloco.
$pares = [];
foreach ($participacao as $uid => $linha) {
    if ($linha['amigo_id'] !== null) {
        $pares[$uid] = (int) $linha['amigo_id'];
    }
}
$rodas = [];
$visto = [];
foreach (array_keys($nomes) as $inicio) { // $nomes está em ordem alfabética
    $inicio = (int) $inicio;
    if (!isset($pares[$inicio]) || isset($visto[$inicio])) {
        continue;
    }
    $roda = [];
    for ($atual = $inicio; isset($pares[$atual]) && !isset($visto[$atual]); $atual = $pares[$atual]) {
        $visto[$atual] = true;
        $roda[] = $atual;
    }
    $rodas[] = $roda;
}

$fmt = static fn (?string $dt): string => $dt ? (new DateTimeImmutable($dt))->format('d/m/Y \à\s H:i') : '';
$dataEventoInput = (new DateTimeImmutable($sorteio['data_evento']))->format('Y-m-d\TH:i');
$valorInput = $sorteio['valor_maximo'] !== null ? number_format((float) $sorteio['valor_maximo'], 2, '.', '') : '';

layout_inicio('Gerenciar sorteio — Amigo oculto 2026');
layout_cabecalho($admin);
?>
  <main class="relative mx-auto max-w-5xl px-6 pb-20 pt-10">
    <a href="painel.php" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-musgo hover:text-pinheiro">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      Voltar
    </a>

    <p class="mb-2 text-sm font-semibold uppercase tracking-[.14em] text-bengala">Administração</p>
    <div class="mb-6 flex flex-wrap items-center gap-3">
      <h1 class="font-display text-4xl font-extrabold tracking-tight">Gerenciar sorteio</h1>
      <?php if ($liberado): ?>
        <span class="rounded-full px-3 py-1 text-sm font-medium bg-pinheiro-claro text-white">Liberado em <?= e($fmt($sorteio['liberado_em'])) ?></span>
      <?php elseif ($sorteado): ?>
        <span class="rounded-full px-3 py-1 text-sm font-medium bg-[#fdf3d8] text-[#6b4d00]">Sorteado em <?= e($fmt($sorteio['sorteado_em'])) ?> · não liberado</span>
      <?php else: ?>
        <span class="rounded-full px-3 py-1 text-sm font-medium bg-[#efe8de] text-musgo">Ainda não sorteado</span>
      <?php endif; ?>
    </div>

    <?php if ($aviso): ?>
      <div role="status" class="alert mb-5 border-pinheiro/20 bg-[#e8f1eb] text-pinheiro"><?= e($aviso) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div role="alert" class="alert mb-5 border-bengala/30 bg-red-50 text-bengala-escuro"><?= e($erro) ?></div>
    <?php endif; ?>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">

      <div class="flex flex-col gap-8">
        <!-- Ações -->
        <section aria-labelledby="titulo-acoes" class="rounded-[22px] border-2 border-pinheiro bg-white p-6 shadow-[8px_8px_0_var(--color-pinheiro)]">
          <h2 id="titulo-acoes" class="mb-4 font-display text-2xl font-extrabold">Sorteio</h2>

          <?php if ($liberado): ?>
            <p class="mb-4 text-musgo">Os participantes já podem ver quem tiraram. O sorteio não pode mais ser refeito.</p>
            <?php if ($temVisualizado): ?>
              <p class="mb-4 font-semibold"><?= $viram ?> de <?= $ativosMarcados ?> já viram quem tiraram.</p>
            <?php endif; ?>
          <?php endif; ?>

          <div class="flex flex-col gap-3">
            <?php if (!$liberado): ?>
              <form method="post"
                    <?= $sorteado ? 'onsubmit="return confirm(\'Refazer o sorteio? Os pares atuais serão substituídos.\')"' : '' ?>>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="sortear">
                <button type="submit" class="btn h-14 w-full rounded-xl border-0 bg-bengala text-base font-semibold text-white hover:bg-bengala-escuro">
                  <?= $sorteado ? 'Refazer sorteio' : 'Sortear' ?>
                </button>
              </form>
            <?php endif; ?>

            <?php if ($sorteado): ?>
              <button type="button" onclick="document.getElementById('modal-pares').showModal()"
                      class="btn h-12 w-full rounded-xl border-2 border-pinheiro bg-white font-semibold text-pinheiro hover:bg-neve">
                Ver quem tirou quem
              </button>
            <?php endif; ?>

            <?php if ($sorteado && !$liberado): ?>
              <form method="post"
                    onsubmit="return confirm('Liberar o sorteio? Todos poderão ver quem tiraram e NÃO será mais possível refazer o sorteio.')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="liberar">
                <button type="submit" class="btn h-12 w-full rounded-xl border-0 bg-pinheiro-claro font-semibold text-white hover:bg-pinheiro">
                  Liberar para os participantes
                </button>
              </form>
              <p class="text-sm text-musgo">Antes de liberar, você pode testar em "Ver quem eu tirei" (prévia só sua).</p>
            <?php endif; ?>
          </div>
        </section>

        <!-- Dados -->
        <section aria-labelledby="titulo-dados" class="rounded-[22px] border border-[#e4dccf] bg-white p-6">
          <h2 id="titulo-dados" class="mb-4 font-display text-2xl font-extrabold">Dados</h2>
          <form method="post" class="fieldset gap-4">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="dados">
            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Título</span>
              <input type="text" name="titulo" required maxlength="100" value="<?= e($sorteio['titulo']) ?>"
                     class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base">
            </label>
            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Data e hora da troca de presentes</span>
              <input type="datetime-local" name="data_evento" required value="<?= e($dataEventoInput) ?>"
                     class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base">
            </label>
            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Valor máximo (R$)</span>
              <input type="number" name="valor_maximo" min="0" step="0.01" inputmode="decimal" value="<?= e($valorInput) ?>"
                     placeholder="Deixe vazio para não mostrar"
                     class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base">
            </label>
            <button type="submit" class="btn h-12 rounded-xl border-0 bg-pinheiro-claro font-semibold text-white hover:bg-pinheiro">Salvar dados</button>
          </form>
        </section>
      </div>

      <!-- Participantes -->
      <section aria-labelledby="titulo-part" class="rounded-[22px] border border-[#e4dccf] bg-white p-6">
        <div class="mb-1 flex flex-wrap items-baseline justify-between gap-2">
          <h2 id="titulo-part" class="font-display text-2xl font-extrabold">Participantes</h2>
          <span class="text-sm text-musgo"><?= $ativosMarcados ?> marcados</span>
        </div>
        <p class="mb-4 text-sm text-musgo">
          <?php if ($liberado): ?>
            Sorteio liberado: a lista não pode mais ser alterada.
          <?php elseif ($sorteado): ?>
            Alterar a lista <strong>desfaz o sorteio atual</strong>.
          <?php else: ?>
            Marque quem participa deste sorteio.
          <?php endif; ?>
        </p>

        <?php if ($inativosMarcados): ?>
          <div role="alert" class="alert mb-4 border-[#e0b04a] bg-[#fdf3d8] text-sm text-[#6b4d00]">
            Marcados, mas inativos (ficam fora do sorteio): <?= e(implode(', ', $inativosMarcados)) ?>.
          </div>
        <?php endif; ?>

        <form method="post"
              <?= $sorteado && !$liberado ? 'onsubmit="return confirm(\'Salvar a lista vai desfazer o sorteio atual. Continuar?\')"' : '' ?>>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="acao" value="participantes">

          <ul class="mb-5 divide-y divide-[#efe8de]">
            <?php foreach ($usuarios as $u):
                $uid = (int) $u['id'];
                $marcado = isset($participacao[$uid]);
                $qtd = (int) ($qtdPresentes[$uid] ?? 0);
                $restr = count($mapaRestricoes[$uid] ?? []);
                $viu = $marcado && !empty($participacao[$uid]['visualizado_em']);
            ?>
              <li class="flex items-center gap-3 py-2.5 <?= $u['ativo'] ? '' : 'opacity-60' ?>">
                <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                  <input type="checkbox" name="participantes[]" value="<?= $uid ?>" class="checkbox checkbox-success"
                         <?= $marcado ? 'checked' : '' ?> <?= $liberado ? 'disabled' : '' ?>>
                  <span class="truncate font-medium"><?= e($u['nome']) ?><?= $u['ativo'] ? '' : ' <span class="text-xs font-normal text-musgo">(inativo)</span>' ?></span>
                </label>
                <span class="flex shrink-0 items-center gap-1.5 text-xs">
                  <span class="rounded-full px-2 py-0.5 <?= $qtd ? 'bg-[#e8f1eb] text-pinheiro' : 'bg-[#efe8de] text-musgo' ?>"
                        title="Presentes informados"><?= $qtd ? '✓ ' . $qtd . ' presente' . ($qtd > 1 ? 's' : '') : 'sem presentes' ?></span>
                  <?php if ($restr): ?>
                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-bengala-escuro" title="Restrições"><?= $restr ?> restr.</span>
                  <?php endif; ?>
                  <?php if ($liberado && $temVisualizado && $marcado && $u['ativo']): ?>
                    <span class="rounded-full px-2 py-0.5 <?= $viu ? 'bg-pinheiro-claro text-white' : 'bg-[#fdf3d8] text-[#6b4d00]' ?>"><?= $viu ? 'já viu' : 'não viu' ?></span>
                  <?php endif; ?>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>

          <?php if (!$liberado): ?>
            <button type="submit" class="btn h-12 w-full rounded-xl border-0 bg-pinheiro-claro font-semibold text-white hover:bg-pinheiro">Salvar participantes</button>
          <?php endif; ?>
        </form>
      </section>
    </div>

    <?php if ($sorteado): ?>
      <dialog id="modal-pares" class="modal" aria-labelledby="titulo-pares">
        <div class="modal-box max-w-md rounded-[22px] border-2 border-pinheiro bg-white p-7 text-pinheiro">
          <h2 id="titulo-pares" class="font-display text-2xl font-extrabold">Quem tirou quem</h2>
          <p class="mb-4 mt-1 text-sm text-musgo">Só para conferência. Não mostre para ninguém!</p>
          <div class="mb-6 flex max-h-96 flex-col gap-4 overflow-y-auto">
            <?php foreach ($rodas as $n => $roda): ?>
              <div>
                <?php if (count($rodas) > 1): ?>
                  <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-musgo">Roda <?= $n + 1 ?></p>
                <?php endif; ?>
                <ol class="flex flex-col divide-y divide-[#efe8de]">
                  <?php foreach ($roda as $uid): $aid = $pares[$uid]; ?>
                    <li class="flex items-center justify-between gap-3 py-2">
                      <span class="font-medium"><?= e($nomes[$uid] ?? '?') ?></span>
                      <span class="text-sm text-musgo">tirou</span>
                      <span class="text-right font-semibold text-bengala"><?= e($nomes[$aid] ?? '?') ?></span>
                    </li>
                  <?php endforeach; ?>
                </ol>
              </div>
            <?php endforeach; ?>
          </div>
          <form method="dialog">
            <button class="btn h-12 w-full rounded-xl border-pinheiro bg-white font-semibold text-pinheiro hover:bg-neve">Fechar</button>
          </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>fechar</button></form>
      </dialog>
    <?php endif; ?>
  </main>
<?php
layout_fim();
