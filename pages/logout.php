<?php
/**
 * Tesouraria Pro — Logout
 * Destrói a sessão e redireciona para a tela de login.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Exige requisição POST com token CSRF válido (evita logout forjado via GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    redirecionar(APP_BASE_URL . '/pages/dashboard/index.php');
}

// Registra o logout na auditoria (se houver usuário logado e banco disponível)
if (!empty($_SESSION['usuario_id'])) {
    try {
        registrarLog($_SESSION['usuario_id'], 'logout', 'usuarios', $_SESSION['usuario_id'], null, null);
    } catch (Throwable $e) {
        // ignora falhas de log no logout
    }
}

// Limpa e destrói a sessão
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

redirecionar(APP_BASE_URL . '/index.php?logout=1');
