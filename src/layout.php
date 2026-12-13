<?php
declare(strict_types=1);

/** Abre o HTML com o tema "Bengala doce" (Tailwind v4 + daisyUI), neve e luzinhas. */
function layout_inicio(string $titulo): void
{
    ?>
<!doctype html>
<html lang="pt-BR" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?></title>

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
  <div id="neve" class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true"></div>
  <div class="pointer-events-none fixed inset-x-0 top-0 z-10" aria-hidden="true">
    <div class="h-0.5 bg-pinheiro"></div>
    <div id="luzes" class="flex justify-between px-6"></div>
  </div>
    <?php
}

/** Topo das páginas internas: nome do site, saudação e botão Sair. */
function layout_cabecalho(array $usuario): void
{
    $primeiroNome = explode(' ', $usuario['nome'])[0];
    ?>
  <header class="relative mx-auto flex max-w-5xl items-center justify-between gap-4 px-6 pt-12">
    <a href="painel.php" class="font-display text-xl font-extrabold">Amigo oculto 2026</a>
    <div class="flex items-center gap-3 text-sm">
      <span class="hidden text-musgo sm:inline">Olá, <strong class="text-pinheiro"><?= e($primeiroNome) ?></strong></span>
      <a href="sair.php" class="btn btn-sm rounded-lg border-pinheiro bg-white text-pinheiro hover:bg-neve">Sair</a>
    </div>
  </header>
    <?php
}

/** Fecha o HTML (inclui o script da neve e das luzinhas). */
function layout_fim(): void
{
    ?>
  <script>
    (function () {
      const cores = ['#f2c14e', '#e8453c', '#5fbf7f', '#6fb3e8'];
      const luzes = document.getElementById('luzes');
      const qtd = Math.max(10, Math.floor(window.innerWidth / 42));
      for (let i = 0; i < qtd; i++) {
        const c = cores[i % 4];
        luzes.insertAdjacentHTML('beforeend',
          `<div class="flex flex-col items-center"><div class="h-2 w-1.5 bg-pinheiro"></div>` +
          `<div class="luz" style="background:${c};box-shadow:0 0 12px ${c};animation-delay:${(i % 4) * 0.4}s"></div></div>`);
      }
      const neve = document.getElementById('neve');
      for (let i = 0; i < 40; i++) {
        const t = 2 + (i * 7) % 5;
        const f = document.createElement('div');
        f.className = 'floco';
        f.style.cssText = `left:${(i * 37) % 100}%;width:${t}px;height:${t}px;opacity:${0.35 + ((i * 13) % 50) / 100};` +
          `animation-duration:${9 + (i * 11) % 9}s;animation-delay:-${(i * 5) % 14}s`;
        neve.appendChild(f);
      }
    })();
  </script>
</body>
</html>
    <?php
}
