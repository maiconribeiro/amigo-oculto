<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';

exigir_login();

layout_inicio('Em breve — Amigo oculto 2026');
?>
  <main class="relative mx-auto flex min-h-screen max-w-md flex-col items-center justify-center gap-5 px-6 text-center">
    <h1 class="font-display text-4xl font-extrabold">Em breve!</h1>
    <p class="text-lg text-musgo">Esta página ainda está sendo preparada.</p>
    <a href="painel.php" class="btn h-12 rounded-xl border-0 bg-pinheiro-claro px-6 font-semibold text-white hover:bg-pinheiro">Voltar</a>
  </main>
<?php
layout_fim();
