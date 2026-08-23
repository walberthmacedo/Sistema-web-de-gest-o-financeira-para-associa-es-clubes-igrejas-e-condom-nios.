<?php
/**
 * Tesouraria Pro — Esqueci minha senha
 * Página pública: solicita o e-mail para recuperação.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$mensagem = '';
$tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $mensagem = 'Requisição inválida. Recarregue a página e tente novamente.';
        $tipo = 'danger';
    } else {
        $email = sanitizarInput($_POST['email'] ?? '');

        if (!validarEmail($email)) {
        $mensagem = 'Informe um e-mail válido.';
        $tipo = 'danger';
    } else {
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare('SELECT id, nome FROM usuarios WHERE email = :email AND ativo = 1');
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            // Gera token mesmo que o usuário não exista? Não — só para existentes.
            // Porém, por segurança, a mensagem exibida é sempre genérica.
            if ($usuario) {
                $token = bin2hex(random_bytes(32));
                $expiraEm = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');

                $stmtIns = $pdo->prepare(
                    'INSERT INTO tokens_recuperacao (usuario_id, token, expira_em, usado)
                     VALUES (:uid, :token, :expira, 0)'
                );
                $stmtIns->execute([
                    ':uid'    => $usuario['id'],
                    ':token'  => $token,
                    ':expira' => $expiraEm,
                ]);

                $link = APP_BASE_URL . '/pages/redefinir_senha.php?token=' . $token;
                $corpo = '<p>Olá ' . htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8') . ',</p>'
                    . '<p>Recebemos uma solicitação de redefinição de senha.</p>'
                    . '<p>Clique no link abaixo para definir uma nova senha. O link expira em 1 hora.</p>'
                    . '<p><a href="' . $link . '">' . $link . '</a></p>'
                    . '<p>Se você não solicitou, ignore este e-mail.</p>';

                enviarEmail($email, 'Redefinição de senha — ' . SITE_NAME, $corpo);
            }

            // Mensagem genérica (não revela se o e-mail existe)
            $mensagem = 'Se o e-mail estiver cadastrado, enviamos instruções de recuperação.';
            $tipo = 'success';
        } catch (PDOException $e) {
            if (APP_ENV === 'production') {
                error_log('[' . SITE_NAME . '] Erro recuperação: ' . $e->getMessage());
                $mensagem = 'Erro ao processar a solicitação. Tente novamente.';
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
    <title>Esqueci minha senha — <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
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
                    <i class="bi bi-key-fill fs-1" style="color: var(--tp-primary);"></i>
                    <h1 class="h4 mt-2 mb-0">Recuperar senha</h1>
                    <p class="text-secondary small">Informe seu e-mail para receber o link.</p>
                </div>

                <?php if ($mensagem !== ''): ?>
                    <?php echo exibirAlerta($tipo, $mensagem); ?>
                <?php endif; ?>

                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                    <div class="tp-float">
                        <div class="tp-float-control">
                            <input type="email" class="form-control" id="email" name="email"
                                   placeholder=" " required autocomplete="email"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <label for="email">E-mail</label>
                        </div>
                        <div class="tp-float-msg" id="email-error" role="alert">Informe um e-mail válido.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-send me-1"></i> Enviar link
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a href="<?php echo APP_BASE_URL; ?>/index.php" class="small">
                        <i class="bi bi-arrow-left me-1"></i> Voltar ao login
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="<?php echo APP_BASE_URL; ?>/assets/js/validation.js"></script>
</body>
</html>
