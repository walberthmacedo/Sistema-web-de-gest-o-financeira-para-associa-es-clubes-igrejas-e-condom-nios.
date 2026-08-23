<?php
/**
 * Tesouraria Pro — Configurações globais do sistema
 *
 * Este arquivo define constantes globais utilizadas em toda a aplicação.
 * Arquivos sensíveis: NÃO versionar com credenciais reais (use config.example.php).
 */

if (session_status() === PHP_SESSION_NONE) {
    // Configurações de sessão
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');

    session_name('TESOURARIA_PRO');
    session_start();
}

// ============================================================
// Identificação do sistema
// ============================================================
define('SITE_NAME', 'Tesouraria Pro');
define('SITE_DESCRIPTION', 'Gestão financeira para associações, clubes, igrejas e condomínios');
define('INSTITUICAO_NOME', getenv('INSTITUICAO_NOME') ?: 'Tesouraria Pro');
define('INSTITUICAO_LOGO', dirname(__DIR__) . '/assets/img/logo.png');

// ============================================================
// Ambiente (development | production)
// Em produção, defina como 'production' para ocultar dados sensíveis.
// ============================================================
define('APP_ENV', getenv('APP_ENV') ?: 'development');

// ============================================================
// Timezone
// ============================================================
define('APP_TIMEZONE', 'America/Sao_Paulo');
date_default_timezone_set(APP_TIMEZONE);

// ============================================================
// Caminhos base da aplicação
// ============================================================
define('APP_ROOT', dirname(__DIR__));

// Caminho base (URL) da aplicação, relativo à raiz do servidor web.
// Garante que APP_BASE_URL aponte para a RAIZ do projeto (não ao script atual),
// tornando corretas as URLs absolutas (/pages/..., /api/..., /assets/...).
$__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/')) : '';
$__projRoot = str_replace('\\', '/', dirname(__DIR__));
$__basePath = '';
if ($__docRoot !== '' && strpos($__projRoot, $__docRoot) === 0) {
    $__basePath = substr($__projRoot, strlen($__docRoot));
}
$__basePath = rtrim($__basePath, '/');
define('APP_BASE_PATH', $__basePath);
unset($__docRoot, $__projRoot, $__basePath);

define('APP_BASE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . APP_BASE_PATH);

// ============================================================
// Credenciais do banco de dados (via variáveis de ambiente quando possível)
// ============================================================
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'tesouraria_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'mysql');
define('DB_CHARSET', 'utf8mb4');

// Token para agendamentos de cron via HTTP (use uma variável de ambiente em produção)
define('CRON_TOKEN', getenv('CRON_TOKEN') ?: 'tro-cron-2024');

// Limite de saldo (R$) para alerta de conta com saldo baixo
define('NOTIFICACAO_LIMITE_SALDO', getenv('NOTIFICACAO_LIMITE_SALDO') ? (float) getenv('NOTIFICACAO_LIMITE_SALDO') : 100.0);

// ============================================================
// Desativar login temporariamente (true = login desativado)
// ============================================================
define('DISABLE_LOGIN', false);

// ============================================================
// Outras configurações
// ============================================================
define('UPLOAD_PATH', APP_ROOT . '/uploads');
define('ITEMS_PER_PAGE', 20);
