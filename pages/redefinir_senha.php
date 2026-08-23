<?php
/**
 * Tesouraria Pro — Redefinir senha
 * Página pública acessada via token: pages/redefinir_senha.php?token=XXX
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$token = $_GET['token'] ?? '';
$mensagem = '';
$tipo = '';
$tokenValido = false;
$usuarioId = null;

// Valida o token informado
if ($token !== '') {
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare(
            'SELECT t.usuario_id, t.usado, t.expira_em, u.ativo
             FROM tokens_recuperacao t
             JOIN usuarios u ON u.id = t.usuario_id
             WHERE t.token = :token'
        );
        $stmt->execute([':token' => $token]);
        $reg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reg) {
            $mensagem = 'Token inválido.';
            $tipo = 'danger';
        } elseif ((int) $reg['usado'] === 1) {
            $mensagem = 'Este link já foi utilizado. Solicite uma nova recuperação.';
            $tipo = 'danger';
        } elseif (strtotime($reg['expira_em']) < time()) {
            $mensagem = 'Este link expirou. Solicite uma nova recuperação.';
            $tipo = 'warning';
        } elseif ((int) $reg['ativo'] === 0) {
            $mensagem = 'Conta inativa. Entre em contato com o administrador.';
            $tipo = 'warning';
        } else {
            $tokenValido = true;
            $usuarioId = (int) $reg['usuario_id'];
        }
    } catch (PDOException $e) {
        if (APP_ENV === 'production') {
            error_log('[' . SITE_NAME . '] Erro validação token: ' . $e->getMessage());
            $mensagem = 'Erro ao validar o token.';
        } else {
            $mensagem = 'Erro: ' . $e->getMessage();
        }
        $tipo = 'danger';
    }
} else {
    $mensagem = 'Token não informado.';
    $tipo = 'danger';
}

// Processa a redefinição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValido) {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $mensagem = 'Requisição inválida. Recarregue a página e tente novamente.';
        $tipo = 'danger';
    } else {
        $senha = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar_senha'] ?? '';

    if (!validarSenhaForte($senha)) {
        $mensagem = 'A senha deve ter mínimo 8 caracteres, 1 letra maiúscula e 1 número.';
        $tipo = 'danger';
    } elseif ($senha !== $confirmar) {
        $mensagem = 'A confirmação de senha não confere.';
        $tipo = 'danger';
    } else {
        try {
            $hash = gerarSenhaHash($senha);
            $pdo->prepare('UPDATE usuarios SET senha_hash = :senha WHERE id = :id')
                ->execute([':senha' => $hash, ':id' => $usuarioId]);

            // Invalida o token após o uso
            $pdo->prepare('UPDATE tokens_recuperacao SET usado = 1 WHERE token = :token')
                ->execute([':token' => $token]);

            if (!empty($_SESSION['usuario_id'])) {
                registrarLog($usuarioId, 'redefinir_senha', 'usuarios', $usuarioId, null, null);
            }

            redirecionar(APP_BASE_URL . '/index.php?redefinido=1');
        } catch (PDOException $e) {
            if (APP_ENV === 'production') {
                error_log('[' . SITE_NAME . '] Erro redefinição: ' . $e->getMessage());
                $mensagem = 'Erro ao redefinir a senha. Tente novamente.';
            } else {
                $mensagem = 'Erro: ' . $e->getMessage();
            }
            $tipo = 'danger';
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha — <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo APP_BASE_URL; ?>/assets/css/style.css">
    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--tp-primary-dark), var(--tp-primary));
            padding: 1.5rem;
        }
        .login-card { width: 100%; max-width: 420px; }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="card login-card shadow-lg border-0">
            <div class="card-body p-4 p-sm-5">
                <div class="text-center mb-4">
                    <i class="bi bi-shield-lock fs-1" style="color: var(--tp-primary);"></i>
                    <h1 class="h4 mt-2 mb-0">Definir nova senha</h1>
                </div>

                <?php if ($mensagem !== ''): ?>
                    <?php echo exibirAlerta($tipo, $mensagem); ?>
                <?php endif; ?>

                <?php if ($tokenValido): ?>
                    <form method="post" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                        <div class="mb-3">
                            <label for="senha" class="form-label">Nova senha</label>
                            <input type="password" class="form-control" id="senha" name="senha" required
                                   minlength="8" autocomplete="new-password">
                            <div class="form-text">Mínimo 8 caracteres, 1 maiúscula e 1 número.</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirmar_senha" class="form-label">Confirmar senha</label>
                            <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required
                                   minlength="8" autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-check-lg me-1"></i> Redefinir senha
                        </button>
                    </form>
                <?php else: ?>
                    <div class="text-center">
                        <a href="<?php echo APP_BASE_URL; ?>/pages/esqueci_senha.php" class="btn btn-primary">
                            <i class="bi bi-arrow-repeat me-1"></i> Solicitar nova recuperação
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
