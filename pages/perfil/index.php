<?php
/**
 * Tesouraria Pro — Meu Perfil
 * Permite ao usuário logado editar seus próprios dados (nome, e-mail) e
 * alterar sua senha. Acesso: qualquer usuário autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

$id = (int) $_SESSION['usuario_id'];
$stmt = $pdo->prepare('SELECT id, nome, email, perfil FROM usuarios WHERE id = :id');
$stmt->execute([':id' => $id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    redirecionar(APP_BASE_URL . '/pages/logout.php');
}

$erros = [];
$sucesso = false;
$dados = $usuario;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $nome  = sanitizarInput($_POST['nome'] ?? '');
        $email = sanitizarInput($_POST['email'] ?? '');
        $senhaAtual = $_POST['senha_atual'] ?? '';
        $senhaNova  = $_POST['senha_nova'] ?? '';
        $confirmar  = $_POST['confirmar_senha'] ?? '';

        $dados['nome']  = $nome;
        $dados['email'] = $email;

        if ($nome === '') {
            $erros[] = 'Informe o nome.';
        }
        if (!validarEmail($email)) {
            $erros[] = 'Informe um e-mail válido.';
        } elseif (emailExiste($pdo, $email, $id)) {
            $erros[] = 'Este e-mail já está em uso.';
        }

        // Alteração de senha (opcional)
        $trocarSenha = $senhaNova !== '';
        if ($trocarSenha) {
            if ($senhaAtual === '') {
                $erros[] = 'Informe a senha atual para definir uma nova senha.';
            } elseif (!verificarSenha($senhaAtual, $usuario['senha_hash'])) {
                $erros[] = 'A senha atual está incorreta.';
            }
            if (!validarSenhaForte($senhaNova)) {
                $erros[] = 'A nova senha deve ter mínimo 8 caracteres, 1 letra maiúscula e 1 número.';
            }
            if ($senhaNova !== $confirmar) {
                $erros[] = 'A confirmação de senha não confere.';
            }
        }

        if (empty($erros)) {
            $dadosAnteriores = ['nome' => $usuario['nome'], 'email' => $usuario['email']];

            $sql = 'UPDATE usuarios SET nome = :nome, email = :email';
            $params = [':nome' => $nome, ':email' => $email, ':id' => $id];

            if ($trocarSenha) {
                $sql .= ', senha_hash = :senha';
                $params[':senha'] = gerarSenhaHash($senhaNova);
            }
            $sql .= ' WHERE id = :id';

            $pdo->prepare($sql)->execute($params);

            registrarLog($id, 'editar', 'usuarios', $id, $dadosAnteriores, [
                'nome' => $nome, 'email' => $email, 'senha_alterada' => $trocarSenha,
            ]);

            // Atualiza a sessão para refletir o novo nome imediatamente
            $_SESSION['usuario_nome'] = $nome;
            $_SESSION['usuario_email'] = $email;

            $sucesso = true;
            $usuario['nome']  = $nome;
            $usuario['email'] = $email;
        }
    }
}

/**
 * Verifica se um e-mail já está cadastrado (ignorando o próprio usuário).
 */
function emailExiste(PDO $pdo, string $email, int $ignorarId): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = :email AND id <> :id');
    $stmt->execute([':email' => $email, ':id' => $ignorarId]);
    return (int) $stmt->fetchColumn() > 0;
}

$paginaAtiva = 'perfil';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Meu perfil</h1>
        <p class="text-secondary small mb-0">Gerencie seus dados e sua senha de acesso.</p>
    </div>
</div>

<?php if ($sucesso): ?>
    <?php echo exibirAlerta('success', 'Perfil atualizado com sucesso.'); ?>
<?php endif; ?>

<?php foreach ($erros as $erro): ?>
    <?php echo exibirAlerta('danger', $erro); ?>
<?php endforeach; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-3" data-reveal>
            <div class="card-header bg-white fw-semibold">Dados pessoais</div>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" required
                               value="<?php echo htmlspecialchars($dados['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" required autocomplete="email"
                               value="<?php echo htmlspecialchars($dados['email'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Perfil</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst($dados['perfil']), ENT_QUOTES, 'UTF-8'); ?>" disabled>
                        <div class="form-text">O perfil é definido por um administrador e não pode ser alterado aqui.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Salvar alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm" data-reveal data-reveal-delay="120">
            <div class="card-header bg-white fw-semibold">Alterar senha</div>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                    <input type="hidden" name="nome" value="<?php echo htmlspecialchars($dados['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($dados['email'], ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="mb-3">
                        <label for="senha_atual" class="form-label">Senha atual</label>
                        <input type="password" class="form-control" id="senha_atual" name="senha_atual"
                               autocomplete="current-password">
                    </div>

                    <div class="mb-3">
                        <label for="senha_nova" class="form-label">Nova senha</label>
                        <input type="password" class="form-control" id="senha_nova" name="senha_nova"
                               minlength="8" autocomplete="new-password">
                        <div class="form-text">Mínimo 8 caracteres, 1 maiúscula e 1 número. Deixe em branco para não alterar.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirmar_senha" class="form-label">Confirmar nova senha</label>
                        <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha"
                               minlength="8" autocomplete="new-password">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-key me-1"></i> Atualizar senha
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
