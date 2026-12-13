<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';
require __DIR__ . '/src/restricoes.php';

$admin = exigir_admin();
$aviso = null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alvoId = (int) ($_POST['usuario_id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erro = 'Sua sessão expirou. Tente de novo.';
    } elseif ($acao === 'ativo') {
        if ($alvoId === $admin['id']) {
            $erro = 'Você não pode desativar a si mesmo.';
        } else {
            $ativo = isset($_POST['ativo']) ? 1 : 0;
            db()->prepare('UPDATE usuarios SET ativo = ? WHERE id = ?')->execute([$ativo, $alvoId]);
            redirecionar('usuarios.php?ok=ativo#u' . $alvoId);
        }
    } elseif ($acao === 'nova_senha') {
        $stmt = db()->prepare('SELECT nome, login FROM usuarios WHERE id = ?');
        $stmt->execute([$alvoId]);
        $alvo = $stmt->fetch();
        if (!$alvo || $alvoId === $admin['id']) {
            $erro = 'Não foi possível gerar a senha para este usuário.';
        } else {
            $senha = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            db()->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')
                ->execute([password_hash($senha, PASSWORD_DEFAULT), $alvoId]);
            // Mostrada uma única vez, logo após o redirecionamento.
            $_SESSION['nova_senha'] = ['nome' => $alvo['nome'], 'login' => $alvo['login'], 'senha' => $senha];
            redirecionar('usuarios.php#u' . $alvoId);
        }
    } elseif ($acao === 'restricoes') {
        salvar_restricoes($alvoId, (array) ($_POST['proibidos'] ?? []));
        redirecionar('usuarios.php?ok=restricoes#u' . $alvoId);
    }
}

$aviso = match ($_GET['ok'] ?? '') {
    'ativo'      => 'Situação do usuário atualizada.',
    'restricoes' => 'Restrições salvas.',
    default      => null,
};

$usuarios = db()->query('SELECT id, nome, login, tipo, ativo FROM usuarios ORDER BY nome')->fetchAll();
$nomes = array_column($usuarios, 'nome', 'id');
$mapa = restricoes_mapa();
$qtdPresentes = db()->query('SELECT usuario_id, COUNT(*) FROM presentes GROUP BY usuario_id')->fetchAll(PDO::FETCH_KEY_PAIR);

$novaSenha = $_SESSION['nova_senha'] ?? null;
unset($_SESSION['nova_senha']);
if ($novaSenha) {
    $site = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'maicon.gt.tc');
    $loginSemAcento = strtr($novaSenha['login'], ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c']);
    $textoSenha = 'Olá ' . explode(' ', $novaSenha['nome'])[0] . "!\n\n"
        . "Aqui está sua nova senha do nosso amigo oculto.\n"
        . 'Acesse: ' . $site . "\n\n"
        . 'Login: ' . $loginSemAcento . "\n"
        . 'Senha: ' . $novaSenha['senha'];
}

