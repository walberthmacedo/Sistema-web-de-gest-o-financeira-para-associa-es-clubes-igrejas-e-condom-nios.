<?php
/**
 * Tesouraria Pro — API: Busca de membros (autocomplete)
 * Retorna JSON com id, nome e CPF dos membros que coincidam com o termo.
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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

$termo = sanitizarInput($_GET['termo'] ?? '');

if (mb_strlen($termo) < 2) {
    echo json_encode(['ok' => true, 'resultados' => []]);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $like = '%' . preg_replace('/[^a-zA-Z0-9À-ÿ ]/', '', $termo) . '%';
    $stmt = $pdo->prepare(
        'SELECT id, nome, cpf FROM membros
         WHERE situacao = "ativo" AND (nome LIKE :t OR REPLACE(REPLACE(REPLACE(cpf, ".", ""), "-", ""), " ", "") LIKE :t)
         ORDER BY nome ASC LIMIT 10'
    );
    $stmt->execute([':t' => $like]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['ok' => true, 'resultados' => $resultados]);
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Erro busca membros: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'mensagem' => 'Erro na busca.']);
    } else {
        echo json_encode(['ok' => false, 'mensagem' => 'Erro: ' . $e->getMessage()]);
    }
}
