<?php
/**
 * API de Usuário
 * Endpoints para usuários logados
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config_db.php';
require_once 'auth.php';

// Verificar autenticação
$auth = requireAuth();

// Obter dados da requisição
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? $input['action'] ?? 'profile';

switch ($action) {
    case 'profile':
        getProfile($auth);
        break;
    case 'update_profile':
        updateProfile($input, $auth);
        break;
    case 'update_playlist':
        updatePlaylist($input, $auth);
        break;
    case 'change_password':
        changePassword($input, $auth);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Ação inválida']);
}

/**
 * Obter perfil do usuário
 */
function getProfile($auth) {
    $pdo = getDBConnection();
    
    if ($auth['type'] === 'admin') {
        $stmt = $pdo->prepare("SELECT id, username, email, created_at FROM admins WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, whatsapp, playlist_url, playlist_username, playlist_password, created_at FROM users WHERE id = ?");
    }
    
    $stmt->execute([$auth['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'Usuário não encontrado']);
        return;
    }
    
    $user['type'] = $auth['type'];
    
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
}

/**
 * Atualizar perfil
 */
function updateProfile($input, $auth) {
    if ($auth['type'] !== 'user') {
        http_response_code(403);
        echo json_encode(['error' => 'Apenas usuários podem atualizar perfil']);
        return;
    }
    
    $pdo = getDBConnection();
    
    $fields = [];
    $values = [];
    
    if (isset($input['whatsapp'])) {
        $whatsapp = preg_replace('/[^0-9]/', '', $input['whatsapp']);
        
        // Verificar se WhatsApp já existe (outro usuário)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE whatsapp = ? AND id != ?");
        $stmt->execute([$whatsapp, $auth['user_id']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => 'Este WhatsApp já está cadastrado por outro usuário']);
            return;
        }
        
        $fields[] = "whatsapp = ?";
        $values[] = $whatsapp;
    }
    
    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nenhum campo para atualizar']);
        return;
    }
    
    $values[] = $auth['user_id'];
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        echo json_encode([
            'success' => true,
            'message' => 'Perfil atualizado com sucesso'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar perfil']);
    }
}

/**
 * Atualizar playlist
 */
function updatePlaylist($input, $auth) {
    if ($auth['type'] !== 'user') {
        http_response_code(403);
        echo json_encode(['error' => 'Apenas usuários podem atualizar playlist']);
        return;
    }
    
    $playlist_url = trim($input['playlist_url'] ?? '');
    
    // Extrair credenciais do URL M3U
    $playlist_username = '';
    $playlist_password = '';
    
    if (!empty($playlist_url)) {
        if (preg_match('/username=([^&]+)/', $playlist_url, $matches)) {
            $playlist_username = urldecode($matches[1]);
        }
        if (preg_match('/password=([^&]+)/', $playlist_url, $matches)) {
            $playlist_password = urldecode($matches[1]);
        }
    }
    
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET playlist_url = ?, playlist_username = ?, playlist_password = ? WHERE id = ?");
        $stmt->execute([$playlist_url, $playlist_username, $playlist_password, $auth['user_id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Playlist atualizada com sucesso',
            'playlist' => [
                'url' => $playlist_url,
                'username' => $playlist_username,
                'password' => $playlist_password
            ]
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar playlist']);
    }
}

/**
 * Alterar senha do usuário
 */
function changePassword($input, $auth) {
    $currentPassword = $input['current_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword)) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha atual e nova senha são obrigatórias']);
        return;
    }
    
    if (strlen($newPassword) < 4) {
        http_response_code(400);
        echo json_encode(['error' => 'Nova senha deve ter pelo menos 4 caracteres']);
        return;
    }
    
    $pdo = getDBConnection();
    $table = $auth['type'] === 'admin' ? 'admins' : 'users';
    
    // Verificar senha atual
    $stmt = $pdo->prepare("SELECT password FROM $table WHERE id = ?");
    $stmt->execute([$auth['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha atual incorreta']);
        return;
    }
    
    // Atualizar senha
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE $table SET password = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $auth['user_id']]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Senha alterada com sucesso'
    ]);
}
?>


