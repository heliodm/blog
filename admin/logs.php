<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$page  = max(1, (int)($_GET['p'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$search = sanitize_string($_GET['q'] ?? '', 80);
$params = [];
$where  = 'WHERE 1=1';
if ($search) {
    $where   .= ' AND (l.acao LIKE ? OR l.descricao LIKE ? OR u.nome LIKE ? OR l.ip LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$total = Database::query(
    "SELECT COUNT(*) FROM log_acesso l LEFT JOIN usuarios u ON u.id = l.usuario_id {$where}",
    $params
)->fetchColumn();

$logs = Database::query(
    "SELECT l.*, u.nome FROM log_acesso l
     LEFT JOIN usuarios u ON u.id = l.usuario_id
     {$where}
     ORDER BY l.criado_em DESC
     LIMIT {$limit} OFFSET {$offset}",
    $params
)->fetchAll();

$totalPages = ceil($total / $limit);

$pageTitle = 'Logs de Auditoria — Admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="bi bi-clock-history text-dark me-2"></i>Logs de Auditoria</h4>
  <a href="<?= APP_URL ?>/admin/" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Voltar
  </a>
</div>

<!-- Busca -->
<form method="get" class="mb-3 d-flex gap-2">
  <input type="search" name="q" class="form-control" placeholder="Buscar por ação, usuário ou IP..."
         value="<?= e($search) ?>" maxlength="80">
  <button type="submit" class="btn btn-dark"><i class="bi bi-search"></i></button>
  <?php if ($search): ?><a href="?" class="btn btn-outline-secondary">Limpar</a><?php endif; ?>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Total: <strong><?= number_format($total) ?></strong> registros</span>
    <small class="text-muted">Página <?= $page ?>/<?= max(1, $totalPages) ?></small>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 small">
        <thead class="table-dark">
          <tr>
            <th>#</th>
            <th>Usuário</th>
            <th>Ação</th>
            <th>Descrição</th>
            <th>IP</th>
            <th>User-Agent</th>
            <th>Data/Hora</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
          <tr>
            <td><small class="text-muted"><?= $log['id'] ?></small></td>
            <td><?= e($log['nome'] ?? '—') ?></td>
            <td><span class="badge bg-secondary"><?= e($log['acao']) ?></span></td>
            <td><?= e(mb_substr($log['descricao'] ?? '', 0, 80)) ?></td>
            <td><code><?= e($log['ip']) ?></code></td>
            <td title="<?= e($log['user_agent']) ?>">
              <small class="text-truncate d-inline-block" style="max-width:120px;">
                <?= e(mb_substr($log['user_agent'] ?? '', 0, 40)) ?>
              </small>
            </td>
            <td><small><?= format_date($log['criado_em'], 'd/m/Y H:i:s') ?></small></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?>
          <tr><td colspan="7" class="text-center text-muted py-3">Nenhum registro encontrado.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($totalPages > 1): ?>
  <div class="card-footer">
    <nav>
      <ul class="pagination pagination-sm mb-0 justify-content-center">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="?p=<?= $i ?><?= $search ? '&q=' . urlencode($search) : '' ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
