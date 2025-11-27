<?php
/**
 * API de Administração
 * Endpoints: CRUD de usuários
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config_db.php';
require_once 'auth.php';

// Verificar se é admin
$auth = requireAuth('admin');

// Obter dados da requisição
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? $input['action'] ?? '';

switch ($action) {
    case 'list_users':
        listUsers();
        break;
    case 'get_user':
        getUser($input);
        break;
    case 'create_user':
        createUser($input);
        break;
    case 'update_user':
        updateUser($input);
        break;
    case 'delete_user':
        deleteUser($input);
        break;
    case 'toggle_user':
        toggleUser($input);
        break;
    case 'stats':
        getStats();
        break;
    case 'change_password':
        changeAdminPassword($input, $auth);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Ação inválida']);
}

/**
 * Listar todos os usuários
 */
function listUsers() {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT id, username, whatsapp, playlist_url, playlist_username, active, created_at, updated_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'users' => $users,
        'total' => count($users)
    ]);
}

/**
 * Obter um usuário específico
 */
function getUser($input) {
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID do usuário é obrigatório']);
        return;
    }
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, whatsapp, playlist_url, playlist_username, playlist_password, active, created_at, updated_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'Usuário não encontrado']);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
}

/**
 * Criar novo usuário
 */
function createUser($input) {
    global $auth;
    
    $username = trim($input['username'] ?? '');
    $whatsapp = trim($input['whatsapp'] ?? '');
    $password = $input['password'] ?? '';
    $playlist_url = trim($input['playlist_url'] ?? '');
    $playlist_username = trim($input['playlist_username'] ?? '');
    $playlist_password = trim($input['playlist_password'] ?? '');
    
    // Validações
    if (empty($username)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nome de usuário é obrigatório']);
        return;
    }
    
    if (empty($whatsapp)) {
        http_response_code(400);
        echo json_encode(['error' => 'WhatsApp é obrigatório']);
        return;
    }
    
    if (empty($password) || strlen($password) < 4) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha deve ter pelo menos 4 caracteres']);
        return;
    }
    
    $pdo = getDBConnection();
    
    // Verificar se usuário já existe
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'Nome de usuário já existe']);
        return;
    }
    
    // Criar usuário
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, whatsapp, password, playlist_url, playlist_username, playlist_password, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    try {
        $stmt->execute([$username, $whatsapp, $hashedPassword, $playlist_url, $playlist_username, $playlist_password, $auth['user_id']]);
        $newId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuário criado com sucesso',
            'user_id' => $newId
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao criar usuário', 'details' => $e->getMessage()]);
    }
}

/**
 * Atualizar usuário
 */
function updateUser($input) {
    $id = intval($input['id'] ?? 0);
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID do usuário é obrigatório']);
        return;
    }
    
    $pdo = getDBConnection();
    
    // Verificar se usuário existe
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Usuário não encontrado']);
        return;
    }
    
    // Campos para atualizar
    $fields = [];
    $values = [];
    
    if (isset($input['username'])) {
        // Verificar se nome de usuário já existe (outro usuário)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([trim($input['username']), $id]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => 'Nome de usuário já existe']);
            return;
        }
        $fields[] = "username = ?";
        $values[] = trim($input['username']);
    }
    
    if (isset($input['whatsapp'])) {
        $fields[] = "whatsapp = ?";
        $values[] = trim($input['whatsapp']);
    }
    
    if (isset($input['password']) && !empty($input['password'])) {
        $fields[] = "password = ?";
        $values[] = password_hash($input['password'], PASSWORD_DEFAULT);
    }
    
    if (isset($input['playlist_url'])) {
        $fields[] = "playlist_url = ?";
        $values[] = trim($input['playlist_url']);
    }
    
    if (isset($input['playlist_username'])) {
        $fields[] = "playlist_username = ?";
        $values[] = trim($input['playlist_username']);
    }
    
    if (isset($input['playlist_password'])) {
        $fields[] = "playlist_password = ?";
        $values[] = trim($input['playlist_password']);
    }
    
    if (isset($input['active'])) {
        $fields[] = "active = ?";
        $values[] = intval($input['active']);
    }
    
    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nenhum campo para atualizar']);
        return;
    }
    
    $values[] = $id;
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuário atualizado com sucesso'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar usuário', 'details' => $e->getMessage()]);
    }
}

/**
 * Excluir usuário
 */
function deleteUser($input) {
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID do usuário é obrigatório']);
        return;
    }
    
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Usuário não encontrado']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuário excluído com sucesso'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao excluir usuário', 'details' => $e->getMessage()]);
    }
}

/**
 * Ativar/Desativar usuário
 */
function toggleUser($input) {
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID do usuário é obrigatório']);
        return;
    }
    
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET active = NOT active WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Usuário não encontrado']);
            return;
        }
        
        // Obter status atual
        $stmt = $pdo->prepare("SELECT active FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'message' => $result['active'] ? 'Usuário ativado' : 'Usuário desativado',
            'active' => (bool)$result['active']
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao alterar status', 'details' => $e->getMessage()]);
    }
}

/**
 * Estatísticas
 */
function getStats() {
    $pdo = getDBConnection();
    
    $stats = [
        'total_users' => 0,
        'active_users' => 0,
        'inactive_users' => 0
    ];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE active = 1");
    $stats['active_users'] = $stmt->fetch()['total'];
    
    $stats['inactive_users'] = $stats['total_users'] - $stats['active_users'];
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}

/**
 * Alterar senha do admin
 */
function changeAdminPassword($input, $auth) {
    $currentPassword = $input['current_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword)) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha atual e nova senha são obrigatórias']);
        return;
    }
    
    if (strlen($newPassword) < 6) {
        http_response_code(400);
        echo json_encode(['error' => 'Nova senha deve ter pelo menos 6 caracteres']);
        return;
    }
    
    $pdo = getDBConnection();
    
    // Verificar senha atual
    $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
    $stmt->execute([$auth['user_id']]);
    $admin = $stmt->fetch();
    
    if (!$admin || !password_verify($currentPassword, $admin['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Senha atual incorreta']);
        return;
    }
    
    // Atualizar senha
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $auth['user_id']]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Senha alterada com sucesso'
    ]);
}
?>