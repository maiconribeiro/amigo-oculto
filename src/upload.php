<?php
declare(strict_types=1);

const FOTO_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const FOTO_PASTA     = 'uploads/presentes';

/**
 * Salva a foto enviada no formulário e devolve o caminho relativo (ex.: uploads/presentes/ab12.jpg).
 * Devolve null se nenhuma foto foi enviada.
 *
 * @throws InvalidArgumentException com a mensagem para mostrar ao usuário
 */
function salvar_foto_presente(?array $arquivo): ?string
{
    if ($arquivo === null || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE
        || $arquivo['size'] > FOTO_MAX_BYTES) {
        throw new InvalidArgumentException('A foto pode ter no máximo 5 MB.');
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        throw new InvalidArgumentException('Não foi possível enviar a foto. Tente novamente.');
    }

    // Confere o conteúdo real do arquivo, não o nome nem o tipo informado pelo navegador.
    $info = @getimagesize($arquivo['tmp_name']);
    $extensoes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($extensoes[$info[2]])) {
        throw new InvalidArgumentException('A foto precisa ser uma imagem JPG, PNG ou WEBP.');
    }

    $pasta = __DIR__ . '/../' . FOTO_PASTA;
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
        throw new RuntimeException('Pasta de fotos indisponível.');
    }

    $nome = bin2hex(random_bytes(16)) . '.' . $extensoes[$info[2]];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . '/' . $nome)) {
        throw new InvalidArgumentException('Não foi possível salvar a foto. Tente novamente.');
    }

    return FOTO_PASTA . '/' . $nome;
}

/** Apaga do disco uma foto salva por salvar_foto_presente(). */
function apagar_foto_presente(?string $caminho): void
{
    if ($caminho !== null && preg_match('#^uploads/presentes/[A-Za-z0-9_-]+\.(jpe?g|png|webp)$#', $caminho)) {
        @unlink(__DIR__ . '/../' . $caminho);
    }
}
