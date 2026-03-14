<?php
/**
 * Funções de autenticação e controle de sessão
 */

if (!defined('APP_ROOT')) {
    die('Acesso direto negado.');
}

require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/includes/security.php';

// ============================================================
// INICIALIZAÇÃO SEGURA DA SESSÃO
// ============================================================
function session_start_secure(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $cookieParams = [
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => SESSION_SECURE,
            'httponly' => SESSION_HTTPONLY,
            'samesite' => SESSION_SAMESITE,
        ];
        session_set_cookie_params($cookieParams);
        session_name(SESSION_NAME);
        session_start();

        // Regenera ID a cada 30 min para prevenir fixação de sessão
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
        } elseif (time() - $_SESSION['_created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_created'] = time();
        }

        // Validação de User-Agent (detecção de sequestro de sessão)
        $ua_hash = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (!isset($_SESSION['_ua_hash'])) {
            $_SESSION['_ua_hash'] = $ua_hash;
        } elseif ($_SESSION['_ua_hash'] !== $ua_hash) {
            session_destroy();
            session_start();
        }
    }
}

// ============================================================
// AUTENTICAÇÃO
// ============================================================

function auth_login(string $email, string $password): array
{
    $email = sanitize_email($email);

    if (!validate_email($email)) {
        return ['success' => false, 'message' => 'E-mail inválido.'];
    }

    $pdo = Database::getInstance();

    // Busca usuário
    $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash, perfil, ativo, tentativas_login, bloqueado_ate
                           FROM usuarios WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Sem usuário: retorna erro genérico (não revelar se e-mail existe)
    if (!$user) {
        return ['success' => false, 'message' => 'Credenciais inválidas.'];
    }

    // Verifica bloqueio por brute-force
    if ($user['bloqueado_ate'] && new DateTime() < new DateTime($user['bloqueado_ate'])) {
        $minutos = ceil((strtotime($user['bloqueado_ate']) - time()) / 60);
        return ['success' => false, 'message' => "Conta temporariamente bloqueada. Tente novamente em {$minutos} minuto(s)."];
    }

    // Conta inativa
    if (!$user['ativo']) {
        return ['success' => false, 'message' => 'Conta não ativada. Verifique seu e-mail.'];
    }

    // Verifica senha
    if (!password_verify($password, $user['senha_hash'])) {
        // Incrementa tentativas
        $attempts = $user['tentativas_login'] + 1;
        $lockUntil = null;
        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', strtotime('+' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
            $attempts  = 0;
        }
        $pdo->prepare('UPDATE usuarios SET tentativas_login = ?, bloqueado_ate = ? WHERE id = ?')
            ->execute([$attempts, $lockUntil, $user['id']]);

        log_event($user['id'], 'login_falhou', 'Tentativa de login com senha incorreta');
        return ['success' => false, 'message' => 'Credenciais inválidas.'];
    }

    // Login bem-sucedido: zera tentativas, atualiza último login
    $pdo->prepare('UPDATE usuarios SET tentativas_login = 0, bloqueado_ate = NULL, ultimo_login = NOW(), ip_ultimo_login = ? WHERE id = ?')
        ->execute([ip_address(), $user['id']]);

    // Regenera ID de sessão (previne fixação)
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_nome']  = $user['nome'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_perfil']= $user['perfil'];
    $_SESSION['_created']   = time();
    $_SESSION['_ua_hash']   = md5($_SERVER['HTTP_USER_AGENT'] ?? '');

    // Atualiza hash de senha se necessário (rehash)
    if (password_needs_rehash($user['senha_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
        $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
    }

    log_event($user['id'], 'login', 'Login realizado com sucesso');

    return ['success' => true, 'user' => $user];
}

function auth_logout(): void
{
    log_event($_SESSION['user_id'] ?? null, 'logout', 'Sessão encerrada');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool
{
    return !empty($_SESSION['user_perfil']) && $_SESSION['user_perfil'] === 'admin';
}

/** Exige login ou redireciona */
function require_login(string $redirect = 'login.php'): void
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect($redirect);
    }
}

/** Exige perfil admin ou redireciona */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        include APP_ROOT . '/includes/error403.php';
        exit;
    }
}

// ============================================================
// REGISTRO
// ============================================================

function auth_register(string $nome, string $email, string $password, string $passwordConfirm): array
{
    $nome  = sanitize_string($nome, 120);
    $email = sanitize_email($email);

    $errors = [];

    if (mb_strlen($nome) < 3) {
        $errors[] = 'Nome deve ter pelo menos 3 caracteres.';
    }
    if (!validate_email($email)) {
        $errors[] = 'E-mail inválido.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'As senhas não coincidem.';
    }
    $pwErrors = validate_password($password);
    $errors   = array_merge($errors, $pwErrors);

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    $pdo = Database::getInstance();

    // E-mail único
    $check = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        return ['success' => false, 'errors' => ['Este e-mail já está cadastrado.']];
    }

    $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $token = bin2hex(random_bytes(32));

    $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, ativo, token_ativacao) VALUES (?, ?, ?, 1, ?)')
        ->execute([$nome, $email, $hash, $token]);

    $userId = (int) $pdo->lastInsertId();

    // Cria currículo inicial
    $slug = generate_slug($nome);
    $pdo->prepare('INSERT INTO curriculos (usuario_id, slug) VALUES (?, ?)')->execute([$userId, $slug]);

    log_event($userId, 'registro', 'Nova conta criada');

    return ['success' => true, 'user_id' => $userId, 'token' => $token];
}

// ============================================================
// AUDITORIA
// ============================================================

function log_event(?int $userId, string $acao, string $descricao = ''): void
{
    try {
        Database::query(
            'INSERT INTO log_acesso (usuario_id, acao, descricao, ip, user_agent) VALUES (?, ?, ?, ?, ?)',
            [
                $userId,
                $acao,
                mb_substr($descricao, 0, 500),
                ip_address(),
                mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]
        );
    } catch (Throwable) {
        // Não interrompe o fluxo por falha de log
    }
}