/**
 * API de Usuário
 * Endpoints para usuários logados
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config_db.php';
require_once 'auth.php';

// Verificar autenticação
$auth = requireAuth();

// Obter dados da requisição
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? $input['action'] ?? 'profile';

switch ($action) {
    case 'profile':
        getProfile($auth);
        break;
    case 'update_profile':
        updateProfile($input, $auth);
        break;
    case 'update_playlist':
        updatePlaylist($input, $auth);
        break;
    case 'change_password':
        changePassword($input, $auth);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Ação inválida']);
}

/**
 * Obter perfil do usuário
 */
function getProfile($auth) {
    $pdo = getDBConnection();
    
    if ($auth['type'] === 'admin') {
        $stmt = $pdo->prepare("SELECT id, username, email, created_at FROM admins WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, whatsapp, playlist_url, playlist_username, playlist_password, created_at FROM users WHERE id = ?");
    }
    
    $stmt->execute([$auth['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'Usuário não encontrado']);
        return;
    }
    
    $user['type'] = $auth['type'];
    
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
}

/**
 * Atualizar perfil
 */
function updateProfile($input, $auth) {
    if ($auth['type'] !== 'user') {
        http_response_code(403);
        echo json_encode(['error' => 'Apenas usuários podem atualizar perfil']);
        return;
    }
    
    $pdo = getDBConnection();
    
    $fields = [];
    $values = [];
    
    if (isset($input['whatsapp'])) {
        $whatsapp = preg_replace('/[^0-9]/', '', $input['whatsapp']);
        
        // Verificar se WhatsApp já existe (outro usuário)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE whatsapp = ? AND id != ?");
        $stmt->execute([$whatsapp, $auth['user_id']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => 'Este WhatsApp já está cadastrado por outro usuário']);
            return;
        }
        
        $fields[] = "whatsapp = ?";
        $values[] = $whatsapp;
    }
    
    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nenhum campo para atualizar']);
        return;
    }
    
    $values[] = $auth['user_id'];
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        echo json_encode([
            'success' => true,
            'message' => 'Perfil atualizado com sucesso'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar perfil']);
    }
}

/**
 * Atualizar playlist
 */
function updatePlaylist($input, $auth) {
    if ($auth['type'] !== 'user') {
        http_response_code(403);
        echo json_encode(['error' => 'Apenas usuários podem atualizar playlist']);
        return;
    }
    
    $playlist_url = trim($input['playlist_url'] ?? '');
    
    // Extrair credenciais do URL M3U
    $playlist_username = '';
    $playlist_password = '';
    
    if (!empty($playlist_url)) {
        if (preg_match('/username=([^&]+)/', $playlist_url, $matches)) {
            $playlist_username = urldecode($matches[1]);
        }
        if (preg_match('/password=([^&]+)/', $playlist_url, $matches)) {
            $playlist_password = urldecode($matches[1]);
        }
    }
    
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET playlist_url = ?, playlist_username = ?, playlist_password = ? WHERE id = ?");
        $stmt->execute([$playlist_url, $playlist_username, $playlist_password, $auth['user_id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Playlist atualizada com sucesso',
            'playlist' => [
                'url' => $playlist_url,
                'username' => $playlist_username,
                'password' => $playlist_password
            ]
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar playlist']);
    }
}

/**
 * Alterar senha do usuário
 */
function changePassword($input, $auth) {
    $currentPassword = $input['current_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword)) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha atual e nova senha são obrigatórias']);
        return;
    }
    
    if (strlen($newPassword) < 4) {
        http_response_code(400);
        echo json_encode(['error' => 'Nova senha deve ter pelo menos 4 caracteres']);
        return;
    }
    
    $pdo = getDBConnection();
    $table = $auth['type'] === 'admin' ? 'admins' : 'users';
    
    // Verificar senha atual
    $stmt = $pdo->prepare("SELECT password FROM $table WHERE id = ?");
    $stmt->execute([$auth['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha atual incorreta']);
        return;
    }
    
    // Atualizar senha
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE $table SET password = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $auth['user_id']]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Senha alterada com sucesso'
    ]);
}
?>

