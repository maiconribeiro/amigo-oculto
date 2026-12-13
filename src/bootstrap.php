<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// Sessão de 24 horas. Os arquivos de sessão ficam numa pasta própria (protegida por .htaccess)
// para a limpeza automática de outros sites do servidor não derrubar o login antes da hora.
const SESSAO_DURACAO = 86400;
$pastaSessoes = __DIR__ . '/../sessoes';
if (is_dir($pastaSessoes) || @mkdir($pastaSessoes, 0700, true)) {
    session_save_path($pastaSessoes);
}
ini_set('session.gc_maxlifetime', (string) SESSAO_DURACAO);

session_set_cookie_params([
    'lifetime' => SESSAO_DURACAO,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

/** Escapa texto para HTML. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function redirecionar(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Usuário logado (id, nome, tipo) ou null. */
function usuario_logado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/**
 * Bloqueia a página para quem não estiver logado.
 * Confere o usuário no banco a cada página: quem for desativado sai na hora,
 * e mudanças de nome/tipo valem sem precisar entrar de novo.
 */
function exigir_login(): array
{
    $sessao = usuario_logado();
    if ($sessao === null) {
        redirecionar('index.php');
    }

    $stmt = db()->prepare('SELECT id, nome, tipo FROM usuarios WHERE id = ? AND ativo = 1');
    $stmt->execute([$sessao['id']]);
    $usuario = $stmt->fetch();
    if (!$usuario) {
        $_SESSION = [];
        session_destroy();
        redirecionar('index.php');
    }

    $usuario['id'] = (int) $usuario['id'];
    $_SESSION['usuario'] = $usuario;
    return $usuario;
}

/** Bloqueia a página para quem não for administrador. */
function exigir_admin(): array
{
    $usuario = exigir_login();
    if ($usuario['tipo'] !== 'admin') {
        redirecionar('painel.php');
    }
    return $usuario;
}

/** Token contra envio de formulário forjado (CSRF). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}
