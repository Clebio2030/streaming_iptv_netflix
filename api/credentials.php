<?php
// Proteção contra acesso direto
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Acesso negado');
}

// Credenciais do Banco de Dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'stream');
define('DB_USER', 'stream');
define('DB_PASS', 'awDPR2httmEZddT7');

// Chave secreta para JWT
define('JWT_SECRET', '7d6f8a9c1b2e3d4f5a6b7c8d9e0f1a2b3c4d5e6f_secure_key_change_me');
?>
