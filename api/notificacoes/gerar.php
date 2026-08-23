<?php
/**
 * Tesouraria Pro — API: Gerar notificações automáticas (rotina de manutenção)
 *
 * Acesso: sessão de administrador, ?token=CRON_TOKEN, ou CLI.
 * Retorna JSON com a quantidade criada.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

$cli = PHP_SAPI === 'cli';
$autorizado = $cli
    || (!empty($_SESSION['usuario_id']) && ($_SESSION['usuario_perfil'] ?? '') === 'admin')
    || (($cli === false) && ($_GET['token'] ?? '') === CRON_TOKEN);

if (!$autorizado) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensagem' => 'Acesso negado.']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $criadas = gerarNotificacoesAutomaticas($pdo, NOTIFICACAO_LIMITE_SALDO);

    if ($cli) {
        echo 'Notificações automáticas criadas: ' . $criadas . PHP_EOL;
    } else {
        echo json_encode(['ok' => true, 'criadas' => $criadas]);
    }
} catch (Throwable $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Erro rotina notificações: ' . $e->getMessage());
    }
    if ($cli) {
        echo 'Erro: ' . $e->getMessage() . PHP_EOL;
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensagem' => APP_ENV === 'production' ? 'Erro interno.' : $e->getMessage()]);
    }
}
