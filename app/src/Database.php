<?php
/**
 * Conexão Singleton com PDO
 */

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $config = require dirname(__DIR__) . '/config/database.php';

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['charset']
            );

            try {
                self::$instance = new PDO(
                    $dsn,
                    $config['username'],
                    $config['password'],
                    $config['options']
                );
            } catch (PDOException $e) {
                // Se a base de dados ainda não foi criada, redirecionar para o assistente setup.php
                if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
                    if (basename($_SERVER['PHP_SELF']) !== 'setup.php') {
                        header('Location: ' . BASE_URL . '/setup.php');
                        exit;
                    }
                }
                throw new Exception("Falha na ligação à Base de Dados: " . $e->getMessage(), (int)$e->getCode());
            }
        }
        return self::$instance;
    }
}

