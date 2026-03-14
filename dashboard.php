<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId    = (int) $_SESSION['user_id'];
$curriculo = get_curriculo($userId);
$currId    = $curriculo ? (int)$curriculo['id'] : 0;

$stats = [];
if ($currId) {
    $stats = [
        'formacoes'    => Database::query('SELECT COUNT(*) FROM formacoes WHERE curriculo_id = ?', [$currId])->fetchColumn(),
        'experiencias' => Database::query('SELECT COUNT(*) FROM experiencias WHERE curriculo_id = ?', [$currId])->fetchColumn(),
        'publicacoes'  => Database::query('SELECT COUNT(*) FROM publicacoes WHERE curriculo_id = ?', [$currId])->fetchColumn(),
        'laudos'       => Database::query('SELECT COUNT(*) FROM laudos_pericias WHERE curriculo_id = ?', [$currId])->fetchColumn(),
        'areas'        => Database::query('SELECT COUNT(*) FROM curriculo_areas WHERE curriculo_id = ?', [$currId])->fetchColumn(),
        'idiomas'      => Database::query('SELECT COUNT(*) FROM idiomas WHERE curriculo_id = ?', [$currId])->fetchColumn(),
    ];
}

// Percentual de completude
$completude = 0;
if ($curriculo) {
    $campos = ['cpf','data_nascimento','telefone','cidade','estado','resumo','registro_profissional'];
    $preenchidos = 0;
    foreach ($campos as $c) {
        if (!empty($curriculo[$c])) $preenchidos++;
    }
    $completude = (int) round(($preenchidos / count($campos)) * 60
        + min(($stats['formacoes'] ?? 0), 1) * 10
        + min(($stats['experiencias'] ?? 0), 1) * 15
        + min(($stats['areas'] ?? 0), 1) * 10
        + min((!empty($curriculo['foto']) ? 1 : 0), 1) * 5);
    $completude = min(100, $completude);
}

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<!-- Boas-vindas -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <h3 class="fw-bold mb-0">
      <i class="bi bi-speedometer2 text-primary me-2"></i>
      Olá, <?= e(explode(' ', $_SESSION['user_nome'])[0]) ?>!
    </h3>
    <small class="text-muted">Último acesso: <?= format_date(date('Y-m-d'), 'd/m/Y') ?></small>
  </div>
  <a href="<?= APP_URL ?>/curriculum.php" class="btn btn-primary">
    <i class="bi bi-pencil-square me-1"></i>Editar Currículo
  </a>
</div>

<?php render_flash(); ?>

<!-- Progresso -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between mb-2">
      <span class="fw-semibold"><i class="bi bi-graph-up me-1"></i>Completude do Currículo</span>
      <span class="badge <?= $completude >= 80 ? 'bg-success' : ($completude >= 50 ? 'bg-warning text-dark' : 'bg-danger') ?>">
        <?= $completude ?>%
      </span>
    </div>
    <div class="progress" style="height:12px;">
      <div class="progress-bar bg-<?= $completude >= 80 ? 'success' : ($completude >= 50 ? 'warning' : 'danger') ?>"
           style="width:<?= $completude ?>%;" role="progressbar"
           aria-valuenow="<?= $completude ?>" aria-valuemin="0" aria-valuemax="100"></div>
    </div>
    <?php if ($completude < 100): ?>
      <small class="text-muted d-block mt-1">
        <a href="<?= APP_URL ?>/curriculum.php">Complete seu currículo</a> para aumentar sua visibilidade.
      </small>
    <?php endif; ?>
  </div>
</div>

<!-- Estatísticas -->
<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['formacoes',    'bi-mortarboard',       'Formações',      'primary'],
    ['experiencias', 'bi-briefcase',          'Experiências',   'success'],
    ['publicacoes',  'bi-journal-text',       'Publicações',    'info'],
    ['laudos',       'bi-file-earmark-ruled', 'Laudos/Perícias','warning'],
    ['areas',        'bi-tags',               'Áreas',          'secondary'],
    ['idiomas',      'bi-translate',          'Idiomas',        'dark'],
  ];
  foreach ($cards as [$key, $icon, $label, $color]):
    $val = $stats[$key] ?? 0;
  ?>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="card border-0 shadow-sm h-100 text-center">
      <div class="card-body py-3">
        <div class="bg-<?= $color ?>-subtle rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center"
             style="width:48px;height:48px;">
          <i class="bi <?= $icon ?> text-<?= $color ?> fs-5"></i>
        </div>
        <div class="fs-4 fw-bold"><?= $val ?></div>
        <small class="text-muted"><?= $label ?></small>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Ações rápidas -->
<div class="row g-3 mb-4">
  <div class="col-12"><h5 class="fw-bold"><i class="bi bi-lightning me-1"></i>Ações Rápidas</h5></div>

  <?php
  $actions = [
    ['curriculum.php#formacao',    'bi-mortarboard',       'success',   'Adicionar Formação'],
    ['curriculum.php#experiencia', 'bi-briefcase',         'primary',   'Adicionar Experiência'],
    ['curriculum.php#publicacao',  'bi-journal-plus',      'info',      'Adicionar Publicação'],
    ['curriculum.php#laudo',       'bi-file-earmark-plus', 'warning',   'Adicionar Laudo'],
    ['curriculum.php#idioma',      'bi-translate',         'secondary', 'Adicionar Idioma'],
    ['profile.php',                'bi-gear',              'dark',      'Minha Conta'],
  ];
  foreach ($actions as [$href, $icon, $color, $label]): ?>
  <div class="col-6 col-md-4">
    <a href="<?= APP_URL . '/' . $href ?>" class="card border-0 shadow-sm h-100 text-decoration-none text-dark card-hover">
      <div class="card-body d-flex align-items-center gap-3 py-3">
        <div class="bg-<?= $color ?>-subtle rounded p-2">
          <i class="bi <?= $icon ?> text-<?= $color ?> fs-5"></i>
        </div>
        <span class="fw-semibold small"><?= $label ?></span>
        <i class="bi bi-chevron-right ms-auto text-muted"></i>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<!-- Link público -->
<?php if ($curriculo && $curriculo['visibilidade'] === 'publico'): ?>
<div class="alert alert-success d-flex align-items-center gap-3">
  <i class="bi bi-link-45deg fs-4"></i>
  <div>
    <strong>Seu currículo está público!</strong><br>
    <small>
      Link:
      <a href="<?= APP_URL ?>/publico/<?= e($curriculo['slug']) ?>" target="_blank" class="fw-semibold">
        <?= APP_URL ?>/publico/<?= e($curriculo['slug']) ?>
      </a>
    </small>
  </div>
  <button class="btn btn-sm btn-outline-success ms-auto"
          onclick="navigator.clipboard.writeText('<?= APP_URL ?>/publico/<?= e($curriculo['slug']) ?>');this.innerHTML='<i class=\'bi bi-check\'></i> Copiado!'">
    <i class="bi bi-clipboard"></i> Copiar
  </button>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
