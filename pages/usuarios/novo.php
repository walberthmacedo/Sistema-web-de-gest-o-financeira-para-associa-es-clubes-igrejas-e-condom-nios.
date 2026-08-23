<?php
/**
 * Tesouraria Pro — Usuários: Novo
 * Acesso restrito ao perfil "admin".
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin']);

$pdo = Database::getInstance()->getConnection();

$erros = [];
$dados = ['nome' => '', 'email' => '', 'perfil' => 'consulta', 'ativo' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $nome  = sanitizarInput($_POST['nome'] ?? '');
        $email = sanitizarInput($_POST['email'] ?? '');
        $perfil = $_POST['perfil'] ?? 'consulta';
        $senha = $_POST['senha'] ?? '';
        $confirmar = $_POST['confirmar_senha'] ?? '';
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        $dados = ['nome' => $nome, 'email' => $email, 'perfil' => $perfil, 'ativo' => $ativo];

        if ($nome === '') {
            $erros[] = 'Informe o nome.';
        }
        if (!validarEmail($email)) {
            $erros[] = 'Informe um e-mail válido.';
        } elseif (emailExiste($pdo, $email)) {
            $erros[] = 'Este e-mail já está em uso.';
        }
        if (!in_array($perfil, ['admin', 'tesoureiro', 'consulta'], true)) {
            $erros[] = 'Perfil inválido.';
        }
        if (!validarSenhaForte($senha)) {
            $erros[] = 'A senha deve ter mínimo 8 caracteres, 1 letra maiúscula e 1 número.';
        }
        if ($senha !== $confirmar) {
            $erros[] = 'A confirmação de senha não confere.';
        }

        if (empty($erros)) {
            $hash = gerarSenhaHash($senha);
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo)
                 VALUES (:nome, :email, :senha, :perfil, :ativo)'
            );
            $stmt->execute([
                ':nome'   => $nome,
                ':email'  => $email,
                ':senha'  => $hash,
                ':perfil' => $perfil,
                ':ativo'  => $ativo,
            ]);
            $novoId = (int) $pdo->lastInsertId();

            registrarLog($_SESSION['usuario_id'], 'criar', 'usuarios', $novoId, null, [
                'nome' => $nome, 'email' => $email, 'perfil' => $perfil, 'ativo' => $ativo,
            ]);

            redirecionar(APP_BASE_URL . '/pages/usuarios/listar.php?sucesso=1');
        }
    }
}

/**
 * Verifica se um e-mail já está cadastrado (opcionalmente ignorando um id).
 */
function emailExiste(PDO $pdo, string $email, ?int $ignorarId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM usuarios WHERE email = :email';
    $params = [':email' => $email];
    if ($ignorarId !== null) {
        $sql .= ' AND id <> :id';
        $params[':id'] = $ignorarId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}

$paginaAtiva = 'usuarios';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Novo usuário</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
        <?php endforeach; ?>

        <div class="card shadow-sm" data-reveal>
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

                    <div class="mb-3">
                        <label for="perfil" class="form-label">Perfil</label>
                        <select class="form-select" id="perfil" name="perfil">
                            <option value="consulta" <?php echo $dados['perfil'] === 'consulta' ? 'selected' : ''; ?>>Consulta</option>
                            <option value="tesoureiro" <?php echo $dados['perfil'] === 'tesoureiro' ? 'selected' : ''; ?>>Tesoureiro</option>
                            <option value="admin" <?php echo $dados['perfil'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" class="form-control" id="senha" name="senha" required
                               minlength="8" autocomplete="new-password">
                        <div class="form-text">Mínimo 8 caracteres, 1 maiúscula e 1 número.</div>
                    </div>

                    <div class="mb-3">
                        <label for="confirmar_senha" class="form-label">Confirmar senha</label>
                        <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required
                               minlength="8" autocomplete="new-password">
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo"
                               <?php echo $dados['ativo'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="ativo">Usuário ativo</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Salvar
                        </button>
                        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
