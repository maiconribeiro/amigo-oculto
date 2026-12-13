<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';
require __DIR__ . '/src/sorteio.php';
require __DIR__ . '/src/Presentes.php';

$usuario = exigir_login();
$primeiroNome = explode(' ', $usuario['nome'])[0];

// Sempre vale o sorteio mais recente.
$sorteio = sorteio_atual();
$participantes = $sorteio ? participantes_do_sorteio((int) $sorteio['id']) : [];
$desejos = $sorteio ? (new Presentes(db()))->titulosDoSorteio((int) $sorteio['id']) : [];

$dataEvento = new DateTimeImmutable($sorteio['data_evento'] ?? '2026-12-24 20:00:00', new DateTimeZone('America/Sao_Paulo'));
$horaEvento = $dataEvento->format('i') === '00' ? $dataEvento->format('G') . 'h' : $dataEvento->format('G\hi');

// Botão em destaque: "Ver quem eu tirei" só quando a pessoa já informou o que quer
// ganhar E o sorteio já foi feito E liberado. Nos outros casos, "Informar o que eu quero ganhar".
$jaInformou = (new Presentes(db()))->listarDoUsuario($usuario['id']) !== [];
$destaqueTirei = $jaInformou && sorteio_liberado($sorteio);
$valorMaximo = valor_maximo_formatado($sorteio);

$icone = [
    'informar' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
    'tirei'    => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>',
    'sorteio'  => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.2" fill="currentColor"/><circle cx="15.5" cy="15.5" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/></svg>',
    'usuarios' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
];
$informar = ['href' => 'quero-ganhar.php', 'texto' => 'Informar o que eu quero ganhar', 'icone' => $icone['informar'], 'destaque' => !$destaqueTirei];
$tirei    = ['href' => 'tirei.php', 'texto' => 'Ver quem eu tirei', 'icone' => $icone['tirei'], 'destaque' => $destaqueTirei];
$botoes   = $destaqueTirei ? [$tirei, $informar] : [$informar, $tirei]; // o destaque vem primeiro
if ($usuario['tipo'] === 'admin') {
    $botoes[] = ['href' => 'gerenciar-sorteio.php', 'texto' => 'Gerenciar sorteio', 'icone' => $icone['sorteio'], 'destaque' => false];
    $botoes[] = ['href' => 'usuarios.php', 'texto' => 'Gerenciar usuários', 'icone' => $icone['usuarios'], 'destaque' => false];
}

function iniciais(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome));
    $primeira = mb_substr($partes[0], 0, 1);
    $ultima = count($partes) > 1 ? mb_substr(end($partes), 0, 1) : '';
    return mb_strtoupper($primeira . $ultima);
}

layout_inicio('Amigo oculto 2026');
?>
<?php layout_cabecalho($usuario); ?>

  <main class="relative mx-auto max-w-5xl px-6 pb-20 pt-10">

    <section class="mb-12">
      <p class="mb-2 text-sm font-semibold uppercase tracking-[.14em] text-bengala">Família reunida</p>
      <h1 class="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">Olá, <?= e($primeiroNome) ?>!</h1>

      <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-3">
        <p class="text-musgo">Faltam para a troca de presentes <span class="whitespace-nowrap">(<?= $dataEvento->format('d/m') ?>, às <?= e($horaEvento) ?>):</span></p>
        <div class="flex gap-2.5" aria-live="polite">
          <?php foreach (['dias', 'horas', 'min', 'seg'] as $id): ?>
            <div class="w-16 rounded-xl border border-bengala-escuro bg-bengala py-2 text-center">
              <div id="c-<?= $id ?>" class="font-display text-2xl font-extrabold leading-tight text-white">--</div>
              <div class="text-[10px] uppercase tracking-widest text-red-100"><?= $id ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($valorMaximo): ?>
        <p class="mt-5 inline-block rounded-full bg-[#e8f1eb] px-4 py-1.5 font-semibold text-pinheiro">Presente de até <?= e($valorMaximo) ?></p>
      <?php endif; ?>

      <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:gap-4">
        <?php foreach ($botoes as $b): ?>
          <a href="<?= e($b['href']) ?>"
             class="btn rounded-xl font-semibold sm:flex-1 <?= $b['destaque']
                 ? 'h-16 border-0 bg-bengala text-lg text-white shadow-[6px_6px_0_var(--color-pinheiro)] hover:bg-bengala-escuro sm:h-14 sm:text-base'
                 : 'h-12 border-2 border-pinheiro bg-white text-sm text-pinheiro hover:bg-neve sm:h-14 sm:text-base' ?>">
            <?= $b['icone'] ?>
            <?= e($b['texto']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <div class="grid gap-10 lg:grid-cols-2">

      <section aria-labelledby="titulo-participantes">
        <h2 id="titulo-participantes" class="mb-1 font-display text-2xl font-extrabold">Quem está participando?</h2>
        <p class="mb-5 text-sm text-musgo"><?= count($participantes) ?> pessoas no amigo oculto</p>

        <ul class="grid gap-3 sm:grid-cols-2">
          <?php foreach ($participantes as $i => $p): ?>
            <li>
              <a href="pessoa.php?id=<?= (int) $p['id'] ?>"
                 class="flex items-center gap-3 rounded-2xl border border-[#e4dccf] bg-white p-3 transition hover:-translate-y-0.5 hover:border-pinheiro hover:shadow-[4px_4px_0_var(--color-pinheiro)]">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full font-display text-sm font-extrabold text-white <?= $i % 2 ? 'bg-pinheiro-claro' : 'bg-bengala' ?>">
                  <?= e(iniciais($p['nome'])) ?>
                </span>
                <span class="font-medium leading-tight"><?= e($p['nome']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section aria-labelledby="titulo-desejos">
        <h2 id="titulo-desejos" class="mb-5 font-display text-2xl font-extrabold">O que o pessoal quer ganhar?</h2>

        <?php if (!$desejos): ?>
          <div class="flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-[#d9cfc2] bg-white/60 px-6 py-14 text-center">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#b3202f" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
            <p class="text-lg font-medium">Ninguém informou nada ainda :(</p>
          </div>
        <?php else: ?>
          <ul class="flex flex-wrap gap-2.5">
            <?php foreach ($desejos as $d): ?>
              <li class="rounded-full border border-pinheiro/20 bg-white px-4 py-2 font-medium"><?= e($d) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

    </div>
  </main>

  <script>
    // Contagem regressiva até a troca de presentes do sorteio mais recente
    const alvo = Date.parse('<?= $dataEvento->format(DATE_ATOM) ?>');
    const pad = (n) => String(n).padStart(2, '0');
    function atualizar() {
      let s = Math.max(0, Math.floor((alvo - Date.now()) / 1000));
      const d = Math.floor(s / 86400); s %= 86400;
      const h = Math.floor(s / 3600);  s %= 3600;
      const m = Math.floor(s / 60);    s %= 60;
      document.getElementById('c-dias').textContent = d;
      document.getElementById('c-horas').textContent = pad(h);
      document.getElementById('c-min').textContent = pad(m);
      document.getElementById('c-seg').textContent = pad(s);
    }
    atualizar();
    setInterval(atualizar, 1000);
  </script>
<?php
layout_fim();
