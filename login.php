<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido($_POST['csrf'] ?? null)) {
    redirecionar('index.php');
}

$login = mb_strtolower(trim((string) ($_POST['login'] ?? '')));
$senha = (string) ($_POST['senha'] ?? '');

$stmt = db()->prepare('SELECT id, nome, tipo, senha FROM usuarios WHERE login = ? AND ativo = 1 LIMIT 1');
$stmt->execute([$login]);
$usuario = $stmt->fetch();

if (!$usuario || !password_verify($senha, $usuario['senha'])) {
    redirecionar('index.php?erro=1');
}

session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id'   => (int) $usuario['id'],
    'nome' => $usuario['nome'],
    'tipo' => $usuario['tipo'],
];

redirecionar('painel.php');
