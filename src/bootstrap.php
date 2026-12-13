<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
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

/** Bloqueia a página para quem não estiver logado. */
function exigir_login(): array
{
    $usuario = usuario_logado();
    if ($usuario === null) {
        redirecionar('index.php');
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
