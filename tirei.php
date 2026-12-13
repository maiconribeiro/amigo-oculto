<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';
require __DIR__ . '/src/sorteio.php';

$usuario = exigir_login();
$sorteio = sorteio_atual();
$liberado = sorteio_liberado($sorteio);
$sorteado = $sorteio !== null && $sorteio['sorteado_em'] !== null;

// Antes de liberar, o administrador vê uma prévia do PRÓPRIO resultado, para testar.
$previa = !$liberado && $sorteado && $usuario['tipo'] === 'admin';

$amigo = null;
if ($liberado || $previa) {
    $amigo = amigo_do_usuario((int) $sorteio['id'], $usuario['id']);
    if ($amigo && $liberado) {
        marcar_visualizado((int) $sorteio['id'], $usuario['id']);
    }
}
$valor = valor_maximo_formatado($sorteio);

layout_inicio('Quem eu tirei — Amigo oculto 2026');
layout_cabecalho($usuario);
?>
  <main class="relative mx-auto max-w-xl px-6 pb-20 pt-10">
    <a href="painel.php" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-musgo hover:text-pinheiro">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      Voltar
    </a>

    <?php if ($previa): ?>
      <div role="note" class="alert mb-6 border-[#e0b04a] bg-[#fdf3d8] text-[#6b4d00]">
        <strong>Prévia do administrador.</strong> O sorteio ainda não foi liberado: só você está vendo esta página.
      </div>
    <?php endif; ?>

    <?php if ($amigo): ?>
      <section class="flex flex-col items-center text-center" aria-live="polite">
        <p class="mb-2 text-sm font-semibold uppercase tracking-[.14em] text-bengala">Seu amigo oculto é...</p>

        <button type="button" id="abrir-presente"
                class="group my-6 flex cursor-pointer flex-col items-center gap-4 rounded-[28px] border-2 border-pinheiro bg-white px-12 py-10 shadow-[10px_10px_0_var(--color-pinheiro)] transition hover:-translate-y-1"
                aria-controls="revelado">
          <svg class="transition group-hover:rotate-[-6deg]" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="#b3202f" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
          <span class="font-display text-2xl font-extrabold">Toque para abrir</span>
        </button>

        <div id="revelado" hidden class="flex w-full flex-col items-center gap-6">
          <h1 class="font-display text-5xl font-extrabold tracking-tight sm:text-6xl"><?= e($amigo['nome']) ?></h1>

          <?php if ($valor): ?>
            <p class="rounded-full bg-[#e8f1eb] px-5 py-2 font-semibold text-pinheiro">Presente de até <?= e($valor) ?></p>
          <?php endif; ?>

          <a href="pessoa.php?id=<?= (int) $amigo['id'] ?>"
             class="btn h-14 w-full rounded-xl border-0 bg-bengala text-base font-semibold text-white shadow-[6px_6px_0_var(--color-pinheiro)] hover:bg-bengala-escuro">
            Ver o que <?= e(explode(' ', $amigo['nome'])[0]) ?> quer ganhar
          </a>
          <p class="text-sm text-musgo">Psiu! Não conte para ninguém 🤫</p>
        </div>
      </section>

      <script>
        document.getElementById('abrir-presente').addEventListener('click', function () {
          this.hidden = true;
          const revelado = document.getElementById('revelado');
          revelado.hidden = false;
          revelado.animate(
            [{ opacity: 0, transform: 'scale(.85)' }, { opacity: 1, transform: 'scale(1)' }],
            { duration: 450, easing: 'cubic-bezier(.2,.8,.2,1.2)' }
          );
        });
      </script>

    <?php else: ?>
      <div class="flex flex-col items-center gap-4 rounded-[22px] border-2 border-dashed border-[#d9cfc2] bg-white/60 px-6 py-14 text-center">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#b3202f" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
        <?php if (!$liberado && !$previa): ?>
          <h1 class="font-display text-3xl font-extrabold">Ainda não!</h1>
          <p class="text-lg text-musgo">O sorteio ainda não foi liberado. Enquanto isso, que tal informar o que você quer ganhar?</p>
          <a href="quero-ganhar.php" class="btn h-12 rounded-xl border-0 bg-bengala px-6 font-semibold text-white hover:bg-bengala-escuro">Informar o que eu quero ganhar</a>
        <?php else: ?>
          <h1 class="font-display text-3xl font-extrabold">Você não está neste sorteio</h1>
          <p class="text-lg text-musgo">Se achar que é um engano, fale com o Maicon.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
<?php
layout_fim();
