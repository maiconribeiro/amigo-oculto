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
        <span><strong>Prévia do administrador.</strong> O sorteio ainda não foi liberado: só você está vendo esta página.</span>
      </div>
    <?php endif; ?>

    <?php if ($amigo): ?>
      <section class="palco-sorteio" id="palco" aria-live="polite">
        <div class="raios" id="raios"></div>
        <p id="rotulo" class="relative z-[2] m-0 text-sm font-semibold uppercase tracking-[.14em] text-bengala">Seu amigo oculto está num destes presentes</p>

        <div class="pilha" id="pilha" aria-hidden="true">
          <?php foreach (['', 'verde', 'azul', 'ouro', 'verde', '', 'ouro', 'azul', ''] as $cor): ?>
            <div class="cel"><div class="caixa <?= $cor ?>"><div class="laco"></div><div class="tampa"></div><div class="corpo"></div></div></div>
          <?php endforeach; ?>
        </div>

        <button type="button" id="sortear"
                class="btn relative z-[2] h-14 rounded-xl border-0 bg-bengala px-8 text-base font-semibold text-white hover:bg-bengala-escuro">
          Descobrir quem eu tirei
        </button>

        <div id="revelado" hidden class="relative z-[5] flex w-full flex-col items-center gap-5 px-2">
          <p class="m-0 text-sm font-semibold uppercase tracking-[.14em] text-bengala">Seu amigo oculto é</p>
          <h1 class="m-0 font-display text-5xl font-extrabold tracking-tight sm:text-6xl"><?= e($amigo['nome']) ?></h1>
          <p class="m-0 text-musgo">É você quem vai presentear!</p>

          <?php if ($valor): ?>
            <p class="m-0 rounded-full bg-[#e8f1eb] px-5 py-2 font-semibold text-pinheiro">Presente de até <?= e($valor) ?></p>
          <?php endif; ?>

          <a href="pessoa.php?id=<?= (int) $amigo['id'] ?>"
             class="btn h-14 w-full max-w-sm rounded-xl border-0 bg-bengala text-base font-semibold text-white shadow-[6px_6px_0_var(--color-pinheiro)] hover:bg-bengala-escuro">
            Ver o que <?= e(explode(' ', $amigo['nome'])[0]) ?> quer ganhar
          </a>
          <p class="m-0 text-sm text-musgo">Psiu! Não conte para ninguém.</p>
        </div>
      </section>

      <script>
        (function () {
          const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;
          const espera = (ms) => new Promise((r) => setTimeout(r, calmo ? 0 : ms));
          const CORES = ['#b3202f', '#1d5a3c', '#f2c14e', '#6fb3e8', '#ffffff', '#e8453c'];
          const palco = document.getElementById('palco');
          const pilha = document.getElementById('pilha');
          const rotulo = document.getElementById('rotulo');
          const botao = document.getElementById('sortear');
          const revelado = document.getElementById('revelado');
          const raios = document.getElementById('raios');
          const celulas = [...pilha.children];

          function confetes(qtd) {
            for (let i = 0; i < qtd; i++) {
              const c = document.createElement('i');
              c.className = 'confete';
              c.style.cssText = `left:${Math.random() * 100}%;background:${CORES[i % CORES.length]};--x:${(Math.random() - .5) * 160}px;--r:${(Math.random() - .5) * 900}deg;--d:${1.6 + Math.random() * 1.6}s;--t:${Math.random() * .6}s;` + (i % 3 ? '' : 'border-radius:50%;width:8px;height:8px;');
              palco.appendChild(c);
              setTimeout(() => c.remove(), 4000);
            }
          }
          function estrelas(qtd) {
            for (let i = 0; i < qtd; i++) {
              const s = document.createElement('i');
              const ang = (i / qtd) * Math.PI * 2, dist = 90 + Math.random() * 90, cor = CORES[i % CORES.length];
              s.className = 'estrela';
              s.style.cssText = `background:${cor};box-shadow:0 0 8px ${cor};--x:${Math.cos(ang) * dist}px;--y:${Math.sin(ang) * dist}px;`;
              palco.appendChild(s);
              setTimeout(() => s.remove(), 1200);
            }
          }

          botao.addEventListener('click', async function () {
            botao.hidden = true;
            rotulo.textContent = 'Escolhendo um presente...';

            // O brilho pula de caixa em caixa, cada vez mais devagar
            let atual = -1, passo = 70;
            for (let k = 0; k < 17; k++) {
              let prox;
              do { prox = Math.floor(Math.random() * celulas.length); } while (prox === atual);
              if (atual >= 0) celulas[atual].classList.remove('foco');
              celulas[prox].classList.add('foco');
              atual = prox;
              await espera(passo);
              passo = Math.min(passo * 1.17, 430);
            }
            await espera(450);

            // As outras somem; a escolhida vai para o centro e cresce
            const escolhida = celulas[atual];
            celulas.forEach((c) => { if (c !== escolhida) c.classList.add('sai'); });
            const rp = palco.getBoundingClientRect(), rc = escolhida.getBoundingClientRect();
            const dx = (rp.left + rp.width / 2) - (rc.left + rc.width / 2);
            const dy = (rp.top + rp.height / 2 + 40) - (rc.top + rc.height);
            escolhida.classList.remove('foco');
            escolhida.classList.add('escolhida');
            escolhida.style.transform = `translate(${dx}px,${dy}px)`;
            rotulo.textContent = 'Hmm... quem será?';
            await espera(700);

            // Treme, treme mais forte... e abre!
            const caixa = escolhida.querySelector('.caixa');
            caixa.classList.add('treme');
            await espera(1100);
            rotulo.textContent = 'Está quase...';
            caixa.classList.add('forte');
            await espera(1000);
            caixa.classList.remove('treme', 'forte');
            caixa.classList.add('aberta');
            raios.classList.add('on');
            confetes(110);
            estrelas(36);
            await espera(350);

            pilha.hidden = true;
            rotulo.hidden = true;
            revelado.hidden = false;
            revelado.classList.add('surge');
          });
        })();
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
