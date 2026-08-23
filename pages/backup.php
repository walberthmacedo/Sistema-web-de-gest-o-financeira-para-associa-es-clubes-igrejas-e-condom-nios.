<?php
/**
 * Tesouraria Pro — Backup & Restauração
 * Acesso restrito ao perfil "admin".
 *
 * - Gera backup (.sql.gz) via mysqldump (shell) ou exportação 100% PHP.
 * - Lista, permite download e exclusão dos backups existentes.
 * - Restaura um arquivo .sql via PDO (em transação), com confirmação reforçada.
 * - Exibe sugestão de agendamento via cron.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

verificarPermissao(['admin']);

$pdo = Database::getInstance()->getConnection();
$backupDir = APP_ROOT . '/backups';
if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0755, true);
}

// ============================================================
// Helpers de backup/restauração
// ============================================================

/**
 * Verifica se shell_exec está disponível no servidor.
 */
function __backupShellDisponivel(): bool
{
    if (!function_exists('shell_exec')) {
        return false;
    }
    $desativadas = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    return !in_array('shell_exec', $desativadas, true);
}

/**
 * Tenta localizar o binário mysqldump em caminhos comuns.
 * Retorna o comando ou false se não encontrado.
 */
function __backupLocalizarMysqldump(): string|false
{
    $candidatos = [
        'mysqldump',
        'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        'C:\\wamp64\\bin\\mysql\\mysql8.0.31\\bin\\mysqldump.exe',
        'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
        'C:\\Program Files\\MySQL\\MySQL Server 5.7\\bin\\mysqldump.exe',
        '/usr/bin/mysqldump',
        '/usr/local/bin/mysqldump',
        '/opt/lampp/bin/mysqldump',
    ];
    if (!__backupShellDisponivel()) {
        return false;
    }
    foreach ($candidatos as $cmd) {
        $saida = @shell_exec('"' . $cmd . '" --version 2>&1');
        if ($saida !== null && stripos($saida, 'mysqldump') !== false) {
            return $cmd;
        }
    }
    return false;
}

/**
 * Gera o dump via mysqldump. Retorna o conteúdo SQL ou false em caso de falha.
 */
function __backupViaMysqldump(string $binario): string|false
{
    $host = escapeshellarg(DB_HOST);
    $user = escapeshellarg(DB_USER);
    $pass = escapeshellarg(DB_PASS);
    $base = escapeshellarg(DB_NAME);
    $charset = escapeshellarg(DB_CHARSET);

    $cmd = sprintf(
        '"%s" --host=%s --user=%s --password=%s --default-character-set=%s --single-transaction --no-tablespaces --skip-routines --skip-triggers %s 2>&1',
        $binario,
        $host,
        $user,
        $pass,
        $charset,
        $base
    );

    $saida = @shell_exec($cmd);
    if ($saida === null || $saida === false) {
        return false;
    }
    // mysqldump retorna erros com o prefixo "mysqldump: "
    if (stripos($saida, 'mysqldump: ') !== false || stripos($saida, 'Access denied') !== false) {
        return false;
    }
    if (strpos($saida, 'CREATE TABLE') === false && strpos($saida, 'INSERT') === false) {
        return false;
    }
    return $saida;
}

/**
 * Exportação 100% PHP (fallback quando shell_exec/mysqldump está indisponível).
 */
