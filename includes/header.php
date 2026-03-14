<?php
/** @var string $pageTitle */
$pageTitle = isset($pageTitle) ? e($pageTitle) . ' | ' . APP_NAME : APP_NAME;
$nonce = csp_nonce();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $pageTitle ?></title>
  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" nonce="<?= $nonce ?>">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" nonce="<?= $nonce ?>">
  <!-- Estilo próprio -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css" nonce="<?= $nonce ?>">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= APP_URL ?>/">
      <i class="bi bi-person-badge me-2"></i><?= APP_NAME ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
        <?php if (is_logged_in()): ?>
          <li class="nav-item">
            <a class="nav-link<?= active_nav('dashboard.php') ?>" href="<?= APP_URL ?>/dashboard.php">
              <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link<?= active_nav('curriculum.php') ?>" href="<?= APP_URL ?>/curriculum.php">
              <i class="bi bi-file-person me-1"></i>Currículo
            </a>
          </li>
          <?php if (is_admin()): ?>
          <li class="nav-item">
            <a class="nav-link<?= active_nav('index.php') ?>" href="<?= APP_URL ?>/admin/">
              <i class="bi bi-shield-lock me-1"></i>Admin
            </a>
          </li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle me-1"></i><?= e($_SESSION['user_nome'] ?? '') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= APP_URL ?>/profile.php"><i class="bi bi-gear me-2"></i>Minha Conta</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form action="<?= APP_URL ?>/logout.php" method="post" class="px-3">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>Sair
                  </button>
                </form>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link btn btn-outline-light btn-sm px-3<?= active_nav('login.php') ?>" href="<?= APP_URL ?>/login.php">
              <i class="bi bi-box-arrow-in-right me-1"></i>Entrar
            </a>
          </li>
          <li class="nav-item ms-1">
            <a class="nav-link btn btn-light btn-sm px-3 text-primary fw-semibold" href="<?= APP_URL ?>/register.php">
              <i class="bi bi-person-plus me-1"></i>Cadastrar
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Conteúdo principal -->
<main class="py-4">
  <div class="container">
