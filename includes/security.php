<?php
/**
 * Funções de segurança centralizadas
 * XSS, CSRF, Sanitização, Headers HTTP, Rate Limiting
 */

if (!defined('APP_ROOT')) {
    die('Acesso direto negado.');
}

// ============================================================
// CABEÇALHOS DE SEGURANÇA HTTP
// ============================================================
function set_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: "
        . "default-src 'self'; "
        . "script-src 'self' 'nonce-" . csp_nonce() . "' https://cdn.jsdelivr.net; "
        . "style-src 'self' 'nonce-" . csp_nonce() . "' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; "
        . "img-src 'self' data: https:; "
        . "connect-src 'self'; "
        . "frame-ancestors 'self';"
    );
    if (SESSION_SECURE) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
}

/** Retorna/gera nonce CSP para a requisição atual */
function csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }
    return $nonce;
}

// ============================================================
// CSRF
// ============================================================
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_exp']) || time() > $_SESSION['csrf_token_exp']) {
        $_SESSION['csrf_token']     = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
        $_SESSION['csrf_token_exp'] = time() + CSRF_TOKEN_TTL;
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (
        empty($token)
        || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $token)
        || (isset($_SESSION['csrf_token_exp']) && time() > $_SESSION['csrf_token_exp'])
    ) {
        http_response_code(403);
        die('Requisição inválida. Token CSRF expirado ou ausente.');
    }
    // Rotaciona token após uso
    unset($_SESSION['csrf_token'], $_SESSION['csrf_token_exp']);
}

// ============================================================
// SANITIZAÇÃO & VALIDAÇÃO
// ============================================================

/** Escapa saída HTML para prevenir XSS */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Sanitiza string de entrada */
function sanitize_string(string $value, int $maxLen = 255): string
{
    $value = trim($value);
    $value = strip_tags($value);
    $value = mb_substr($value, 0, $maxLen, 'UTF-8');
    return $value;
}

/** Sanitiza e-mail */
function sanitize_email(string $email): string
{
    return filter_var(trim(mb_strtolower($email)), FILTER_SANITIZE_EMAIL);
}

/** Valida e-mail */
function validate_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/** Valida CPF */
function validate_cpf(string $cpf): bool
{
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11 || preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $sum = 0;
        for ($i = 0; $i < $t; $i++) {
            $sum += $cpf[$i] * ($t + 1 - $i);
        }
        $digit = ((10 * $sum) % 11) % 10;
        if ($cpf[$t] != $digit) {
            return false;
        }
    }
    return true;
}

/** Valida força de senha */
function validate_password(string $password): array
{
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = 'A senha deve ter pelo menos 8 caracteres.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'A senha deve conter pelo menos uma letra maiúscula.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'A senha deve conter pelo menos uma letra minúscula.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'A senha deve conter pelo menos um número.';
    }
    if (!preg_match('/[\W_]/', $password)) {
        $errors[] = 'A senha deve conter pelo menos um caractere especial.';
    }
    return $errors;
}

// ============================================================
// CRIPTOGRAFIA DE DADOS SENSÍVEIS (AES-256-GCM)
// ============================================================

function encrypt_data(string $plaintext): string
{
    $key   = hash('sha256', ENCRYPT_KEY, true);
    $iv    = random_bytes(12);
    $tag   = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        throw new RuntimeException('Falha na criptografia.');
    }
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_data(string $encrypted): string
{
    $key  = hash('sha256', ENCRYPT_KEY, true);
    $data = base64_decode($encrypted);
    $iv   = substr($data, 0, 12);
    $tag  = substr($data, 12, 16);
    $cipher = substr($data, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) {
        throw new RuntimeException('Falha na descriptografia.');
    }
    return $plain;
}

// ============================================================
// RATE LIMITING (baseado em sessão; use Redis em produção)
// ============================================================

function rate_limit(string $action, int $maxAttempts = 10, int $decaySeconds = 60): bool
{
    $key = 'rl_' . $action . '_' . (ip_address());
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'reset' => time() + $decaySeconds];
    }
    if (time() > $_SESSION[$key]['reset']) {
        $_SESSION[$key] = ['count' => 0, 'reset' => time() + $decaySeconds];
    }
    $_SESSION[$key]['count']++;
    return $_SESSION[$key]['count'] <= $maxAttempts;
}

// ============================================================
// UTILITÁRIOS
// ============================================================

/** Obtém IP real do cliente com proteção */
function ip_address(): string
{
    // Confia apenas em cabeçalhos de proxy confiáveis se configurado
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Gera slug único */
function generate_slug(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', trim($text));
    return $text . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

/** Redireciona com segurança (apenas URLs internas) */
function redirect(string $path): never
{
    // Permite apenas caminhos relativos
    if (preg_match('/^https?:\/\//', $path)) {
        $path = '/';
    }
    header('Location: ' . APP_URL . '/' . ltrim($path, '/'));
    exit;
}

/** Formata data pt-BR */
function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if (empty($date)) return '';
    $dt = new DateTime($date);
    return $dt->format($format);
}

/** Máscara CPF para exibição */
function mask_cpf(string $cpf): string
{
    $cpf = preg_replace('/\D/', '', $cpf);
    return substr($cpf, 0, 3) . '.***.***-' . substr($cpf, -2);
}
