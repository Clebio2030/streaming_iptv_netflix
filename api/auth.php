<?php
/**
 * API de Autenticação
 * Endpoints: login, logout, verificar token
 */

// Configurações de cabeçalho
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config_db.php';

// Lógica de roteamento - SÓ EXECUTA SE O ARQUIVO FOR CHAMADO DIRETAMENTE
if (basename($_SERVER['SCRIPT_FILENAME']) == basename(__FILE__)) {
    // Obter dados da requisição
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $_GET['action'] ?? $input['action'] ?? '';

    switch ($action) {
        case 'login':
            handleLogin($input);
            break;
        case 'login_admin':
            handleAdminLogin($input);
            break;
        case 'verify':
            verifyToken();
            break;
        case 'logout':
            handleLogout();
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Ação inválida']);
    }
}

/**
 * Login de usuário comum
 */
function handleLogin($input) {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Usuário e senha são obrigatórios']);
        return;
    }
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuário ou senha inválidos']);
        return;
    }
    
    // Gerar token
    $token = generateToken($user['id'], 'user');
    
    echo json_encode([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'whatsapp' => $user['whatsapp'],
            'playlist_url' => $user['playlist_url'],
            'playlist_username' => $user['playlist_username'],
            'playlist_password' => $user['playlist_password'],
            'type' => 'user'
        ]
    ]);
}

/**
 * Login de administrador
 */
function handleAdminLogin($input) {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Usuário e senha são obrigatórios']);
        return;
    }
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if (!$admin || !password_verify($password, $admin['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuário ou senha inválidos']);
        return;
    }
    
    // Gerar token
    $token = generateToken($admin['id'], 'admin');
    
    echo json_encode([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $admin['id'],
            'username' => $admin['username'],
            'email' => $admin['email'],
            'type' => 'admin'
        ]
    ]);
}

/**
 * Verificar token
 */
function verifyToken() {
    $token = getBearerToken();
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Token não fornecido']);
        return;
    }
    
    $payload = validateToken($token);
    
    if (!$payload) {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido ou expirado']);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'user_id' => $payload['user_id'],
        'type' => $payload['type']
    ]);
}

/**
 * Logout
 */
function handleLogout() {
    // No sistema stateless com JWT, o logout é feito no cliente
    echo json_encode(['success' => true, 'message' => 'Logout realizado']);
}

/**
 * Gerar token JWT simples
 */
function generateToken($userId, $type) {
    $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    $payload = base64_encode(json_encode([
        'user_id' => $userId,
        'type' => $type,
        'exp' => time() + SESSION_LIFETIME,
        'iat' => time()
    ]));
    $signature = hash_hmac('sha256', "$header.$payload", JWT_SECRET);
    
    return "$header.$payload.$signature";
}

/**
 * Validar token JWT
 */
function validateToken($token) {
    $parts = explode('.', $token);
    
    if (count($parts) !== 3) {
        return false;
    }
    
    list($header, $payload, $signature) = $parts;
    
    // Verificar assinatura
    $validSignature = hash_hmac('sha256', "$header.$payload", JWT_SECRET);
    
    if (!hash_equals($validSignature, $signature)) {
        return false;
    }
    
    // Decodificar payload
    $data = json_decode(base64_decode($payload), true);
    
    // Verificar expiração
    if (!isset($data['exp']) || $data['exp'] < time()) {
        return false;
    }
    
    return $data;
}

/**
 * Obter token do header Authorization
 */
function getBearerToken() {
    $headers = getallheaders();
    
    if (isset($headers['Authorization'])) {
        if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
            return $matches[1];
        }
    }
    
    return null;
}

/**
 * Middleware para verificar autenticação
 */
function requireAuth($type = null) {
    $token = getBearerToken();
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Autenticação necessária']);
        exit();
    }
    
    $payload = validateToken($token);
    
    if (!$payload) {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido ou expirado']);
        exit();
    }
    
    if ($type && $payload['type'] !== $type) {
        http_response_code(403);
        echo json_encode(['error' => 'Acesso não autorizado']);
        exit();
    }
    
    return $payload;
}
?>