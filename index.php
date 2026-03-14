<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle = 'Início';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<div class="row align-items-center py-5">
  <div class="col-lg-6 mb-4 mb-lg-0">
    <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2 rounded-pill">
      <i class="bi bi-shield-check me-1"></i>Sistema Oficial
    </span>
    <h1 class="display-5 fw-bold text-dark lh-sm mb-3">
      Currículo Profissional<br>
      <span class="text-primary">para Peritos Judiciais</span>
    </h1>
    <p class="lead text-muted mb-4">
      Gerencie e compartilhe seu currículo de forma segura, profissional e conforme a <strong>LGPD</strong>.
      Destaque suas qualificações, experiências e laudos periciais.
    </p>
    <div class="d-flex flex-wrap gap-3">
      <a href="<?= APP_URL ?>/register.php" class="btn btn-primary btn-lg px-4">
        <i class="bi bi-person-plus me-2"></i>Cadastrar-se Grátis
      </a>
      <a href="<?= APP_URL ?>/login.php" class="btn btn-outline-primary btn-lg px-4">
        <i class="bi bi-box-arrow-in-right me-2"></i>Já tenho conta
      </a>
    </div>
  </div>
  <div class="col-lg-6 text-center">
    <div class="p-5 bg-primary-subtle rounded-4">
      <i class="bi bi-person-badge text-primary" style="font-size:7rem;"></i>
    </div>
  </div>
</div>

<hr class="my-5">

<!-- Recursos -->
<div class="text-center mb-5">
  <h2 class="fw-bold">Recursos do Sistema</h2>
  <p class="text-muted">Tudo que um perito judicial precisa para se destacar</p>
</div>

<div class="row g-4 mb-5">
  <?php
  $features = [
    ['bi-file-earmark-person', 'primary', 'Currículo Completo', 'Formação, experiências, publicações, laudos e muito mais.'],
    ['bi-shield-lock', 'success', 'Segurança Avançada', 'CSRF, XSS, SQL Injection, bcrypt, AES-256, rate limiting.'],
    ['bi-globe', 'info', 'Perfil Público', 'Compartilhe seu currículo com link exclusivo e profissional.'],
    ['bi-search', 'warning', 'Áreas de Atuação', 'Indexe suas especialidades periciais e seja encontrado.'],
    ['bi-file-earmark-text', 'danger', 'Laudos e Perícias', 'Registre suas perícias com controle de confidencialidade.'],
    ['bi-award', 'secondary', 'Publicações', 'Artigos, livros, relatórios e produção científica.'],
  ];
  foreach ($features as [$icon, $color, $title, $desc]): ?>
  <div class="col-md-4">
    <div class="card h-100 border-0 shadow-sm text-center p-3">
      <div class="card-body">
        <div class="bg-<?= $color ?>-subtle rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
             style="width:64px;height:64px;">
          <i class="bi <?= $icon ?> text-<?= $color ?> fs-3"></i>
        </div>
        <h5 class="fw-bold"><?= $title ?></h5>
        <p class="text-muted small mb-0"><?= $desc ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Segurança LGPD -->
<div class="card bg-dark text-light border-0 rounded-4 p-4 mb-5">
  <div class="row align-items-center">
    <div class="col-auto">
      <i class="bi bi-shield-check text-success" style="font-size:3rem;"></i>
    </div>
    <div class="col">
      <h5 class="mb-1 fw-bold">Conformidade com a LGPD</h5>
      <p class="mb-0 text-muted small">
        Seus dados pessoais são protegidos conforme a Lei Geral de Proteção de Dados (Lei 13.709/2018).
        Senhas com bcrypt, dados sensíveis criptografados com AES-256-GCM, logs de auditoria completos.
      </p>
    </div>
    <div class="col-auto">
      <a href="<?= APP_URL ?>/register.php" class="btn btn-success">
        <i class="bi bi-arrow-right me-1"></i>Começar agora
      </a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