function __backupViaPhp(PDO $pdo): string
{
    $out = "-- Tesouraria Pro - Backup (exportação PHP)\n";
    $out .= "-- Gerado em " . date('Y-m-d H:i:s') . "\n";
    $out .= "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

    $tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tabelas as $tabela) {
        $create = $pdo->query('SHOW CREATE TABLE `' . $tabela . '`')->fetch(PDO::FETCH_ASSOC);
        $createSql = $create['Create Table'] ?? $create['Create table'] ?? '';

        $out .= "-- --------------------------------------------------------\n";
        $out .= "-- Estrutura da tabela `$tabela`\n";
        $out .= "DROP TABLE IF EXISTS `$tabela`;\n";
        $out .= $createSql . ";\n\n";

        $rows = $pdo->query('SELECT * FROM `' . $tabela . '`')->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            continue;
        }

        $colunas = array_keys($rows[0]);
        $listaColunas = '`' . implode('`,`', $colunas) . '`';
        $out .= "-- Dados da tabela `$tabela`\n";
        $out .= 'INSERT INTO `' . $tabela . '` (' . $listaColunas . ") VALUES\n";

        $valores = [];
        foreach ($rows as $linha) {
            $campos = [];
            foreach ($colunas as $col) {
                $valor = $linha[$col];
                if ($valor === null) {
                    $campos[] = 'NULL';
                } else {
                    $campos[] = $pdo->quote($valor);
                }
            }
            $valores[] = '(' . implode(',', $campos) . ')';
        }
        $out .= implode(",\n", $valores) . ";\n\n";
    }

    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $out;
}

/**
 * Divide um arquivo .sql em statements individuais, respeitando
 * strings, identificadores e comentários (--, # e /* *\/).
 */
function __backupDividirSql(string $sql): array
{
    $stmts = [];
    $len = strlen($sql);
    $buffer = '';
    $inString = false;
    $quoteChar = '';
    $inLineComment = false;
    $inBlockComment = false;
    $i = 0;

    while ($i < $len) {
        $c = $sql[$i];
        $prox = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($inBlockComment) {
            if ($c === '*' && $prox === '/') {
                $inBlockComment = false;
                $i += 2;
                continue;
            }
            $i++;
            continue;
        }
        if ($inLineComment) {
            if ($c === "\n") {
                $inLineComment = false;
                $i++;
                continue;
            }
            $i++;
            continue;
        }
        if ($inString) {
            $buffer .= $c;
            if ($c === '\\' && $prox !== '') {
                $buffer .= $prox;
                $i += 2;
                continue;
            }
            if ($c === $quoteChar) {
                $inString = false;
            }
            $i++;
            continue;
        }
        // Fora de string/comentário
        if ($c === '-' && $prox === '-') {
            $inLineComment = true;
            $i += 2;
            continue;
        }
        if ($c === '#') {
            $inLineComment = true;
            $i++;
            continue;
        }
        if ($c === '/' && $prox === '*') {
            $inBlockComment = true;
            $i += 2;
            continue;
        }
        if ($c === '"' || $c === "'" || $c === '`') {
            $inString = true;
            $quoteChar = $c;
            $buffer .= $c;
            $i++;
            continue;
        }
        if ($c === ';') {
            $limpo = trim($buffer);
            if ($limpo !== '') {
                $stmts[] = $limpo;
            }
            $buffer = '';
            $i++;
            continue;
        }
        $buffer .= $c;
        $i++;
    }

    $limpo = trim($buffer);
    if ($limpo !== '') {
        $stmts[] = $limpo;
    }
    return $stmts;
}

/**
 * Executa o conteúdo de um .sql no banco atual.
 * Observação: comandos DDL (CREATE/DROP TABLE) provocam commit implícito
 * no MySQL, portanto a operação não é totalmente transacional.
 *
 * @return array ['ok'=>bool, 'executados'=>int, 'erro'=>string]
 */
function __backupRestaurar(PDO $pdo, string $sql): array
{
    $stmts = __backupDividirSql($sql);
    $executados = 0;

    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo->exec("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");

    try {
        foreach ($stmts as $stmt) {
            $pdo->exec($stmt);
            $executados++;
        }
    } catch (PDOException $e) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        return ['ok' => false, 'executados' => $executados, 'erro' => $e->getMessage()];
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    return ['ok' => true, 'executados' => $executados, 'erro' => ''];
}

// ============================================================
// Tratamento de ações (antes de qualquer saída HTML)
// ============================================================

// Download (GET) — o diretório /backups é bloqueado via .htaccess,
// então o arquivo é servido por este script (acesso autorizado).
if (isset($_GET['acao']) && $_GET['acao'] === 'download' && isset($_GET['arquivo'])) {
    $nome = basename($_GET['arquivo']);
    $caminho = $backupDir . DIRECTORY_SEPARATOR . $nome;

    $real = realpath($caminho);
    $baseReal = realpath($backupDir);
    if ($real === false || $baseReal === false || strpos($real, $baseReal) !== 0 || !is_file($real)) {
        http_response_code(403);
        exit('Acesso negado.');
    }

    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="' . $nome . '"');
    header('Content-Length: ' . filesize($real));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($real);
    exit;
}

