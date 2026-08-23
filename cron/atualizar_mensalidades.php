<?php
/**
 * Tesouraria Pro — Cron: Marcar mensalidades atrasadas
 *
 * Uso (CLI / agendador de tarefas):
 *   php cron/atualizar_mensalidades.php
 *
 * Requer acesso ao banco definido em config/config.php.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $atualizadas = atualizarMensalidadesAtrasadas($pdo);
    echo 'Mensalidades marcadas como atrasadas: ' . $atualizadas . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
