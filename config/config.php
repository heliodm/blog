<?php
/**
 * Configurações gerais do sistema
 * SISTEMA DE CURRÍCULOS - PERITOS JUDICIAIS
 */

// Ambiente: 'development' | 'production'
define('APP_ENV', 'development');

// Informações da aplicação
define('APP_NAME', 'PeritoCurrículo');
define('APP_TAGLINE', 'Sistema de Currículos para Peritos Judiciais');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/blog');      // Sem barra final
define('APP_ROOT', dirname(__DIR__));

// Segurança de sessão
define('SESSION_NAME', 'PERITO_SESS');
define('SESSION_LIFETIME', 7200);               // 2 horas
define('SESSION_SECURE', false);                // true em produção (HTTPS)
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Strict');

// Proteção brute-force
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 30);

// Tamanho máximo de upload (em bytes)
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024);    // 2 MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('UPLOAD_DIR', APP_ROOT . '/uploads/');

// CSRF
define('CSRF_TOKEN_LENGTH', 32);
define('CSRF_TOKEN_TTL', 3600);

// Criptografia para dados sensíveis (CPF, etc.)
// ALTERE ESTA CHAVE EM PRODUÇÃO e guarde em variável de ambiente!
define('ENCRYPT_KEY', 'mude-esta-chave-em-producao-32ch');

// Configuração de e-mail (SMTP)
define('MAIL_HOST', 'smtp.exemplo.com.br');
define('MAIL_PORT', 587);
define('MAIL_USER', 'noreply@peritos.local');
define('MAIL_PASS', 'senha-email');
define('MAIL_FROM', 'noreply@peritos.local');
define('MAIL_FROM_NAME', APP_NAME);

// Exibição de erros (desabilitar em produção)
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
    ini_set('log_errors', 1);
    ini_set('error_log', APP_ROOT . '/logs/php_errors.log');
}
