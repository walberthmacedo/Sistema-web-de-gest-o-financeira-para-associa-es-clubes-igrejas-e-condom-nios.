<?php
/**
 * Tesouraria Pro — API: Atualizar status de mensalidades (rotina de manutenção)
 *
 * Pode ser chamada:
 *   - via sessão de administrador (interface), ou
 *   - via HTTP por um agendador (cron) passando ?token=CRON_TOKEN, ou
 *   - via CLI (ignora autenticação): php api/mensalidades/atualizar_status.php
 *
 * Retorna JSON com a quantidade de registros atualizados.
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
    $atualizadas = atualizarMensalidadesAtrasadas($pdo);

    $resultado = ['ok' => true, 'atualizadas' => $atualizadas];

    if ($cli) {
        echo 'Mensalidades marcadas como atrasadas: ' . $atualizadas . PHP_EOL;
    } else {
        echo json_encode($resultado);
    }
} catch (Throwable $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Erro rotina mensalidades: ' . $e->getMessage());
    }
    if ($cli) {
        echo 'Erro: ' . $e->getMessage() . PHP_EOL;
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensagem' => APP_ENV === 'production' ? 'Erro interno.' : $e->getMessage()]);
    }
}
