<?php
/**
 * Tesouraria Pro — Exportação de Relatórios em CSV (sem dependências)
 * Recebe tipo de relatório e filtros via GET e gera CSV delimitado por ';'.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/relatorio_helpers.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

$tipo = isset($_GET['tipo']) ? (string) $_GET['tipo'] : 'mensal';
if (!in_array($tipo, ['mensal', 'anual', 'categoria'], true)) {
    $tipo = 'mensal';
}

$rel = relatorioBlocos($pdo, $tipo, $_GET);

emitirCsv($rel);
