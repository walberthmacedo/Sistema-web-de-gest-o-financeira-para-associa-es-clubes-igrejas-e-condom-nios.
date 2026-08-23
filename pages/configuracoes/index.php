<?php
/**
 * Tesouraria Pro — Configurações globais do sistema
 * Acesso: somente admin.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin']);

$pdo = Database::getInstance()->getConnection();

// Valores atuais (com fallbacks seguros)
$instituicaoNome  = obterConfig('instituicao_nome', INSTITUICAO_NOME);
$limiteSaldo      = obterConfig('notificacao_limite_saldo', (string) NOTIFICACAO_LIMITE_SALDO);

$erros = [];
$sucesso = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $novoNome  = sanitizarInput($_POST['instituicao_nome'] ?? '');
        $novoLimite = sanitizarInput($_POST['notificacao_limite_saldo'] ?? '');

        if (trim($novoNome) === '') {
            $erros[] = 'Informe o nome da instituição.';
        }
        $novoLimiteNum = str_replace(',', '.', (string) $novoLimite);
        if (!is_numeric($novoLimiteNum) || (float) $novoLimiteNum < 0) {
            $erros[] = 'O limite de saldo deve ser um número maior ou igual a zero.';
        }

        if (empty($erros)) {
            $ok = definirConfig('instituicao_nome', $novoNome, 'Nome da instituição exibido no cabeçalho e título')
                && definirConfig('notificacao_limite_saldo', number_format((float) $novoLimiteNum, 2, '.', ''), 'Limite de saldo (R$) para alerta de conta com saldo baixo');

            if ($ok) {
                $sucesso = true;
                registrarLog($_SESSION['usuario_id'], 'editar', 'configuracoes', null, null, [
                    'instituicao_nome' => $novoNome,
                    'notificacao_limite_saldo' => (float) $novoLimiteNum,
                ]);
                $instituicaoNome = $novoNome;
                $limiteSaldo = number_format((float) $novoLimiteNum, 2, '.', '');
            } else {
                $erros[] = 'Não foi possível salvar as configurações.';
            }
        }
    }
}

$paginaAtiva = 'configuracoes';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Configurações</h1>
        <p class="text-secondary small mb-0">Ajustes globais do sistema.</p>
    </div>
</div>

<?php if ($sucesso): ?>
    <?php echo exibirAlerta('success', 'Configurações salvas com sucesso.'); ?>
<?php endif; ?>

<?php foreach ($erros as $erro): ?>
    <?php echo exibirAlerta('danger', $erro); ?>
<?php endforeach; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm" data-reveal>
            <div class="card-header bg-white fw-semibold">Identificação e notificações</div>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="mb-3">
                        <label for="instituicao_nome" class="form-label">Nome da instituição</label>
                        <input type="text" class="form-control" id="instituicao_nome" name="instituicao_nome"
                               maxlength="120" required
                               value="<?php echo htmlspecialchars($instituicaoNome, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="form-text">Exibido no cabeçalho e no título das páginas.</div>
                    </div>

                    <div class="mb-4">
                        <label for="notificacao_limite_saldo" class="form-label">Limite de saldo para alerta (R$)</label>
                        <input type="text" class="form-control" id="notificacao_limite_saldo"
                               name="notificacao_limite_saldo" inputmode="decimal"
                               value="<?php echo htmlspecialchars($limiteSaldo, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="form-text">Contas com saldo abaixo deste valor geram notificação para gestores.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Salvar alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
