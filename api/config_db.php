<?php
/**
 * Configuração do Banco de Dados
 */

// Carregar credenciais protegidas
require_once __DIR__ . '/credentials.php';

// Configurações de banco de dados adicionais (se houver)
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

// Configurações de sessão
if (!defined('SESSION_LIFETIME')) {
    define('SESSION_LIFETIME', 86400 * 7); // 7 dias em segundos
}

/**
 * Conexão PDO com o banco de dados
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            // Em produção, não mostrar detalhes do erro
            die(json_encode(['error' => 'Erro de conexão com o banco de dados']));
        }
    }
    
    return $pdo;
}

/**
 * Verifica se as tabelas existem
 */
function checkTablesExist() {
    $pdo = getDBConnection();
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}
?>