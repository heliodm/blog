<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

// Estatísticas gerais
$pdo    = Database::getInstance();
$totais = [
    'usuarios'  => $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(),
    'peritos'   => $pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'perito'")->fetchColumn(),
    'curriculos'=> $pdo->query('SELECT COUNT(*) FROM curriculos')->fetchColumn(),
    'publicos'  => $pdo->query("SELECT COUNT(*) FROM curriculos WHERE visibilidade = 'publico'")->fetchColumn(),
    'formacoes' => $pdo->query('SELECT COUNT(*) FROM formacoes')->fetchColumn(),
    'laudos'    => $pdo->query('SELECT COUNT(*) FROM laudos_pericias')->fetchColumn(),
];

$logs = Database::query(
    'SELECT l.*, u.nome FROM log_acesso l
     LEFT JOIN usuarios u ON u.id = l.usuario_id
     ORDER BY l.criado_em DESC LIMIT 20'
)->fetchAll();

$pageTitle = 'Painel Admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3 class="fw-bold mb-0">
    <i class="bi bi-shield-lock text-danger me-2"></i>Painel Administrativo
  </h3>
  <span class="badge bg-danger">Admin</span>
</div>

<?php render_flash(); ?>

<!-- Cards de estatísticas -->
<div class="row g-3 mb-4">
  <?php
  $adminCards = [
    ['usuarios',   'bi-people',               'danger',    'Usuários'],
    ['peritos',    'bi-person-badge',          'primary',   'Peritos'],
    ['curriculos', 'bi-file-person',           'success',   'Currículos'],
    ['publicos',   'bi-globe',                 'info',      'Públicos'],
    ['formacoes',  'bi-mortarboard',           'warning',   'Formações'],
    ['laudos',     'bi-file-earmark-ruled',    'secondary', 'Laudos'],
  ];
  foreach ($adminCards as [$key, $icon, $color, $label]): ?>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="bg-<?= $color ?>-subtle rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center"
             style="width:48px;height:48px;">
          <i class="bi <?= $icon ?> text-<?= $color ?> fs-5"></i>
        </div>
        <div class="fs-4 fw-bold"><?= $totais[$key] ?></div>
        <small class="text-muted"><?= $label ?></small>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Menu admin -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <a href="<?= APP_URL ?>/admin/users.php" class="card border-0 shadow-sm text-decoration-none text-dark">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-primary-subtle rounded p-3">
          <i class="bi bi-people text-primary fs-4"></i>
        </div>
        <div>
          <div class="fw-semibold">Gerenciar Usuários</div>
          <small class="text-muted">Listar, ativar, bloquear e remover</small>
        </div>
        <i class="bi bi-chevron-right ms-auto"></i>
      </div>
    </a>
  </div>
  <div class="col-md-4">
    <a href="<?= APP_URL ?>/admin/curricula.php" class="card border-0 shadow-sm text-decoration-none text-dark">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-success-subtle rounded p-3">
          <i class="bi bi-file-person text-success fs-4"></i>
        </div>
        <div>
          <div class="fw-semibold">Gerenciar Currículos</div>
          <small class="text-muted">Visualizar e moderar</small>
        </div>
        <i class="bi bi-chevron-right ms-auto"></i>
      </div>
    </a>
  </div>
  <div class="col-md-4">
    <a href="<?= APP_URL ?>/admin/logs.php" class="card border-0 shadow-sm text-decoration-none text-dark">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-dark-subtle rounded p-3">
          <i class="bi bi-clock-history text-dark fs-4"></i>
        </div>
        <div>
          <div class="fw-semibold">Logs de Auditoria</div>
          <small class="text-muted">Histórico completo de acessos</small>
        </div>
        <i class="bi bi-chevron-right ms-auto"></i>
      </div>
    </a>
  </div>
</div>

<!-- Últimas atividades -->
<div class="card border-0 shadow-sm">
  <div class="card-header fw-bold bg-dark text-white">
    <i class="bi bi-activity me-2"></i>Atividades Recentes (últimas 20)
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 small">
        <thead class="table-dark">
          <tr>
            <th>Usuário</th>
            <th>Ação</th>
            <th>Descrição</th>
            <th>IP</th>
            <th>Data</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
          <tr>
            <td><?= e($log['nome'] ?? 'Anônimo') ?></td>
            <td><span class="badge bg-secondary"><?= e($log['acao']) ?></span></td>
            <td><?= e(mb_substr($log['descricao'] ?? '', 0, 60)) ?></td>
            <td><code><?= e($log['ip']) ?></code></td>
            <td><?= format_date($log['criado_em'], 'd/m H:i') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