layout_inicio('Gerenciar usuários — Amigo oculto 2026');
layout_cabecalho($admin);
?>
  <main class="relative mx-auto max-w-5xl px-6 pb-20 pt-10">
    <a href="painel.php" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-musgo hover:text-pinheiro">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      Voltar
    </a>

    <p class="mb-2 text-sm font-semibold uppercase tracking-[.14em] text-bengala">Administração</p>
    <h1 class="mb-2 font-display text-4xl font-extrabold tracking-tight">Gerenciar usuários</h1>
    <p class="mb-6 text-musgo">Restrição: quem a pessoa <strong>não pode tirar</strong> no amigo oculto. Vale para todos os sorteios.</p>

    <?php if ($aviso): ?>
      <div role="status" class="alert mb-5 border-pinheiro/20 bg-[#e8f1eb] text-pinheiro"><?= e($aviso) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div role="alert" class="alert mb-5 border-bengala/30 bg-red-50 text-bengala-escuro"><?= e($erro) ?></div>
    <?php endif; ?>

    <div class="overflow-x-auto rounded-2xl border-2 border-pinheiro bg-white">
      <table class="table table-sm sm:table-md">
        <thead class="bg-neve text-pinheiro">
          <tr>
            <th>Nome</th>
            <th class="hidden sm:table-cell">Login</th>
            <th>Ativo</th>
            <th class="text-center">Presentes</th>
            <th>Não pode tirar / senha</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($usuarios as $u):
              $id = (int) $u['id'];
              $proibidos = $mapa[$id] ?? [];
              $nomesProibidos = array_map(static fn (int $p): string => $nomes[$p] ?? '?', $proibidos);
              sort($nomesProibidos);
          ?>
            <tr id="u<?= $id ?>" class="align-top <?= $u['ativo'] ? '' : 'opacity-60' ?>">
              <td class="font-medium">
                <?= e($u['nome']) ?>
                <?php if ($u['tipo'] === 'admin'): ?>
                  <span class="badge badge-sm ml-1 border-0 bg-pinheiro-claro text-white">admin</span>
                <?php endif; ?>
                <div class="font-mono text-xs font-normal text-musgo sm:hidden"><?= e($u['login']) ?></div>
              </td>
              <td class="hidden font-mono text-sm text-musgo sm:table-cell"><?= e($u['login']) ?></td>
              <td>
                <?php if ($id === $admin['id']): ?>
                  <span class="text-sm text-musgo">Você</span>
                <?php else: ?>
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="acao" value="ativo">
                    <input type="hidden" name="usuario_id" value="<?= $id ?>">
                    <label class="flex cursor-pointer items-center gap-2">
                      <input type="checkbox" name="ativo" class="toggle toggle-success" onchange="this.form.submit()"
                             <?= $u['ativo'] ? 'checked' : '' ?> aria-label="<?= e($u['nome']) ?> ativo">
                      <span class="hidden text-sm sm:inline"><?= $u['ativo'] ? 'Ativo' : 'Inativo' ?></span>
                    </label>
                    <noscript><button class="btn btn-xs">Salvar</button></noscript>
                  </form>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php $qtd = (int) ($qtdPresentes[$id] ?? 0); ?>
                <?php if ($qtd > 0): ?>
                  <span class="inline-flex items-center gap-1 font-semibold text-pinheiro-claro" title="<?= $qtd ?> presente(s) informado(s)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <?= $qtd ?>
                  </span>
                <?php else: ?>
                  <span class="text-musgo" title="Ainda não informou">—</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="flex flex-wrap items-center gap-1.5">
                  <?php if (!$nomesProibidos): ?>
                    <span class="text-sm text-musgo">Nenhuma restrição</span>
                  <?php else: ?>
                    <?php foreach ($nomesProibidos as $n): ?>
                      <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-sm font-medium text-bengala-escuro"><?= e($n) ?></span>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <button type="button" onclick="document.getElementById('restricoes-<?= $id ?>').showModal()"
                          class="btn btn-xs h-8 rounded-lg border-pinheiro bg-white text-pinheiro hover:bg-neve">
                    Editar
                  </button>
                </div>
                <?php if ($id !== $admin['id']): ?>
                  <form method="post" class="mt-2"
                        onsubmit="return confirm('Gerar uma nova senha para ' + this.dataset.nome + '? A senha atual deixa de funcionar.')"
                        data-nome="<?= e($u['nome']) ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="acao" value="nova_senha">
                    <input type="hidden" name="usuario_id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-ghost btn-xs h-8 rounded-lg px-2 text-bengala hover:bg-red-50">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                      Nova senha
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php foreach ($usuarios as $u):
        $id = (int) $u['id'];
        $proibidos = $mapa[$id] ?? [];
    ?>
      <dialog id="restricoes-<?= $id ?>" class="modal" aria-labelledby="titulo-restricoes-<?= $id ?>">
        <div class="modal-box max-w-md rounded-[22px] border-2 border-pinheiro bg-white p-7 text-pinheiro">
          <h2 id="titulo-restricoes-<?= $id ?>" class="font-display text-2xl font-extrabold"><?= e($u['nome']) ?></h2>
          <p class="mb-5 mt-1 text-musgo">Marque quem <?= e(explode(' ', $u['nome'])[0]) ?> <strong>não pode tirar</strong>.</p>

          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="restricoes">
            <input type="hidden" name="usuario_id" value="<?= $id ?>">

            <ul class="mb-6 flex max-h-80 flex-col gap-1 overflow-y-auto">
              <?php foreach ($usuarios as $outro):
                  if ((int) $outro['id'] === $id) continue; ?>
                <li>
                  <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-2 hover:bg-neve">
                    <input type="checkbox" name="proibidos[]" value="<?= (int) $outro['id'] ?>" class="checkbox checkbox-error"
                           <?= in_array((int) $outro['id'], $proibidos, true) ? 'checked' : '' ?>>
                    <span><?= e($outro['nome']) ?><?= $outro['ativo'] ? '' : ' <span class="text-xs text-musgo">(inativo)</span>' ?></span>
                  </label>
                </li>
              <?php endforeach; ?>
            </ul>

            <div class="flex gap-3">
              <button type="button" onclick="this.closest('dialog').close()"
                      class="btn h-12 flex-1 rounded-xl border-pinheiro bg-white font-semibold text-pinheiro hover:bg-neve">Cancelar</button>
              <button type="submit"
                      class="btn h-12 flex-1 rounded-xl border-0 bg-bengala font-semibold text-white hover:bg-bengala-escuro">Salvar</button>
            </div>
          </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>fechar</button></form>
      </dialog>
    <?php endforeach; ?>
    <?php if ($novaSenha): ?>
      <dialog id="modal-nova-senha" class="modal" aria-labelledby="titulo-nova-senha">
        <div class="modal-box max-w-md rounded-[22px] border-2 border-pinheiro bg-white p-7 text-pinheiro">
          <h2 id="titulo-nova-senha" class="font-display text-2xl font-extrabold">Nova senha gerada</h2>
          <p class="mb-4 mt-1 text-musgo">Copie a mensagem e envie para <?= e($novaSenha['nome']) ?>. Ela só aparece agora.</p>
          <textarea id="texto-nova-senha" readonly rows="8"
                    class="textarea mb-4 w-full rounded-xl border-[#b9c4bc] bg-neve font-mono text-sm"><?= e($textoSenha) ?></textarea>
          <div class="flex gap-3">
            <button type="button" onclick="this.closest('dialog').close()"
                    class="btn h-12 flex-1 rounded-xl border-pinheiro bg-white font-semibold text-pinheiro hover:bg-neve">Fechar</button>
            <button type="button" id="copiar-nova-senha"
                    class="btn h-12 flex-1 rounded-xl border-0 bg-bengala font-semibold text-white hover:bg-bengala-escuro">Copiar mensagem</button>
          </div>
        </div>
      </dialog>
      <script>
        (function () {
          const modal = document.getElementById('modal-nova-senha');
          const texto = document.getElementById('texto-nova-senha');
          const botao = document.getElementById('copiar-nova-senha');
          modal.showModal();
          botao.addEventListener('click', async function () {
            try {
              await navigator.clipboard.writeText(texto.value);
            } catch (e) {
              texto.select();
              document.execCommand('copy');
            }
            botao.textContent = 'Copiado!';
          });
        })();
      </script>
    <?php endif; ?>
  </main>
<?php
layout_fim();
