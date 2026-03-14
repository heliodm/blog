<?php
/**
 * Conexão PDO com segurança avançada
 */

if (!defined('APP_ROOT')) {
    die('Acesso direto negado.');
}

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $host    = getenv('DB_HOST')    ?: 'localhost';
            $dbname  = getenv('DB_NAME')    ?: 'peritos_judiciais';
            $user    = getenv('DB_USER')    ?: 'root';
            $pass    = getenv('DB_PASS')    ?: '';
            $charset = 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,       // Prepared statements reais
                PDO::ATTR_PERSISTENT         => false,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci,
                                                     time_zone = '+00:00',
                                                     sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'",
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                // Nunca expor detalhes de conexão
                error_log('DB Connection failed: ' . $e->getMessage());
                http_response_code(500);
                die('Serviço temporariamente indisponível. Tente novamente mais tarde.');
            }
        }

        return self::$instance;
    }

    /** Atalho para preparar e executar queries */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
