<?php
declare(strict_types=1);
$aviso = $_GET['aviso'] ?? null;
?>
<!doctype html>
<html lang="pt-BR" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Amigo oculto 2026</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

  <style type="text/tailwindcss">
    @theme {
      --font-sans: "Inter", sans-serif;
      --font-display: "Bricolage Grotesque", sans-serif;
      --color-neve: #faf6f0;
      --color-pinheiro: #183d2c;
      --color-pinheiro-claro: #1d5a3c;
      --color-bengala: #b3202f;
      --color-bengala-escuro: #8f1824;
      --color-musgo: #4a5f53;
    }
    @keyframes cair { from { transform: translateY(-20px); } to { transform: translateY(110vh); } }
    @keyframes piscar { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
    .floco { position: absolute; top: 0; border-radius: 9999px; background: #c9b9a6; animation: cair linear infinite; }
    .luz { width: 14px; height: 20px; border-radius: 50% 50% 45% 45%; animation: piscar 1.6s ease-in-out infinite; }
    @media (prefers-reduced-motion: reduce) { .floco, .luz { animation: none; } }
  </style>
</head>
<body class="min-h-screen bg-neve font-sans text-pinheiro">

  <!-- Neve -->
  <div id="neve" class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true"></div>

  <!-- Luzinhas -->
  <div class="pointer-events-none fixed inset-x-0 top-0 z-10" aria-hidden="true">
    <div class="h-0.5 bg-pinheiro"></div>
    <div id="luzes" class="flex justify-between px-6"></div>
  </div>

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

      <?php if ($aviso === 'em-breve'): ?>
        <div role="status" class="alert mb-5 border-pinheiro/20 bg-neve text-pinheiro">
          O login ainda está sendo preparado. Volte em breve!
        </div>
      <?php endif; ?>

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

    // Luzinhas
    const cores = ['#f2c14e', '#e8453c', '#5fbf7f', '#6fb3e8'];
    const luzes = document.getElementById('luzes');
    const qtdLuzes = Math.max(10, Math.floor(window.innerWidth / 42));
    for (let i = 0; i < qtdLuzes; i++) {
      const c = cores[i % 4];
      luzes.insertAdjacentHTML('beforeend',
        `<div class="flex flex-col items-center"><div class="h-2 w-1.5 bg-pinheiro"></div>` +
        `<div class="luz" style="background:${c};box-shadow:0 0 12px ${c};animation-delay:${(i % 4) * 0.4}s"></div></div>`);
    }

    // Neve
    const neve = document.getElementById('neve');
    for (let i = 0; i < 40; i++) {
      const t = 2 + (i * 7) % 5;
      const f = document.createElement('div');
      f.className = 'floco';
      f.style.cssText = `left:${(i * 37) % 100}%;width:${t}px;height:${t}px;opacity:${0.35 + ((i * 13) % 50) / 100};` +
        `animation-duration:${9 + (i * 11) % 9}s;animation-delay:-${(i * 5) % 14}s`;
      neve.appendChild(f);
    }
  </script>
</body>
</html>
