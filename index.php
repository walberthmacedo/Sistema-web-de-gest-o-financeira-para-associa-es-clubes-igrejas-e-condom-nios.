<?php
/**
 * Tesouraria Pro — Página pública de login
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Se já estiver logado, vai direto ao painel
if (!empty($_SESSION['usuario_id'])) {
    redirecionar(APP_BASE_URL . '/pages/dashboard/index.php');
}

// ------------------------------------------------------------
// Proteção contra força bruta (limite de tentativas por sessão)
// ------------------------------------------------------------
$maxTentativas = 5;
$janelaBloqueio = 15 * 60; // 15 minutos

/**
 * Remove tentativas antigas e indica se o limite foi excedido.
 */
function tentativasExcedidas(int $janela): bool
{
    if (empty($_SESSION['login_tentativas']) || !is_array($_SESSION['login_tentativas'])) {
        $_SESSION['login_tentativas'] = [];
        return false;
    }
    $agora = time();
    $_SESSION['login_tentativas'] = array_filter(
        $_SESSION['login_tentativas'],
        static fn(int $t): bool => ($agora - $t) < $janela
    );
    return count($_SESSION['login_tentativas']) >= 5;
}

/**
 * Registra uma nova tentativa de login.
 */
function registrarTentativa(): void
{
    $_SESSION['login_tentativas'][] = time();
}

$mensagem = '';
$tipoMensagem = '';
$bloqueado = tentativasExcedidas($janelaBloqueio);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bloqueado) {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $mensagem = 'Requisição inválida. Recarregue a página e tente novamente.';
        $tipoMensagem = 'danger';
    } else {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        // Validação server-side
        if (!validarEmail($email)) {
        $mensagem = 'Informe um e-mail válido.';
        $tipoMensagem = 'danger';
    } elseif ($senha === '') {
        $mensagem = 'Informe a senha.';
        $tipoMensagem = 'danger';
    } else {
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash, perfil, ativo FROM usuarios WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$usuario) {
                registrarTentativa();
                $mensagem = 'Credenciais inválidas.';
                $tipoMensagem = 'danger';
            } elseif ((int) $usuario['ativo'] === 0) {
                registrarTentativa();
                $mensagem = 'Conta inativa. Entre em contato com o administrador.';
                $tipoMensagem = 'warning';
            } elseif (!verificarSenha($senha, $usuario['senha_hash'])) {
                registrarTentativa();
                $mensagem = 'Credenciais inválidas.';
                $tipoMensagem = 'danger';
            } else {
                // Autenticado com sucesso -> cria a sessão
                session_regenerate_id(true);
                $_SESSION['usuario_id']     = (int) $usuario['id'];
                $_SESSION['usuario_nome']   = $usuario['nome'];
                $_SESSION['usuario_email']  = $usuario['email'];
                $_SESSION['usuario_perfil'] = $usuario['perfil'];
                $_SESSION['login_tentativas'] = [];

                registrarLog($usuario['id'], 'login', 'usuarios', $usuario['id'], null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? null]);

                redirecionar(APP_BASE_URL . '/pages/dashboard/index.php');
            }
        } catch (PDOException $e) {
            if (APP_ENV === 'production') {
                error_log('[' . SITE_NAME . '] Erro de login: ' . $e->getMessage());
                $mensagem = 'Erro ao processar o login. Tente novamente.';
            } else {
                $mensagem = 'Erro ao processar o login: ' . $e->getMessage();
            }
            $tipoMensagem = 'danger';
        }
        }
    }
    }

