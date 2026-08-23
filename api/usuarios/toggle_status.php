<?php
/**
 * Tesouraria Pro — API: Ativar/Inativar usuário (toggle)
 * Retorna JSON. Protegido: exige perfil "admin".
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

// Proteção: sessão ativa e perfil admin
if (empty($_SESSION['usuario_id']) || ($_SESSION['usuario_perfil'] ?? '') !== 'admin') {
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

// Não permitir inativar a própria conta
if ($id === (int) $_SESSION['usuario_id']) {
    echo json_encode(['ok' => false, 'mensagem' => 'Você não pode inativar seu próprio usuário.']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->prepare('SELECT id, ativo FROM usuarios WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        echo json_encode(['ok' => false, 'mensagem' => 'Usuário não encontrado.']);
        exit;
    }

    $novoStatus = $usuario['ativo'] ? 0 : 1;
    $stmtUpd = $pdo->prepare('UPDATE usuarios SET ativo = :ativo WHERE id = :id');
    $stmtUpd->execute([':ativo' => $novoStatus, ':id' => $id]);

    registrarLog($_SESSION['usuario_id'], 'alterar_status', 'usuarios', $id, [
        'ativo' => (int) $usuario['ativo'],
    ], [
        'ativo' => $novoStatus,
    ]);

    echo json_encode([
        'ok' => true,
        'ativo' => (bool) $novoStatus,
        'mensagem' => $novoStatus ? 'Usuário ativado.' : 'Usuário inativado.',
    ]);
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Erro ao alternar status: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'mensagem' => 'Erro ao processar a solicitação.']);
    } else {
        echo json_encode(['ok' => false, 'mensagem' => 'Erro: ' . $e->getMessage()]);
    }
}
