<?php
/**
 * Tesouraria Pro — Cron: Gerar notificações automáticas
 *
 * Uso (CLI / agendador de tarefas):
 *   php cron/gerar_notificacoes.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $criadas = gerarNotificacoesAutomaticas($pdo, NOTIFICACAO_LIMITE_SALDO);
    echo 'Notificações automáticas criadas: ' . $criadas . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