if ($bloqueado) {
    $mensagem = 'Muitas tentativas. Tente novamente em alguns minutos.';
    $tipoMensagem = 'warning';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo APP_BASE_URL; ?>/assets/css/style.css">
    <style>
        .login-wrapper {
            min-height: 120vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--tp-primary-dark), var(--tp-primary));
            padding: 1.5rem;
            overflow: hidden;
        }
        .login-card { width: 100%; max-width: 400px; z-index: 1; }
        /* Fundo decorativo com parallax multicamadas */
        .login-bg { position: absolute; inset: 0; z-index: 0; }
        .login-bg .blob {
            border-radius: 50%;
            filter: blur(8px);
            opacity: 0.35;
        }
        .login-bg .blob-1 {
            width: 38vmax; height: 38vmax;
            top: -10vmax; left: -8vmax;
            background: radial-gradient(circle at 30% 30%, var(--tp-accent), transparent 70%);
        }
        .login-bg .blob-2 {
            width: 30vmax; height: 30vmax;
            bottom: -12vmax; right: -6vmax;
            background: radial-gradient(circle at 70% 70%, #e9c46a, transparent 70%);
        }
        .login-bg .blob-3 {
            width: 22vmax; height: 22vmax;
            top: 40%; left: 55%;
            background: radial-gradient(circle at 50% 50%, #e76f51, transparent 70%);
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/preloader.php'; ?>
    <div class="login-wrapper">
        <div class="login-bg" data-parallax>
            <span class="blob blob-1" data-parallax-speed="0.25"></span>
            <span class="blob blob-2" data-parallax-speed="-0.18"></span>
            <span class="blob blob-3" data-parallax-speed="0.4"></span>
        </div>
        <div id="particles-container" aria-hidden="true"></div>
        <div class="card login-card shadow-lg border-0 glass-card">
            <div class="card-body p-4 p-sm-5">
                <div class="text-center mb-4">
                    <i class="bi bi-cash-coin fs-1" style="color: var(--tp-primary);"></i>
                    <h1 class="h4 mt-2 mb-0 gradient-text gradient-text--brand"><?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="text-secondary small">Acesse sua conta</p>
                </div>

                <?php if ($mensagem !== ''): ?>
                    <?php echo exibirAlerta($tipoMensagem, $mensagem); ?>
                <?php endif; ?>

                <form method="post" novalidate id="loginForm" <?php echo $bloqueado ? 'class="was-validated"' : ''; ?>>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                    <div class="tp-float">
                        <div class="tp-float-control">
                            <input type="email" class="form-control" id="email" name="email"
                                   placeholder=" " required autocomplete="username"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <label for="email">E-mail</label>
                        </div>
                        <div class="tp-float-msg" id="email-error" role="alert">Informe um e-mail válido.</div>
                    </div>

                    <div class="tp-float tp-float--toggle">
                        <div class="tp-float-control">
                            <input type="password" class="form-control" id="senha" name="senha"
                                   placeholder=" " required minlength="6"
                                   autocomplete="current-password" <?php echo $bloqueado ? 'disabled' : ''; ?>>
                            <label for="senha">Senha</label>
                            <button class="tp-float-toggle" type="button" id="toggleSenha"
                                    aria-label="Mostrar senha" <?php echo $bloqueado ? 'disabled' : ''; ?>>
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="tp-float-msg" id="senha-error" role="alert">Informe a senha (mínimo 6 caracteres).</div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="lembrar">
                            <label class="form-check-label small" for="lembrar">Lembrar-me</label>
                        </div>
                        <a href="<?php echo APP_BASE_URL; ?>/pages/esqueci_senha.php" class="small">Esqueci minha senha</a>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2" data-magnetic data-magnetic-strength="0.35" data-magnetic-radius="70"
                            <?php echo $bloqueado ? 'disabled' : ''; ?>>
                        <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?php echo APP_BASE_URL; ?>/assets/js/preloader.js"></script>
    <script src="<?php echo APP_BASE_URL; ?>/assets/js/validation.js"></script>
    <script>
        (function () {
            'use strict';
            var form = document.getElementById('loginForm');
            if (!form) return;

            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });

            var toggle = document.getElementById('toggleSenha');
            var senha = document.getElementById('senha');
            if (toggle && senha) {
                toggle.addEventListener('click', function () {
                    var tipo = senha.getAttribute('type') === 'password' ? 'text' : 'password';
                    senha.setAttribute('type', tipo);
                    toggle.querySelector('i').classList.toggle('bi-eye');
                    toggle.querySelector('i').classList.toggle('bi-eye-slash');
                });
            }
        })();
    </script>
</body>
</html>
