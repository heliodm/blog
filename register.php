<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit('register', 5, 300)) {
        $errors[] = 'Muitas tentativas de cadastro. Aguarde 5 minutos.';
    } else {
        $nome    = sanitize_string($_POST['nome'] ?? '', 120);
        $email   = sanitize_email($_POST['email'] ?? '');
        $pw      = $_POST['password'] ?? '';
        $pwConf  = $_POST['password_confirm'] ?? '';
        $termos  = !empty($_POST['termos']);

        if (!$termos) {
            $errors[] = 'Você deve aceitar os Termos de Uso.';
        }

        if (empty($errors)) {
            $result = auth_register($nome, $email, $pw, $pwConf);
            if ($result['success']) {
                $success = true;
            } else {
                $errors = $result['errors'];
            }
        }
    }
}

$pageTitle = 'Cadastro';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-7 col-lg-6">

    <div class="card shadow border-0 rounded-3">
      <div class="card-body p-4">
        <div class="text-center mb-4">
          <div class="bg-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
               style="width:60px;height:60px;">
            <i class="bi bi-person-plus text-white fs-3"></i>
          </div>
          <h4 class="fw-bold">Criar Conta</h4>
          <p class="text-muted small">Cadastre-se como Perito Judicial</p>
        </div>

        <?php if ($success): ?>
          <div class="alert alert-success text-center">
            <i class="bi bi-check-circle-fill fs-3 d-block mb-2"></i>
            <strong>Cadastro realizado com sucesso!</strong><br>
            <small>Sua conta foi ativada. <a href="<?= APP_URL ?>/login.php">Clique aqui para entrar.</a></small>
          </div>
        <?php else: ?>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2">
              <?php foreach ($errors as $err): ?>
                <div><i class="bi bi-exclamation-triangle me-1"></i><?= e($err) ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" action="" novalidate autocomplete="off">
            <?= csrf_field() ?>

            <div class="mb-3">
              <label for="nome" class="form-label fw-semibold">Nome completo <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" id="nome" name="nome" class="form-control"
                       value="<?= e($_POST['nome'] ?? '') ?>"
                       required minlength="3" maxlength="120" placeholder="Seu nome completo">
              </div>
            </div>

            <div class="mb-3">
              <label for="email" class="form-label fw-semibold">E-mail <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($_POST['email'] ?? '') ?>"
                       required maxlength="180" placeholder="seu@email.com">
              </div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label fw-semibold">Senha <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password" class="form-control"
                       required minlength="8" maxlength="128" placeholder="Mínimo 8 caracteres"
                       oninput="checkPasswordStrength(this.value)">
                <button class="btn btn-outline-secondary" type="button" id="togglePwd"><i class="bi bi-eye"></i></button>
              </div>
              <div id="pwStrength" class="mt-1"></div>
              <div class="form-text">
                <i class="bi bi-info-circle me-1"></i>
                Mín. 8 caracteres, letra maiúscula, minúscula, número e símbolo.
              </div>
            </div>

            <div class="mb-3">
              <label for="password_confirm" class="form-label fw-semibold">Confirmar senha <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control"
                       required minlength="8" maxlength="128" placeholder="Repita a senha">
              </div>
            </div>

            <div class="mb-4 form-check">
              <input type="checkbox" id="termos" name="termos" class="form-check-input"
                     <?= !empty($_POST['termos']) ? 'checked' : '' ?> required>
              <label for="termos" class="form-check-label small">
                Concordo com os <a href="#" data-bs-toggle="modal" data-bs-target="#modalTermos">Termos de Uso</a>
                e a <a href="#" data-bs-toggle="modal" data-bs-target="#modalPrivacidade">Política de Privacidade</a>.
              </label>
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-success btn-lg">
                <i class="bi bi-person-check me-2"></i>Criar Conta
              </button>
            </div>
          </form>
        <?php endif; ?>

        <hr class="my-3">
        <div class="text-center">
          <small>Já tem conta? <a href="<?= APP_URL ?>/login.php" class="fw-semibold">Entrar</a></small>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Termos -->
<div class="modal fade" id="modalTermos" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Termos de Uso</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p>Ao utilizar o <?= APP_NAME ?>, o usuário concorda com as seguintes condições:</p>
        <ol>
          <li>As informações cadastradas são de responsabilidade exclusiva do usuário.</li>
          <li>É proibido o cadastro de informações falsas ou enganosas.</li>
          <li>O sistema não se responsabiliza pela veracidade das informações inseridas.</li>
          <li>Os dados serão tratados conforme a Lei Geral de Proteção de Dados (LGPD - Lei 13.709/2018).</li>
          <li>O usuário pode solicitar a exclusão de seus dados a qualquer momento.</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<!-- Modal Privacidade -->
<div class="modal fade" id="modalPrivacidade" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Política de Privacidade</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p><strong>Dados coletados:</strong> nome, e-mail, informações profissionais inseridas pelo usuário.</p>
        <p><strong>Finalidade:</strong> gerenciamento de perfil profissional de perito judicial.</p>
        <p><strong>Compartilhamento:</strong> dados não são vendidos ou compartilhados com terceiros.</p>
        <p><strong>LGPD:</strong> conforme a Lei 13.709/2018, o titular possui direito de acesso, correção e exclusão de seus dados.</p>
        <p><strong>Segurança:</strong> senhas são armazenadas com hash bcrypt; dados sensíveis com criptografia AES-256-GCM.</p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
