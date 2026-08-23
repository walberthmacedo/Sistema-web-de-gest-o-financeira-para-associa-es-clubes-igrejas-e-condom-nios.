<?php
/**
 * Tesouraria Pro — Membros: Visualizar (ficha)
 * Acesso: qualquer usuário autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pdo = Database::getInstance()->getConnection();

$stmt = $pdo->prepare(
    'SELECT m.*, c.nome AS categoria, c.valor_mensalidade
     FROM membros m LEFT JOIN categorias_membros c ON c.id = m.categoria_id
     WHERE m.id = :id'
);
$stmt->execute([':id' => $id]);
$membro = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$membro) {
    redirecionar(APP_BASE_URL . '/pages/membros/listar.php?erro=1');
}

// Histórico de mensalidades
$stmtMen = $pdo->prepare(
    'SELECT id, mes_referencia, ano_referencia, valor, data_vencimento, data_pagamento, status
     FROM mensalidades WHERE membro_id = :id ORDER BY ano_referencia DESC, mes_referencia DESC'
);
$stmtMen->execute([':id' => $id]);
$mensalidades = $stmtMen->fetchAll(PDO::FETCH_ASSOC);

// Histórico de receitas vinculadas
$stmtRec = $pdo->prepare(
    'SELECT id, descricao, valor, data_recebimento, forma_pagamento, observacoes
     FROM receitas WHERE membro_id = :id ORDER BY data_recebimento DESC'
);
$stmtRec->execute([':id' => $id]);
$receitas = $stmtRec->fetchAll(PDO::FETCH_ASSOC);

$mesesRef = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
             7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];

$paginaAtiva = 'membros';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars"><?php echo htmlspecialchars($membro['nome'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <span class="badge <?php echo $membro['situacao'] === 'ativo' ? 'text-bg-success' : 'text-bg-secondary'; ?>">
            <?php echo $membro['situacao'] === 'ativo' ? 'Ativo' : 'Inativo'; ?>
        </span>
    </div>
    <?php if (($_SESSION['usuario_perfil'] ?? '') !== 'consulta'): ?>
        <a href="editar.php?id=<?php echo $membro['id']; ?>" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i> Editar
        </a>
    <?php endif; ?>
</div>

<div class="row g-3">
    <!-- Dados cadastrais -->
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0 h-100" data-reveal>
            <div class="card-header bg-white fw-semibold"><i class="bi bi-person-vcard me-1"></i> Dados cadastrais</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary">CPF</dt><dd class="col-7"><?php echo htmlspecialchars($membro['cpf'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt class="col-5 text-secondary">E-mail</dt><dd class="col-7"><?php echo htmlspecialchars($membro['email'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt class="col-5 text-secondary">Telefone</dt><dd class="col-7"><?php echo htmlspecialchars($membro['telefone'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt class="col-5 text-secondary">Categoria</dt><dd class="col-7"><?php echo htmlspecialchars($membro['categoria'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt class="col-5 text-secondary">Mensalidade</dt><dd class="col-7"><?php echo formatarMoeda($membro['valor_mensalidade'] ?? 0); ?></dd>
                    <dt class="col-5 text-secondary">Nascimento</dt><dd class="col-7"><?php echo $membro['data_nascimento'] ? formatarData($membro['data_nascimento']) : '—'; ?></dd>
                    <dt class="col-5 text-secondary">Associação</dt><dd class="col-7"><?php echo formatarData($membro['data_associacao']); ?></dd>
                    <dt class="col-5 text-secondary">Endereço</dt><dd class="col-7"><?php echo htmlspecialchars($membro['endereco'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt class="col-5 text-secondary">Cadastrado em</dt><dd class="col-7"><?php echo formatarData($membro['criado_em'], 'd/m/Y H:i'); ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <!-- Histórico de mensalidades -->
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0 h-100" data-reveal>
            <div class="card-header bg-white fw-semibold"><i class="bi bi-calendar-check me-1"></i> Mensalidades</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Referência</th>
                                <th>Vencimento</th>
                                <th>Pagamento</th>
                                <th class="text-end">Valor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($mensalidades)): ?>
                                <tr><td colspan="5" class="text-center text-secondary py-3">Nenhuma mensalidade.</td></tr>
                            <?php else: ?>
                                <?php foreach ($mensalidades as $mn): ?>
                                    <tr>
                                        <td><?php echo $mesesRef[(int) $mn['mes_referencia']] . '/' . $mn['ano_referencia']; ?></td>
                                        <td class="text-secondary small"><?php echo formatarData($mn['data_vencimento']); ?></td>
                                        <td class="text-secondary small"><?php echo $mn['data_pagamento'] ? formatarData($mn['data_pagamento']) : '—'; ?></td>
                                        <td class="text-end"><?php echo formatarMoeda($mn['valor']); ?></td>
                                        <td>
                                            <span class="badge <?php
                                                echo $mn['status'] === 'pago' ? 'text-bg-success'
                                                    : ($mn['status'] === 'atrasado' ? 'text-bg-danger' : 'text-bg-warning'); ?>">
                                                <?php echo ucfirst($mn['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Histórico de receitas -->
    <div class="col-12">
        <div class="card shadow-sm border-0" data-reveal>
            <div class="card-header bg-white fw-semibold"><i class="bi bi-cash-coin me-1"></i> Receitas vinculadas</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Data</th>
                                <th>Descrição</th>
                                <th>Forma</th>
                                <th class="text-end">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($receitas)): ?>
                                <tr><td colspan="4" class="text-center text-secondary py-3">Nenhuma receita vinculada.</td></tr>
                            <?php else: ?>
                                <?php foreach ($receitas as $rc): ?>
                                    <tr>
                                        <td class="text-secondary small text-nowrap"><?php echo formatarData($rc['data_recebimento']); ?></td>
                                        <td><?php echo htmlspecialchars($rc['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-secondary small"><?php echo htmlspecialchars($rc['forma_pagamento'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-end text-success fw-semibold"><?php echo formatarMoeda($rc['valor']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
