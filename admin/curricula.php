<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pdo    = Database::getInstance();
$search = sanitize_string($_GET['q'] ?? '', 80);
$uidFilter = (int)($_GET['uid'] ?? 0);

$params = [];
$where  = 'WHERE 1=1';
if ($search) {
    $where   .= ' AND (u.nome LIKE ? OR u.email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($uidFilter) {
    $where   .= ' AND u.id = ?';
    $params[] = $uidFilter;
}

$curriculos = Database::query(
    "SELECT c.*, u.nome, u.email,
            (SELECT COUNT(*) FROM formacoes WHERE curriculo_id = c.id) AS n_formacoes,
            (SELECT COUNT(*) FROM experiencias WHERE curriculo_id = c.id) AS n_exp,
            (SELECT COUNT(*) FROM laudos_pericias WHERE curriculo_id = c.id) AS n_laudos
     FROM curriculos c
     JOIN usuarios u ON u.id = c.usuario_id
     {$where}
     ORDER BY c.atualizado_em DESC",
    $params
)->fetchAll();

$pageTitle = 'Currículos — Admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="bi bi-file-person text-success me-2"></i>Currículos</h4>
  <a href="<?= APP_URL ?>/admin/" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Voltar
  </a>
</div>

<?php render_flash(); ?>

<!-- Busca -->
<form method="get" class="mb-3 d-flex gap-2">
  <input type="search" name="q" class="form-control" placeholder="Buscar por nome ou e-mail..."
         value="<?= e($search) ?>" maxlength="80">
  <button type="submit" class="btn btn-success"><i class="bi bi-search"></i></button>
  <?php if ($search || $uidFilter): ?><a href="?" class="btn btn-outline-secondary">Limpar</a><?php endif; ?>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th>#</th>
            <th>Perito</th>
            <th>E-mail</th>
            <th>Visibilidade</th>
            <th>Formações</th>
            <th>Exp.</th>
            <th>Laudos</th>
            <th>Atualizado</th>
            <th>Ver</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($curriculos as $c): ?>
          <tr>
            <td><small class="text-muted"><?= $c['id'] ?></small></td>
            <td><strong><?= e($c['nome']) ?></strong></td>
            <td><small><?= e($c['email']) ?></small></td>
            <td>
              <?php if ($c['visibilidade'] === 'publico'): ?>
                <span class="badge bg-success"><i class="bi bi-globe me-1"></i>Público</span>
              <?php else: ?>
                <span class="badge bg-secondary"><i class="bi bi-lock me-1"></i>Privado</span>
              <?php endif; ?>
            </td>
            <td><?= $c['n_formacoes'] ?></td>
            <td><?= $c['n_exp'] ?></td>
            <td><?= $c['n_laudos'] ?></td>
            <td><small><?= format_date($c['atualizado_em'], 'd/m/Y H:i') ?></small></td>
            <td>
              <?php if ($c['visibilidade'] === 'publico' && $c['slug']): ?>
                <a href="<?= APP_URL ?>/publico/<?= e($c['slug']) ?>" target="_blank"
                   class="btn btn-xs btn-outline-success">
                  <i class="bi bi-eye"></i>
                </a>
              <?php else: ?>
                <span class="text-muted small">Privado</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($curriculos)): ?>
          <tr><td colspan="9" class="text-center text-muted py-3">Nenhum currículo encontrado.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
