<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';

if (usuario_logado()) {
    redirecionar('painel.php');
}

$erro = isset($_GET['erro']);

layout_inicio('Amigo oculto 2026');
?>
  <main class="relative mx-auto flex min-h-screen max-w-6xl flex-col items-center justify-center gap-12 px-6 pb-16 pt-24 lg:flex-row lg:gap-20">

    <!-- Título e contagem -->
    <section class="flex flex-1 flex-col gap-7 text-center lg:text-left">
      <div class="flex items-center justify-center gap-3 text-sm font-semibold uppercase tracking-[.14em] text-bengala lg:justify-start">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
        Família reunida
      </div>

      <h1 class="font-display text-6xl font-extrabold leading-[.98] tracking-tight sm:text-7xl lg:text-[84px]">Amigo oculto 2026</h1>

      <p class="mx-auto max-w-md text-lg leading-relaxed text-musgo lg:mx-0">
        A troca de presentes é na véspera de Natal, 24 de dezembro, às 20h.
      </p>

      <div id="contagem" class="flex justify-center gap-3 sm:gap-3.5 lg:justify-start" aria-live="polite">
        <?php foreach (['dias' => 'dias', 'horas' => 'horas', 'min' => 'min', 'seg' => 'seg'] as $id => $rotulo): ?>
          <div class="w-20 rounded-2xl border border-bengala-escuro bg-bengala py-3.5 text-center sm:w-24">
            <div id="c-<?= $id ?>" class="font-display text-3xl font-extrabold leading-tight text-white sm:text-[38px]">--</div>
            <div class="mt-1 text-xs uppercase tracking-widest text-red-100"><?= $rotulo ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Login -->
    <form action="login.php" method="post"
          class="w-full max-w-sm rounded-[22px] border-2 border-pinheiro bg-white p-10 shadow-[10px_10px_0_var(--color-pinheiro)]">
      <h2 class="mb-6 font-display text-3xl font-extrabold">Entrar</h2>

      <?php if ($erro): ?>
        <div role="alert" class="alert mb-5 border-bengala/30 bg-red-50 text-bengala-escuro">
          Login ou senha incorretos.
        </div>
      <?php endif; ?>

      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <fieldset class="fieldset gap-5">
        <label class="flex flex-col gap-2">
          <span class="text-sm font-semibold">Login</span>
          <input type="text" name="login" autocomplete="username" required
                 class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base focus:outline-bengala">
        </label>
        <label class="flex flex-col gap-2">
          <span class="text-sm font-semibold">Senha</span>
          <input type="password" name="senha" autocomplete="current-password" required
                 class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base focus:outline-bengala">
        </label>
        <button type="submit"
                class="btn mt-2 h-13 rounded-xl border-0 bg-pinheiro-claro text-[17px] font-semibold text-white hover:bg-pinheiro">
          Entrar
        </button>
      </fieldset>
    </form>
  </main>

  <script>
    // Contagem regressiva até 24/12/2026 às 20h (horário de Brasília)
    const alvo = Date.parse('2026-12-24T20:00:00-03:00');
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
