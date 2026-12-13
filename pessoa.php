<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';
require __DIR__ . '/src/Presentes.php';

$usuario = exigir_login();

$stmt = db()->prepare('SELECT id, nome FROM usuarios WHERE id = ? AND ativo = 1');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$pessoa = $stmt->fetch();

$lista = $pessoa ? (new Presentes(db()))->listarDoUsuario((int) $pessoa['id']) : [];

layout_inicio(($pessoa ? $pessoa['nome'] : 'Pessoa não encontrada') . ' — Amigo oculto 2026');
layout_cabecalho($usuario);
?>
  <main class="relative mx-auto max-w-5xl px-6 pb-20 pt-10">
    <a href="painel.php" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-musgo hover:text-pinheiro">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      Voltar
    </a>

    <?php if (!$pessoa): ?>
      <h1 class="font-display text-4xl font-extrabold tracking-tight">Pessoa não encontrada</h1>

    <?php else: ?>
      <p class="mb-2 text-sm font-semibold uppercase tracking-[.14em] text-bengala">O que quer ganhar</p>
      <h1 class="mb-8 font-display text-4xl font-extrabold tracking-tight sm:text-5xl"><?= e($pessoa['nome']) ?></h1>

      <?php if (!$lista): ?>
        <div class="flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-[#d9cfc2] bg-white/60 px-6 py-16 text-center">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#b3202f" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
          <p class="text-lg font-medium"><?= e($pessoa['nome']) ?> ainda não informou o que quer ganhar</p>
        </div>

      <?php else: ?>
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
          <?php foreach ($lista as $p): ?>
            <li>
              <button type="button" onclick="document.getElementById('presente-<?= (int) $p['id'] ?>').showModal()"
                      class="group flex h-full w-full cursor-pointer flex-col overflow-hidden rounded-2xl border border-[#e4dccf] bg-white text-left transition hover:-translate-y-0.5 hover:border-pinheiro hover:shadow-[4px_4px_0_var(--color-pinheiro)]">
                <?php if ($p['foto']): ?>
                  <img src="<?= e($p['foto']) ?>" alt="" class="aspect-square w-full object-cover">
                <?php else: ?>
                  <span class="flex aspect-square w-full items-center justify-center bg-[#f3ece2]" aria-hidden="true">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#b3202f" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
                  </span>
                <?php endif; ?>
                <span class="p-4 font-semibold leading-snug"><?= e($p['titulo']) ?></span>
              </button>
            </li>
          <?php endforeach; ?>
        </ul>

        <?php foreach ($lista as $p): ?>
          <dialog id="presente-<?= (int) $p['id'] ?>" class="modal" aria-labelledby="titulo-presente-<?= (int) $p['id'] ?>">
            <div class="modal-box max-w-lg rounded-[22px] border-2 border-pinheiro bg-white p-0 text-pinheiro">
              <?php if ($p['foto']): ?>
                <img src="<?= e($p['foto']) ?>" alt="Foto de <?= e($p['titulo']) ?>" class="max-h-96 w-full bg-neve object-contain">
              <?php endif; ?>
              <div class="flex flex-col gap-4 p-7">
                <h2 id="titulo-presente-<?= (int) $p['id'] ?>" class="font-display text-2xl font-extrabold"><?= e($p['titulo']) ?></h2>
                <?php if ($p['detalhes']): ?>
                  <p class="whitespace-pre-line text-musgo"><?= e($p['detalhes']) ?></p>
                <?php endif; ?>
                <?php if ($p['link']): ?>
                  <a href="<?= e($p['link']) ?>" target="_blank" rel="noopener noreferrer nofollow"
                     class="btn h-12 rounded-xl border-0 bg-bengala font-semibold text-white hover:bg-bengala-escuro">
                    Abrir link do presente
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                  </a>
                <?php endif; ?>
                <?php if (!$p['detalhes'] && !$p['link'] && !$p['foto']): ?>
                  <p class="text-musgo">Sem mais detalhes.</p>
                <?php endif; ?>
                <form method="dialog">
                  <button class="btn h-12 w-full rounded-xl border-pinheiro bg-white font-semibold text-pinheiro hover:bg-neve">Fechar</button>
                </form>
              </div>
            </div>
            <form method="dialog" class="modal-backdrop"><button>fechar</button></form>
          </dialog>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>
<?php
layout_fim();
