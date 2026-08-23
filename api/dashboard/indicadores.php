<?php
/**
 * Tesouraria Pro — API: Indicadores do Dashboard
 * Retorna os 4 KPIs do painel em JSON, para atualização assíncrona
 * (usado com o efeito Skeleton Loading / Shimmer).
 *
 * Protegido: exige usuário autenticado (qualquer perfil).
 * Método: GET.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

// Proteção: sessão ativa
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

try {
    $pdo = Database::getInstance()->getConnection();
    $mesAtual = date('Y-m');

    $saldoTotal = (float) $pdo->query('SELECT COALESCE(SUM(saldo_atual), 0) FROM contas_bancarias')->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM receitas WHERE DATE_FORMAT(data_recebimento, "%Y-%m") = ?');
    $stmt->execute([$mesAtual]);
    $receitasMes = (float) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM despesas WHERE DATE_FORMAT(data_pagamento, "%Y-%m") = ?');
    $stmt->execute([$mesAtual]);
    $despesasMes = (float) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM mensalidades WHERE status = ?');
    $stmt->execute(['pendente']);
    $mensalPendentes = (int) $stmt->fetchColumn();

    echo json_encode([
        'ok'    => true,
        'saldo' => ['valor' => $saldoTotal, 'fmt' => formatarMoeda($saldoTotal)],
        'receitas' => ['valor' => $receitasMes, 'fmt' => formatarMoeda($receitasMes)],
        'despesas' => ['valor' => $despesasMes, 'fmt' => formatarMoeda($despesasMes)],
        'mensal' => ['valor' => $mensalPendentes, 'fmt' => (string) $mensalPendentes],
    ]);
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Erro ao carregar indicadores: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'mensagem' => 'Erro ao processar a solicitação.']);
    } else {
        echo json_encode(['ok' => false, 'mensagem' => 'Erro: ' . $e->getMessage()]);
    }
}