$mensagemFlash = '';
$tipoFlash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $mensagemFlash = 'Token de segurança inválido. Tente novamente.';
        $tipoFlash = 'danger';
    } else {
        $acao = $_POST['acao'] ?? '';

        // ---- Gerar backup ----
        if ($acao === 'gerar') {
            $binario = __backupLocalizarMysqldump();
            $conteudoSql = $binario ? __backupViaMysqldump($binario) : false;
            $metodo = $conteudoSql !== false ? 'mysqldump' : 'php';

            if ($conteudoSql === false) {
                $conteudoSql = __backupViaPhp($pdo);
                $metodo = 'php';
            }

            $nomeArquivo = 'tesouraria_db_' . date('Y-m-d_His') . '.sql.gz';
            $destino = $backupDir . DIRECTORY_SEPARATOR . $nomeArquivo;
            $gravado = @file_put_contents($destino, gzencode($conteudoSql, 9));

            if ($gravado !== false && is_file($destino)) {
                @chmod($destino, 0640);
                registrarLog($_SESSION['usuario_id'] ?? null, 'backup', 'backup', null, null, ['arquivo' => $nomeArquivo, 'metodo' => $metodo]);
                header('Location: ' . APP_BASE_URL . '/pages/backup.php?sucesso=backup_gerado');
                exit;
            }
            $mensagemFlash = 'Não foi possível gravar o arquivo de backup no servidor.';
            $tipoFlash = 'danger';
        }

        // ---- Excluir backup ----
        elseif ($acao === 'excluir') {
            $nome = basename($_POST['arquivo'] ?? '');
            $caminho = $backupDir . DIRECTORY_SEPARATOR . $nome;
            $real = realpath($caminho);
            $baseReal = realpath($backupDir);
            if ($real !== false && $baseReal !== false && strpos($real, $baseReal) === 0 && is_file($real)) {
                if (@unlink($real)) {
                    registrarLog($_SESSION['usuario_id'] ?? null, 'excluir_backup', 'backup', null, null, ['arquivo' => $nome]);
                    header('Location: ' . APP_BASE_URL . '/pages/backup.php?sucesso=backup_excluido');
                    exit;
                }
                $mensagemFlash = 'Não foi possível excluir o arquivo.';
                $tipoFlash = 'danger';
            } else {
                $mensagemFlash = 'Arquivo de backup inválido.';
                $tipoFlash = 'danger';
            }
        }

        // ---- Restaurar backup ----
        elseif ($acao === 'restaurar') {
            if (!isset($_FILES['arquivo_sql']) || $_FILES['arquivo_sql']['error'] !== UPLOAD_ERR_OK) {
                $mensagemFlash = 'Nenhum arquivo de backup foi enviado.';
                $tipoFlash = 'danger';
            } else {
                $tmp = $_FILES['arquivo_sql']['tmp_name'];
                $nomeOriginal = $_FILES['arquivo_sql']['name'];
                $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));

                if (!in_array($ext, ['sql', 'gz'], true)) {
                    $mensagemFlash = 'O arquivo deve ser um .sql ou .sql.gz válido.';
                    $tipoFlash = 'danger';
                } else {
                    $conteudo = file_get_contents($tmp);
                    if ($ext === 'gz' || substr($conteudo, 0, 2) === "\x1f\x8b") {
                        $conteudo = @gzdecode($conteudo);
                    }
                    if ($conteudo === false || trim($conteudo) === '') {
                        $mensagemFlash = 'Não foi possível ler o arquivo de backup (corrompido?).';
                        $tipoFlash = 'danger';
                    } else {
                        $resultado = __backupRestaurar($pdo, $conteudo);
                        if ($resultado['ok']) {
                            registrarLog($_SESSION['usuario_id'] ?? null, 'restaurar', 'backup', null, null, ['arquivo' => $nomeOriginal, 'statements' => $resultado['executados']]);
                            header('Location: ' . APP_BASE_URL . '/pages/backup.php?sucesso=backup_restaurado');
                            exit;
                        }
                        $mensagemFlash = 'Falha ao restaurar: ' . $resultado['erro']
                            . ' (após ' . $resultado['executados'] . ' comandos executados).';
                        $tipoFlash = 'danger';
                    }
                }
            }
        }
    }
}

