<?php
/**
 * API de Registro de Usuários
 * Permite auto-cadastro de usuários
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido']);
    exit();
}

require_once 'config_db.php';

// Obter dados da requisição
$input = json_decode(file_get_contents('php://input'), true);

$username = trim($input['username'] ?? '');
$whatsapp = trim($input['whatsapp'] ?? '');
$password = $input['password'] ?? '';
$playlist_url = trim($input['playlist_url'] ?? '');

// Validações
$errors = [];

if (empty($username)) {
    $errors[] = 'Nome de usuário é obrigatório';
} elseif (strlen($username) < 3) {
    $errors[] = 'Nome de usuário deve ter pelo menos 3 caracteres';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $errors[] = 'Nome de usuário deve conter apenas letras, números e underscore';
}

if (empty($whatsapp)) {
    $errors[] = 'WhatsApp é obrigatório';
} elseif (!preg_match('/^[0-9]{10,15}$/', preg_replace('/[^0-9]/', '', $whatsapp))) {
    $errors[] = 'WhatsApp inválido';
}

if (empty($password)) {
    $errors[] = 'Senha é obrigatória';
} elseif (strlen($password) < 4) {
    $errors[] = 'Senha deve ter pelo menos 4 caracteres';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['error' => 'Erros de validação', 'errors' => $errors]);
    exit();
}

// Limpar WhatsApp (manter apenas números)
$whatsapp = preg_replace('/[^0-9]/', '', $whatsapp);

$pdo = getDBConnection();

// Verificar se usuário já existe
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Nome de usuário já está em uso']);
    exit();
}

// Verificar se WhatsApp já existe
$stmt = $pdo->prepare("SELECT id FROM users WHERE whatsapp = ?");
$stmt->execute([$whatsapp]);
if ($stmt->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Este WhatsApp já está cadastrado']);
    exit();
}

// Extrair usuário e senha da playlist M3U (se fornecida)
$playlist_username = '';
$playlist_password = '';

if (!empty($playlist_url)) {
    // Tentar extrair credenciais do URL M3U
    if (preg_match('/username=([^&]+)/', $playlist_url, $matches)) {
        $playlist_username = urldecode($matches[1]);
    }
    if (preg_match('/password=([^&]+)/', $playlist_url, $matches)) {
        $playlist_password = urldecode($matches[1]);
    }
}

// Criar usuário
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (username, whatsapp, password, playlist_url, playlist_username, playlist_password) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$username, $whatsapp, $hashedPassword, $playlist_url, $playlist_username, $playlist_password]);
    $newId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Conta criada com sucesso! Você já pode fazer login.',
        'user_id' => $newId
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao criar conta', 'details' => $e->getMessage()]);
}
?>