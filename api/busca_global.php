<?php
/**
 * Tesouraria Pro — Busca global
 * Recebe um termo via GET e retorna JSON agrupado por tipo:
 * membros (nome, CPF), receitas (descrição) e despesas (descrição, fornecedor).
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

header('Content-Type: application/json; charset=utf-8');

$termo = isset($_GET['termo']) ? trim((string) $_GET['termo']) : '';
$resposta = [
    'ok'        => true,
    'termo'     => $termo,
    'total'     => 0,
    'resultados' => [
        'membros'  => [],
        'receitas' => [],
        'despesas' => [],
    ],
];

if (mb_strlen($termo, 'UTF-8') < 2) {
    echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
    exit;
}

$like = '%' . $termo . '%';

// Membros (nome, CPF)
$stmt = $pdo->prepare(
    'SELECT id, nome, cpf FROM membros
     WHERE nome LIKE :n OR cpf LIKE :c
     ORDER BY nome ASC LIMIT 8'
);
$stmt->execute([':n' => $like, ':c' => $like]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
    $resposta['resultados']['membros'][] = [
        'id'     => (int) $m['id'],
        'titulo' => $m['nome'],
        'sub'    => 'CPF ' . ($m['cpf'] ?? ''),
        'link'   => APP_BASE_URL . '/pages/membros/visualizar.php?id=' . $m['id'],
        'tipo'   => 'membro',
    ];
}

// Receitas (descrição)
$stmt = $pdo->prepare(
    'SELECT id, descricao, valor, data_recebimento FROM receitas
     WHERE descricao LIKE :t
     ORDER BY data_recebimento DESC LIMIT 8'
);
$stmt->execute([':t' => $like]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $resposta['resultados']['receitas'][] = [
        'id'        => (int) $r['id'],
        'titulo'    => $r['descricao'],
        'sub'       => formatarMoeda($r['valor']) . ' · ' . formatarData($r['data_recebimento']),
        'valor'     => (float) $r['valor'],
        'valor_fmt' => formatarMoeda($r['valor']),
        'link'      => APP_BASE_URL . '/pages/receitas/editar.php?id=' . $r['id'],
        'tipo'      => 'receita',
    ];
}

// Despesas (descrição, fornecedor)
$stmt = $pdo->prepare(
    'SELECT id, descricao, fornecedor, valor, data_pagamento FROM despesas
     WHERE descricao LIKE :d OR fornecedor LIKE :f
     ORDER BY data_pagamento DESC LIMIT 8'
);
$stmt->execute([':d' => $like, ':f' => $like]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
    $sub = ($d['fornecedor'] ? $d['fornecedor'] . ' · ' : '') . formatarMoeda($d['valor']) . ' · ' . formatarData($d['data_pagamento']);
    $resposta['resultados']['despesas'][] = [
        'id'        => (int) $d['id'],
        'titulo'    => $d['descricao'],
        'sub'       => $sub,
        'valor'     => (float) $d['valor'],
        'valor_fmt' => formatarMoeda($d['valor']),
        'link'      => APP_BASE_URL . '/pages/despesas/editar.php?id=' . $d['id'],
        'tipo'      => 'despesa',
    ];
}

$resposta['total'] =
    count($resposta['resultados']['membros']) +
    count($resposta['resultados']['receitas']) +
    count($resposta['resultados']['despesas']);

echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
exit;