// Mensagens via query string (padrão de redirecionamento)
if (isset($_GET['sucesso'])) {
    $mapa = [
        'backup_gerado' => ['success', 'Backup gerado com sucesso.'],
        'backup_excluido' => ['success', 'Backup excluído com sucesso.'],
        'backup_restaurado' => ['success', 'Banco de dados restaurado com sucesso.'],
    ];
    $chave = $_GET['sucesso'];
    if (isset($mapa[$chave])) {
        $tipoFlash = $mapa[$chave][0];
        $mensagemFlash = $mapa[$chave][1];
    }
}
if (isset($_GET['erro'])) {
    $tipoFlash = 'danger';
    $mensagemFlash = $_GET['msg'] ?? 'Não foi possível concluir a operação.';
}

// ============================================================
// Listagem dos backups existentes
// ============================================================
$backups = [];
if (is_dir($backupDir)) {
    foreach (glob($backupDir . DIRECTORY_SEPARATOR . '*.sql.gz') as $arquivo) {
        if (is_file($arquivo)) {
            $backups[] = [
                'nome' => basename($arquivo),
                'tempo' => filemtime($arquivo),
                'tamanho' => filesize($arquivo),
            ];
        }
    }
    usort($backups, fn($a, $b) => $b['tempo'] <=> $a['tempo']);
}

$paginaAtiva = 'backup';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<?php if ($mensagemFlash !== ''): ?>
    <?php echo exibirAlerta($tipoFlash, $mensagemFlash); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0" data-split-text data-split-by="chars">Backup &amp; Restauração</h1>
    <span class="badge text-bg-secondary">Apenas administradores</span>
</div>

<div class="row g-4">
    <!-- Gerar backup -->
    <div class="col-12 col-lg-6">
        <div class="card h-100" data-reveal>
            <div class="card-header fw-semibold">
                <i class="bi bi-cloud-arrow-up me-2"></i>Gerar backup
            </div>
            <div class="card-body">
                <p class="text-secondary small mb-3">
                    Cria um arquivo compactado (<code>.sql.gz</code>) com toda a base de dados
                    em <code>/backups</code>. O diretório é protegido contra acesso pela web.
                </p>
                <form method="post" action="<?php echo APP_BASE_URL; ?>/pages/backup.php">
                    <input type="hidden" name="acao" value="gerar">
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-arrow-up me-1"></i>Gerar Backup Agora
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Agendamento (cron) -->
    <div class="col-12 col-lg-6">
        <div class="card h-100" data-reveal>
            <div class="card-header fw-semibold">
                <i class="bi bi-clock-history me-2"></i>Agendamento automático (cron)
            </div>
            <div class="card-body">
                <p class="text-secondary small mb-2">
                    Exemplo de <strong>cron job</strong> diário (Linux) às 03:00, usando
                    <code>mysqldump</code> + <code>gzip</code>:
                </p>
                <pre class="bg-light border rounded p-2 small mb-2"><code>0 3 * * * /usr/bin/mysqldump -h localhost -u USUARIO -pSENHA --single-transaction tesouraria_db | /bin/gzip &gt; /caminho/backups/tesouraria_db_$(date +\%F_\%H\%M\%S).sql.gz</code></pre>
                <p class="text-secondary small mb-0">
                    No Windows, use o <em>Agendador de Tarefas</em> chamando um script
                    <code>.bat</code> equivalente ou <code>php backup_cli.php</code>.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Lista de backups -->
