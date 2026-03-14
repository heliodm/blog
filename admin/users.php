<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pdo    = Database::getInstance();
$errors = [];

// ---- Ações POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action = sanitize_string($_POST['action'] ?? '', 20);
    $uid    = (int)($_POST['uid'] ?? 0);

    // Protege o admin da ação sobre si mesmo
    if ($uid === (int)$_SESSION['user_id'] && in_array($action, ['toggle_ativo','excluir'])) {
        flash('danger', 'Você não pode realizar esta ação no seu próprio usuário.');
        redirect('admin/users.php');
    }

    switch ($action) {
        case 'toggle_ativo':
            $pdo->prepare('UPDATE usuarios SET ativo = NOT ativo WHERE id = ?')->execute([$uid]);
            log_event((int)$_SESSION['user_id'], 'admin_toggle_ativo', "Usuário ID {$uid}");
            flash('success', 'Status do usuário atualizado.');
            break;

        case 'toggle_perfil':
            $pdo->prepare("UPDATE usuarios SET perfil = IF(perfil='admin','perito','admin') WHERE id = ?")->execute([$uid]);
            log_event((int)$_SESSION['user_id'], 'admin_toggle_perfil', "Usuário ID {$uid}");
            flash('success', 'Perfil do usuário atualizado.');
            break;

        case 'excluir':
            $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$uid]);
            log_event((int)$_SESSION['user_id'], 'admin_excluir_usuario', "Usuário ID {$uid}");
            flash('success', 'Usuário excluído.');
            break;

        case 'desbloquear':
            $pdo->prepare('UPDATE usuarios SET tentativas_login = 0, bloqueado_ate = NULL WHERE id = ?')->execute([$uid]);
            flash('success', 'Usuário desbloqueado.');
            break;
    }
    redirect('admin/users.php');
}

// ---- Filtro/Busca ----
$search = sanitize_string($_GET['q'] ?? '', 80);
$params = [];
$where  = 'WHERE 1=1';
if ($search) {
    $where    .= ' AND (nome LIKE ? OR email LIKE ?)';
    $params[]  = "%{$search}%";
    $params[]  = "%{$search}%";
}

$usuarios = Database::query(
    "SELECT u.*, (SELECT COUNT(*) FROM curriculos WHERE usuario_id = u.id) AS tem_curriculo
     FROM usuarios u {$where} ORDER BY u.criado_em DESC",
    $params
)->fetchAll();

$pageTitle = 'Usuários — Admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="bi bi-people text-primary me-2"></i>Gerenciar Usuários</h4>
  <a href="<?= APP_URL ?>/admin/" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Voltar
  </a>
</div>

<?php render_flash(); ?>

<!-- Busca -->
<form method="get" class="mb-3 d-flex gap-2">
  <input type="search" name="q" class="form-control" placeholder="Buscar por nome ou e-mail..."
         value="<?= e($search) ?>" maxlength="80">
  <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
  <?php if ($search): ?><a href="?" class="btn btn-outline-secondary">Limpar</a><?php endif; ?>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th>#</th>
            <th>Nome</th>
            <th>E-mail</th>
            <th>Perfil</th>
            <th>Ativo</th>
            <th>Bloqueado</th>
            <th>Currículo</th>
            <th>Cadastro</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($usuarios as $u): ?>
          <tr>
            <td><small class="text-muted"><?= $u['id'] ?></small></td>
            <td>
              <strong><?= e($u['nome']) ?></strong>
              <?php if ($u['id'] == $_SESSION['user_id']): ?>
                <span class="badge bg-warning text-dark ms-1">Você</span>
              <?php endif; ?>
            </td>
            <td><small><?= e($u['email']) ?></small></td>
            <td>
              <span class="badge <?= $u['perfil'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>">
                <?= e($u['perfil']) ?>
              </span>
            </td>
            <td>
              <span class="badge <?= $u['ativo'] ? 'bg-success' : 'bg-secondary' ?>">
                <?= $u['ativo'] ? 'Sim' : 'Não' ?>
              </span>
            </td>
            <td>
              <?php if ($u['bloqueado_ate'] && strtotime($u['bloqueado_ate']) > time()): ?>
                <span class="badge bg-danger">Sim</span>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($u['tem_curriculo']): ?>
                <a href="<?= APP_URL ?>/admin/curricula.php?uid=<?= $u['id'] ?>" class="btn btn-xs btn-outline-info">
                  <i class="bi bi-eye"></i>
                </a>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td><small><?= format_date($u['criado_em'], 'd/m/Y') ?></small></td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <!-- Toggle ativo -->
                <form method="post" class="d-inline" onsubmit="return confirm('Alterar status?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <input type="hidden" name="action" value="toggle_ativo">
                  <button class="btn btn-xs <?= $u['ativo'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                          title="<?= $u['ativo'] ? 'Desativar' : 'Ativar' ?>">
                    <i class="bi <?= $u['ativo'] ? 'bi-person-dash' : 'bi-person-check' ?>"></i>
                  </button>
                </form>

                <!-- Toggle perfil -->
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Alterar perfil?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <input type="hidden" name="action" value="toggle_perfil">
                  <button class="btn btn-xs btn-outline-secondary" title="Alternar Admin/Perito">
                    <i class="bi bi-shield-half"></i>
                  </button>
                </form>
                <?php endif; ?>

                <!-- Desbloquear -->
                <?php if ($u['bloqueado_ate']): ?>
                <form method="post" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <input type="hidden" name="action" value="desbloquear">
                  <button class="btn btn-xs btn-outline-info" title="Desbloquear">
                    <i class="bi bi-unlock"></i>
                  </button>
                </form>
                <?php endif; ?>

                <!-- Excluir -->
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('EXCLUIR permanentemente?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                  <input type="hidden" name="action" value="excluir">
                  <button class="btn btn-xs btn-outline-danger" title="Excluir">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($usuarios)): ?>
          <tr><td colspan="9" class="text-center text-muted py-3">Nenhum usuário encontrado.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
