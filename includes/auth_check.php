<?php
/**
 * Tesouraria Pro — Middleware de autenticação e controle de acesso
 *
 * Inclua este arquivo no TOPO de toda página protegida:
 *   require_once __DIR__ . '/../includes/auth_check.php';
 *
 * Regras de perfil:
 *   - admin       → acessa tudo
 *   - tesoureiro  → acessa tudo, exceto gestão de usuários e configurações globais
 *   - consulta    → apenas visualização (dashboard, relatórios, listagens)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Tempo máximo de inatividade (30 minutos)
$sessionTimeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 30 * 60;

// ------------------------------------------------------------
// 1) Sessão ativa?
// ------------------------------------------------------------
if (empty($_SESSION['usuario_id'])) {
    redirecionar(APP_BASE_URL . '/index.php');
}

// ------------------------------------------------------------
// 2) Timeout por inatividade
// ------------------------------------------------------------
if (isset($_SESSION['ultima_atividade']) && (time() - (int) $_SESSION['ultima_atividade'] > $sessionTimeout)) {
    // Sessão expirou por inatividade
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    redirecionar(APP_BASE_URL . '/index.php?timeout=1');
}
$_SESSION['ultima_atividade'] = time();

// ------------------------------------------------------------
// 3) Funções de controle de acesso
// ------------------------------------------------------------

/**
 * Verifica se o perfil do usuário logado tem permissão de acesso.
 *
 * @param string[] $perfis_permitidos Lista de perfis autorizados.
 *                                     Vazia = qualquer usuário autenticado.
 * @return bool
 */
function verificarPermissao(array $perfis_permitidos = []): bool
{
    if (empty($_SESSION['usuario_id'])) {
        redirecionar(APP_BASE_URL . '/index.php');
    }

    $perfil = $_SESSION['usuario_perfil'] ?? '';

    // Admin acessa tudo
    if ($perfil === 'admin') {
        return true;
    }

    // Sem restrição explícita: qualquer autenticado
    if (empty($perfis_permitidos)) {
        return true;
    }

    if (in_array($perfil, $perfis_permitidos, true)) {
        return true;
    }

    acessoNegado();
    return false;
}

/**
 * Exibe uma página de erro 403 amigável e encerra a execução.
 */
function acessoNegado(): void
{
    http_response_code(403);
    $base = APP_BASE_URL;
    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso negado — {$GLOBALS['SITE_NAME']}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="text-center">
            <i class="bi bi-shield-lock fs-1 text-danger"></i>
            <h1 class="display-4 mt-3">403</h1>
            <p class="lead">Acesso negado.</p>
            <p class="text-secondary">Você não tem permissão para acessar esta página.</p>
            <a href="{$base}/pages/dashboard/index.php" class="btn btn-primary mt-2">
                <i class="bi bi-house me-1"></i> Voltar ao painel
            </a>
        </div>
    </div>
</body>
</html>
HTML;
    exit;
}