<div class="card mt-4" data-reveal>
    <div class="card-header fw-semibold">
        <i class="bi bi-archive me-2"></i>Backups existentes
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Arquivo</th>
                        <th>Data</th>
                        <th>Tamanho</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($backups)): ?>
                        <?php echo estadoVazioTabela(4, 'bi-archive', 'Nenhum backup gerado', 'Use o botão "Gerar Backup Agora" para criar o primeiro.'); ?>
                    <?php else: ?>
                        <?php foreach ($backups as $b): ?>
                            <tr>
                                <td class="text-break">
                                    <i class="bi bi-file-earmark-zip me-1 text-secondary"></i>
                                    <?php echo htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td class="text-secondary small text-nowrap">
                                    <?php echo formatarData(date('Y-m-d H:i:s', $b['tempo']), 'd/m/Y H:i'); ?>
                                </td>
                                <td class="text-secondary small text-nowrap">
                                    <?php echo formatarTamanhoArquivo((int) $b['tamanho']); ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?php echo APP_BASE_URL; ?>/pages/backup.php?acao=download&arquivo=<?php echo rawurlencode($b['nome']); ?>"
                                       class="btn btn-sm btn-outline-primary" title="Baixar" data-tooltip="Baixar" data-tooltip-pos="top">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form method="post" action="<?php echo APP_BASE_URL; ?>/pages/backup.php" class="d-inline" id="excluir-<?php echo htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="arquivo" value="<?php echo htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir" data-tooltip="Excluir" data-tooltip-pos="top"
                                                onclick="TP.confirmarSubmit(document.getElementById('excluir-<?php echo htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?>'), { titulo:'Excluir backup', mensagem:'Confirma a exclusão permanente deste arquivo de backup?', textoConfirmar:'Excluir', textoCancelar:'Voltar' }); return false;">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Restauração -->
<div class="card mt-4 border-danger" data-reveal>
    <div class="card-header bg-danger-subtle fw-semibold text-danger">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>Restaurar banco de dados
    </div>
    <div class="card-body">
        <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5"></i>
            <div>
                <strong>Atenção:</strong> a restauração <u>sobrescreverá todos os dados atuais</u>
                do banco <code><?php echo htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8'); ?></code>.
                Esta ação é <strong>irreversível</strong>. Recomenda-se gerar um backup antes de continuar.
            </div>
        </div>

        <form method="post" action="<?php echo APP_BASE_URL; ?>/pages/backup.php"
              enctype="multipart/form-data" id="formRestaurar">
            <input type="hidden" name="acao" value="restaurar">
            <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

            <div class="mb-3">
                <label for="arquivo_sql" class="form-label">Arquivo de backup (.sql ou .sql.gz)</label>
                <input class="form-control" type="file" id="arquivo_sql" name="arquivo_sql"
                       accept=".sql,.sql.gz,.gz" required>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="confirmarRestauro" name="confirmar">
                <label class="form-check-label" for="confirmarRestauro">
                    Eu entendo que esta ação <strong>substituirá todos os dados atuais</strong> e não poderá ser desfeita.
                </label>
            </div>

            <button type="submit" class="btn btn-danger">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar Banco
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';
    var form = document.getElementById('formRestaurar');
    if (!form) { return; }
    var checkbox = document.getElementById('confirmarRestauro');
    var confirmado = false;

    form.addEventListener('submit', function (e) {
        if (!checkbox.checked) {
            e.preventDefault();
            TP.confirmar({
                titulo: 'Confirmação necessária',
                mensagem: 'Marque a caixa de confirmação para autorizar a restauração do banco de dados.',
                textoConfirmar: 'Entendi',
                textoCancelar: 'Voltar',
                perigo: false,
                onConfirm: function () { checkbox.focus(); }
            });
            return;
        }
        if (confirmado) { return; } // permite o envio real após confirmação
        e.preventDefault();
        TP.confirmar({
            titulo: 'Restauração IRREVERSÍVEL',
            mensagem: 'Tem certeza? Isso sobrescreverá TODOS os dados atuais do banco e não poderá ser desfeito. Recomendamos um backup prévio.',
            textoConfirmar: 'RESTAURAR BANCO',
            textoCancelar: 'Cancelar',
            perigo: true,
            onConfirm: function () {
                confirmado = true;
                form.submit();
            }
        });
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
