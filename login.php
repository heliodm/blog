<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Já autenticado → redireciona
if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit('login', 10, 60)) {
        $errors[] = 'Muitas tentativas. Aguarde 1 minuto.';
    } else {
        $email    = sanitize_email($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $result = auth_login($email, $password);

        if ($result['success']) {
            $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/dashboard.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}

$pageTitle = 'Entrar';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-5 col-lg-4">

    <div class="card shadow border-0 rounded-3">
      <div class="card-body p-4">
        <div class="text-center mb-4">
          <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
               style="width:60px;height:60px;">
            <i class="bi bi-shield-lock text-white fs-3"></i>
          </div>
          <h4 class="fw-bold">Acesso ao Sistema</h4>
          <p class="text-muted small">Peritos Judiciais</p>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger py-2">
            <?php foreach ($errors as $err): ?>
              <div><i class="bi bi-exclamation-triangle me-1"></i><?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php render_flash(); ?>

        <form method="post" action="" novalidate autocomplete="off">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label for="email" class="form-label fw-semibold">E-mail</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-envelope"></i></span>
              <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="<?= e($_POST['email'] ?? '') ?>"
                required
                autocomplete="username"
                placeholder="seu@email.com"
                maxlength="180"
              >
            </div>
          </div>

          <div class="mb-3">
            <label for="password" class="form-label fw-semibold">Senha</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                maxlength="128"
              >
              <button class="btn btn-outline-secondary" type="button" id="togglePwd" title="Mostrar/ocultar senha">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="d-grid mt-4">
            <button type="submit" class="btn btn-primary btn-lg">
              <i class="bi bi-box-arrow-in-right me-2"></i>Entrar
            </button>
          </div>
        </form>

        <hr class="my-3">

        <div class="text-center">
          <small>
            Não tem conta?
            <a href="<?= APP_URL ?>/register.php" class="text-primary fw-semibold">Cadastre-se</a>
          </small>
        </div>
      </div>
    </div>

    <!-- Aviso de segurança -->
    <div class="text-center mt-3">
      <small class="text-muted">
        <i class="bi bi-lock-fill me-1"></i>
        Conexão protegida &mdash; Dados criptografados
      </small>
    </div>

  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
