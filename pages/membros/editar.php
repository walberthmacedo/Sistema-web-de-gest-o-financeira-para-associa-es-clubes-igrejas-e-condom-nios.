<?php
/**
 * Tesouraria Pro — Membros: Editar
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM membros WHERE id = :id');
$stmt->execute([':id' => $id]);
$membro = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$membro) {
    redirecionar(APP_BASE_URL . '/pages/membros/listar.php?erro=1');
}

$categorias = $pdo->query('SELECT id, nome, valor_mensalidade FROM categorias_membros ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

$erros = [];
$dados = $membro;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
            'id'               => $id,
            'nome'             => sanitizarInput($_POST['nome'] ?? ''),
            'cpf'              => sanitizarInput($_POST['cpf'] ?? ''),
            'email'            => sanitizarInput($_POST['email'] ?? ''),
            'telefone'         => sanitizarInput($_POST['telefone'] ?? ''),
            'endereco'         => sanitizarInput($_POST['endereco'] ?? ''),
            'data_nascimento'  => sanitizarInput($_POST['data_nascimento'] ?? ''),
            'data_associacao'  => sanitizarInput($_POST['data_associacao'] ?? ''),
            'situacao'         => sanitizarInput($_POST['situacao'] ?? 'ativo'),
            'categoria_id'     => (int) ($_POST['categoria_id'] ?? 0),
        ];

        if ($dados['nome'] === '') {
            $erros[] = 'Informe o nome.';
        }
        if ($dados['cpf'] !== '') {
            if (!validarCPF($dados['cpf'])) {
                $erros[] = 'CPF inválido.';
            } elseif (cpfExiste($pdo, $dados['cpf'], $id)) {
                $erros[] = 'Este CPF já está cadastrado para outro membro.';
            }
        }
        if ($dados['email'] !== '' && !validarEmail($dados['email'])) {
            $erros[] = 'E-mail inválido.';
        }
        if (!in_array($dados['situacao'], ['ativo', 'inativo'], true)) {
            $erros[] = 'Situação inválida.';
        }
        if ($dados['categoria_id'] <= 0) {
            $erros[] = 'Selecione uma categoria.';
        }

        if (empty($erros)) {
            $dadosAnteriores = [
                'nome' => $membro['nome'], 'cpf' => $membro['cpf'], 'email' => $membro['email'],
                'telefone' => $membro['telefone'], 'endereco' => $membro['endereco'],
                'data_nascimento' => $membro['data_nascimento'], 'data_associacao' => $membro['data_associacao'],
                'situacao' => $membro['situacao'], 'categoria_id' => $membro['categoria_id'],
            ];

            $stmtUpd = $pdo->prepare(
                'UPDATE membros
                 SET nome = :nome, cpf = :cpf, email = :email, telefone = :telefone, endereco = :endereco,
                     data_nascimento = :nasc, data_associacao = :assoc, situacao = :situacao, categoria_id = :cat
                 WHERE id = :id'
            );
            $stmtUpd->execute([
                ':nome'     => $dados['nome'],
                ':cpf'      => $dados['cpf'] ?: null,
                ':email'    => $dados['email'] ?: null,
                ':telefone' => $dados['telefone'] ?: null,
                ':endereco' => $dados['endereco'] ?: null,
                ':nasc'     => $dados['data_nascimento'] ?: null,
                ':assoc'    => $dados['data_associacao'],
                ':situacao' => $dados['situacao'],
                ':cat'      => $dados['categoria_id'],
                ':id'       => $id,
            ]);

            registrarLog($_SESSION['usuario_id'], 'editar', 'membros', $id, $dadosAnteriores, $dados);

            redirecionar(APP_BASE_URL . '/pages/membros/listar.php?sucesso=1');
        }
    }
}

/**
 * Verifica se um CPF já está cadastrado (normaliza a pontuação).
 */
function cpfExiste(PDO $pdo, string $cpf, ?int $ignorarId = null): bool
{
    if ($cpf === '') {
        return false;
    }
    $cpfLimpo = preg_replace('/[^0-9]/', '', $cpf);
    $sql = 'SELECT COUNT(*) FROM membros
            WHERE REPLACE(REPLACE(REPLACE(cpf, ".", ""), "-", ""), " ", "") = :cpf';
    $params = [':cpf' => $cpfLimpo];
    if ($ignorarId !== null) {
        $sql .= ' AND id <> :id';
        $params[':id'] = $ignorarId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}

$paginaAtiva = 'membros';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Editar membro</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
        <?php endforeach; ?>

        <div class="card shadow-sm" data-reveal>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="nome" class="form-label">Nome</label>
                            <input type="text" class="form-control" id="nome" name="nome" required
                                   value="<?php echo htmlspecialchars($dados['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="cpf" class="form-label">CPF</label>
                            <input type="text" class="form-control" id="cpf" name="cpf" maxlength="14"
                                   inputmode="numeric" data-mask="cpf"
                                   value="<?php echo htmlspecialchars($dados['cpf'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email" autocomplete="email"
                                   value="<?php echo htmlspecialchars($dados['email'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="telefone" class="form-label">Telefone</label>
                            <input type="text" class="form-control" id="telefone" name="telefone" maxlength="15"
                                   inputmode="numeric" data-mask="telefone"
                                   value="<?php echo htmlspecialchars($dados['telefone'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-12">
                            <label for="endereco" class="form-label">Endereço</label>
                            <textarea class="form-control" id="endereco" name="endereco" rows="2"><?php echo htmlspecialchars($dados['endereco'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label for="data_nascimento" class="form-label">Data de nascimento</label>
                            <input type="date" class="form-control" id="data_nascimento" name="data_nascimento"
                                   value="<?php echo htmlspecialchars($dados['data_nascimento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="data_associacao" class="form-label">Data de associação</label>
                            <input type="date" class="form-control" id="data_associacao" name="data_associacao" required
                                   value="<?php echo htmlspecialchars($dados['data_associacao'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="categoria_id" class="form-label">Categoria</label>
                            <select class="form-select" id="categoria_id" name="categoria_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"
                                        <?php echo $dados['categoria_id'] == $c['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                        (<?php echo formatarMoeda($c['valor_mensalidade']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="situacao" class="form-label">Situação</label>
                            <select class="form-select" id="situacao" name="situacao">
                                <option value="ativo" <?php echo $dados['situacao'] === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                                <option value="inativo" <?php echo $dados['situacao'] === 'inativo' ? 'selected' : ''; ?>>Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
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
