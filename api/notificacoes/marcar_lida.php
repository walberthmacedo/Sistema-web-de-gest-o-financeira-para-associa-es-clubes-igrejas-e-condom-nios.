<?php
/**
 * Tesouraria Pro — API: Marcar notificação como lida (AJAX)
 * Retorna JSON. O usuário só pode marcar suas próprias notificações.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensagem' => 'Acesso negado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

if (!validarCsrfRequest()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensagem' => 'Requisição inválida (token CSRF).']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = isset($input['id']) ? (int) $input['id'] : 0;

if ($id <= 0) {
    echo json_encode(['ok' => false, 'mensagem' => 'ID inválido.']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare('UPDATE notificacoes SET lida = 1 WHERE id = :id AND usuario_id = :uid');
    $stmt->execute([':id' => $id, ':uid' => $_SESSION['usuario_id']]);

    echo json_encode(['ok' => $stmt->rowCount() > 0]);
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Erro marcar lida: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'mensagem' => 'Erro interno.']);
    } else {
        echo json_encode(['ok' => false, 'mensagem' => 'Erro: ' . $e->getMessage()]);
    }
}
