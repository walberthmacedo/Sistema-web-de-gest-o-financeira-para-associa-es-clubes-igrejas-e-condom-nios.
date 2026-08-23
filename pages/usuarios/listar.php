<?php
/**
 * Tesouraria Pro — Usuários: Listagem
 * Acesso restrito ao perfil "admin".
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin']);

$pdo = Database::getInstance()->getConnection();
$usuarios = $pdo->query(
    'SELECT id, nome, email, perfil, ativo, criado_em FROM usuarios ORDER BY nome ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'usuarios';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['sucesso'])): ?>
    <?php echo exibirAlerta('success', 'Operação realizada com sucesso.'); ?>
<?php elseif (isset($_GET['erro'])): ?>
    <?php echo exibirAlerta('danger', 'Não foi possível concluir a operação.'); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Usuários</h1>
        <p class="text-secondary small mb-0">Gerencie os usuários do sistema.</p>
    </div>
    <a href="novo.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i> Novo usuário
    </a>
</div>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Perfil</th>
                        <th>Status</th>
                        <th>Criado em</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <?php echo estadoVazioTabela(6, 'bi-people-fill', 'Nenhum usuário cadastrado', 'Cadastre um usuário para liberar o acesso ao sistema.'); ?>
                    <?php else: ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($u['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="badge text-capitalize
                                        <?php echo $u['perfil'] === 'admin' ? 'text-bg-dark' : ($u['perfil'] === 'tesoureiro' ? 'text-bg-primary' : 'text-bg-secondary'); ?>">
                                        <?php echo htmlspecialchars($u['perfil'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $u['ativo'] ? 'text-bg-success' : 'text-bg-danger'; ?>"
                                          id="status-<?php echo $u['id']; ?>">
                                        <?php echo $u['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td class="text-secondary small"><?php echo formatarData($u['criado_em'], 'd/m/Y H:i'); ?></td>
                                <td class="text-end">
                                        <a href="editar.php?id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Editar" data-tooltip="Editar" data-tooltip-pos="top">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm <?php echo $u['ativo'] ? 'btn-outline-warning' : 'btn-outline-success'; ?> btn-toggle-status"
                                            data-id="<?php echo $u['id']; ?>"
                                            title="<?php echo $u['ativo'] ? 'Inativar' : 'Ativar'; ?>" data-tooltip="<?php echo $u['ativo'] ? 'Inativar' : 'Ativar'; ?>" data-tooltip-pos="top">
                                        <i class="bi bi-<?php echo $u['ativo'] ? 'slash-circle' : 'check-circle'; ?>"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';
    document.querySelectorAll('.btn-toggle-status').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-id');
            TP.confirmar({
                titulo: 'Alterar status',
                mensagem: 'Confirma a alteração de status deste usuário?',
                textoConfirmar: 'Alterar',
                textoCancelar: 'Voltar',
                perigo: false,
                onConfirm: function () {
                    var originalHtml = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                    fetch('<?php echo APP_BASE_URL; ?>/api/usuarios/toggle_status.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                        body: JSON.stringify({ id: id })
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res.ok) {
                            var badge = document.getElementById('status-' + id);
                            var ativo = res.ativo;
                            badge.textContent = ativo ? 'Ativo' : 'Inativo';
                            badge.className = 'badge ' + (ativo ? 'text-bg-success' : 'text-bg-danger');
                            btn.title = ativo ? 'Inativar' : 'Ativar';
                            btn.className = 'btn btn-sm ' + (ativo ? 'btn-outline-warning' : 'btn-outline-success') + ' btn-toggle-status';
                            btn.innerHTML = '<i class="bi bi-' + (ativo ? 'slash-circle' : 'check-circle') + '"></i>';
                        } else {
                            alert(res.mensagem || 'Não foi possível alterar o status.');
                            btn.innerHTML = originalHtml;
                        }
                    })
                    .catch(function () { alert('Erro de comunicação com o servidor.'); btn.innerHTML = originalHtml; })
                    .finally(function () { btn.disabled = false; });
                }
            });
        });
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
