<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$pdo    = Database::getInstance();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = sanitize_string($_POST['action'] ?? '', 20);

    if ($action === 'update_name') {
        $nome = sanitize_string($_POST['nome'] ?? '', 120);
        if (mb_strlen($nome) < 3) {
            $errors[] = 'Nome deve ter pelo menos 3 caracteres.';
        } else {
            $pdo->prepare('UPDATE usuarios SET nome = ? WHERE id = ?')->execute([$nome, $userId]);
            $_SESSION['user_nome'] = $nome;
            flash('success', 'Nome atualizado.');
        }
    }

    if ($action === 'update_password') {
        $atual   = $_POST['senha_atual'] ?? '';
        $nova    = $_POST['nova_senha'] ?? '';
        $confirm = $_POST['confirmar_senha'] ?? '';

        $user = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
        $user->execute([$userId]);
        $user = $user->fetch();

        if (!password_verify($atual, $user['senha_hash'])) {
            $errors[] = 'Senha atual incorreta.';
        } elseif ($nova !== $confirm) {
            $errors[] = 'As novas senhas não coincidem.';
        } else {
            $pwErrors = validate_password($nova);
            if (!empty($pwErrors)) {
                $errors = array_merge($errors, $pwErrors);
            } else {
                $hash = password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]);
                $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([$hash, $userId]);
                log_event($userId, 'senha_alterada', 'Senha alterada pelo usuário');
                flash('success', 'Senha alterada com sucesso.');
            }
        }
    }

    if (empty($errors)) {
        redirect('profile.php');
    } else {
        flash('danger', implode(' ', $errors));
    }
}

$user = $pdo->prepare('SELECT nome, email, criado_em, ultimo_login, ip_ultimo_login FROM usuarios WHERE id = ?');
$user->execute([$userId]);
$user = $user->fetch();

$logs = Database::query(
    'SELECT acao, descricao, ip, criado_em FROM log_acesso WHERE usuario_id = ? ORDER BY criado_em DESC LIMIT 10',
    [$userId]
)->fetchAll();

$pageTitle = 'Minha Conta';
include __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
  <!-- Informações da conta -->
  <div class="col-md-6">
    <div class="card shadow-sm border-0">
      <div class="card-header bg-primary text-white fw-bold">
        <i class="bi bi-person-gear me-2"></i>Informações da Conta
      </div>
      <div class="card-body">
        <?php render_flash(); ?>

        <form method="post" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_name">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nome completo</label>
            <input type="text" name="nome" class="form-control"
                   value="<?= e($user['nome']) ?>" required minlength="3" maxlength="120">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">E-mail</label>
            <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled readonly>
            <div class="form-text">O e-mail não pode ser alterado.</div>
          </div>
          <div class="mb-3">
            <small class="text-muted">
              <i class="bi bi-calendar me-1"></i>Cadastrado em: <?= format_date($user['criado_em'], 'd/m/Y') ?><br>
              <i class="bi bi-clock me-1"></i>Último acesso: <?= format_date($user['ultimo_login'], 'd/m/Y H:i') ?>
              <?= $user['ip_ultimo_login'] ? '— IP: ' . e($user['ip_ultimo_login']) : '' ?>
            </small>
          </div>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-floppy me-1"></i>Salvar Nome
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Alterar senha -->
  <div class="col-md-6">
    <div class="card shadow-sm border-0">
      <div class="card-header bg-warning text-dark fw-bold">
        <i class="bi bi-key me-2"></i>Alterar Senha
      </div>
      <div class="card-body">
        <form method="post" novalidate autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_password">
          <div class="mb-3">
            <label class="form-label fw-semibold">Senha atual</label>
            <input type="password" name="senha_atual" class="form-control" required maxlength="128">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nova senha</label>
            <input type="password" name="nova_senha" class="form-control" required minlength="8" maxlength="128"
                   oninput="checkPasswordStrength(this.value)">
            <div id="pwStrength" class="mt-1"></div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Confirmar nova senha</label>
            <input type="password" name="confirmar_senha" class="form-control" required minlength="8" maxlength="128">
          </div>
          <button type="submit" class="btn btn-warning text-dark">
            <i class="bi bi-shield-lock me-1"></i>Alterar Senha
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Log de acesso -->
  <div class="col-12">
    <div class="card shadow-sm border-0">
      <div class="card-header bg-dark text-white fw-bold">
        <i class="bi bi-clock-history me-2"></i>Histórico de Atividades (últimas 10)
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Ação</th>
                <th>Descrição</th>
                <th>IP</th>
                <th>Data/Hora</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $log): ?>
              <tr>
                <td><span class="badge bg-secondary"><?= e($log['acao']) ?></span></td>
                <td><?= e($log['descricao']) ?></td>
                <td><?= e($log['ip']) ?></td>
                <td><?= format_date($log['criado_em'], 'd/m/Y H:i:s') ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($logs)): ?>
              <tr><td colspan="4" class="text-center text-muted py-3">Nenhuma atividade registrada.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
