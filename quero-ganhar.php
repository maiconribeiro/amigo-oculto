<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/layout.php';
require __DIR__ . '/src/Presentes.php';
require __DIR__ . '/src/upload.php';

$usuario = exigir_login();
$presentes = new Presentes(db());

$erro = null;
$dados = ['titulo' => '', 'detalhes' => '', 'link' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'titulo'   => (string) ($_POST['titulo'] ?? ''),
        'detalhes' => (string) ($_POST['detalhes'] ?? ''),
        'link'     => (string) ($_POST['link'] ?? ''),
    ];

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erro = 'Sua sessão expirou. Envie o formulário de novo.';
    } elseif (($_POST['acao'] ?? '') === 'excluir') {
        $foto = $presentes->excluir((int) ($_POST['id'] ?? 0), $usuario['id']);
        if ($foto !== false) {
            apagar_foto_presente($foto);
        }
        redirecionar('quero-ganhar.php?excluido=1');
    } elseif (empty($_POST) && empty($_FILES)) {
        // Acontece quando o arquivo passa do limite do servidor
        $erro = 'A foto pode ter no máximo 5 MB.';
    } else {
        $foto = null;
        try {
            Presentes::validar($dados); // valida antes de salvar a foto
            $foto = salvar_foto_presente($_FILES['foto'] ?? null);
            $presentes->criar($usuario['id'], $dados + ['foto' => $foto]);
            redirecionar('quero-ganhar.php?salvo=1');
        } catch (InvalidArgumentException $e) {
            apagar_foto_presente($foto);
            $erro = $e->getMessage();
        }
    }
}

$meus = $presentes->listarDoUsuario($usuario['id']);
$salvo = isset($_GET['salvo']);
$excluido = isset($_GET['excluido']);

layout_inicio('O que eu quero ganhar — Amigo oculto 2026');
layout_cabecalho($usuario);
?>
  <main class="relative mx-auto max-w-5xl px-6 pb-20 pt-10">
    <a href="painel.php" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-musgo hover:text-pinheiro">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      Voltar
    </a>

    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">

      <section aria-labelledby="titulo-form">
        <h1 id="titulo-form" class="mb-2 font-display text-4xl font-extrabold tracking-tight">O que eu quero ganhar</h1>
        <p class="mb-6 text-musgo">Conte uma ideia de presente. Só o nome é obrigatório.</p>

        <?php if ($salvo): ?>
          <div role="status" class="alert mb-5 border-pinheiro/20 bg-[#e8f1eb] text-pinheiro">Presente registrado!</div>
        <?php endif; ?>
        <?php if ($excluido): ?>
          <div role="status" class="alert mb-5 border-pinheiro/20 bg-[#e8f1eb] text-pinheiro">Presente excluído.</div>
        <?php endif; ?>
        <?php if ($erro): ?>
          <div role="alert" class="alert mb-5 border-bengala/30 bg-red-50 text-bengala-escuro"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data"
              class="rounded-[22px] border-2 border-pinheiro bg-white p-8 shadow-[10px_10px_0_var(--color-pinheiro)]">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="MAX_FILE_SIZE" value="<?= FOTO_MAX_BYTES ?>">

          <fieldset class="fieldset gap-5">
            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Título <span class="text-bengala">*</span></span>
              <input type="text" name="titulo" required maxlength="<?= Presentes::TITULO_MAX ?>"
                     value="<?= e($dados['titulo']) ?>" placeholder="Ex.: Livro de receitas"
                     class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base focus:outline-bengala">
            </label>

            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Detalhes</span>
              <textarea name="detalhes" rows="4" placeholder="Tamanho, cor, modelo, marca..."
                        class="textarea w-full rounded-xl border-[#b9c4bc] bg-neve text-base focus:outline-bengala"><?= e($dados['detalhes']) ?></textarea>
            </label>

            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Link</span>
              <input type="url" name="link" maxlength="<?= Presentes::LINK_MAX ?>"
                     value="<?= e($dados['link']) ?>" placeholder="https://..."
                     class="input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve text-base focus:outline-bengala">
            </label>

            <label class="flex flex-col gap-2">
              <span class="text-sm font-semibold">Foto</span>
              <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                     class="file-input h-12 w-full rounded-xl border-[#b9c4bc] bg-neve">
              <span class="text-xs text-musgo">JPG, PNG ou WEBP, até 5 MB.</span>
            </label>

            <button type="submit"
                    class="btn mt-2 h-13 rounded-xl border-0 bg-bengala text-[17px] font-semibold text-white hover:bg-bengala-escuro">
              Registrar presente
            </button>
          </fieldset>
        </form>
      </section>

      <section aria-labelledby="titulo-meus">
        <h2 id="titulo-meus" class="mb-5 font-display text-2xl font-extrabold">O que eu já informei</h2>

        <?php if (!$meus): ?>
          <div class="rounded-2xl border-2 border-dashed border-[#d9cfc2] bg-white/60 px-6 py-12 text-center text-musgo">
            Você ainda não informou nenhum presente.
          </div>
        <?php else: ?>
          <ul class="flex flex-col gap-3">
            <?php foreach ($meus as $p): ?>
              <li class="flex items-start gap-4 rounded-2xl border border-[#e4dccf] bg-white p-4">
                <?php if ($p['foto']): ?>
                  <img src="<?= e($p['foto']) ?>" alt="" class="h-20 w-20 shrink-0 rounded-xl object-cover">
                <?php endif; ?>
                <div class="min-w-0 flex-1">
                  <p class="font-semibold"><?= e($p['titulo']) ?></p>
                  <?php if ($p['detalhes']): ?>
                    <p class="mt-1 whitespace-pre-line text-sm text-musgo"><?= e($p['detalhes']) ?></p>
                  <?php endif; ?>
                  <?php if ($p['link']): ?>
                    <a href="<?= e($p['link']) ?>" target="_blank" rel="noopener noreferrer nofollow"
                       class="mt-1 inline-block max-w-full truncate text-sm font-medium text-bengala underline">Ver link</a>
                  <?php endif; ?>
                </div>
                <form method="post" class="shrink-0"
                      onsubmit="return confirm('Excluir &quot;' + this.dataset.titulo + '&quot;?')" data-titulo="<?= e($p['titulo']) ?>">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="acao" value="excluir">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" aria-label="Excluir <?= e($p['titulo']) ?>"
                          class="btn btn-sm btn-ghost h-10 rounded-lg px-3 text-bengala hover:bg-red-50">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                    Excluir
                  </button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

    </div>
  </main>
<?php
layout_fim();
