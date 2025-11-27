<?php
/**
 * API para Atualizar Playlist
 * Permite que o usuário logado atualize sua URL de playlist
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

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
require_once 'auth.php';

// Validar Token JWT
$user = requireAuth('user'); // Apenas usuários comuns podem atualizar sua playlist aqui
$userId = $user['user_id'];

// Obter dados da requisição
$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? 'm3u'; // 'm3u' or 'xtream'

$playlist_url = '';
$playlist_username = '';
$playlist_password = '';

if ($type === 'xtream') {
    $dns = trim($input['dns'] ?? '');
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (empty($dns) || empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'DNS, usuário e senha são obrigatórios']);
        exit();
    }

    // Garantir que o DNS tenha protocolo
    if (!preg_match('/^http(s)?:\/\//', $dns)) {
        $dns = 'http://' . $dns;
    }
    // Garantir que termine sem barra (para padronizar)
    $dns = rtrim($dns, '/');

    // Construir URL M3U a partir do Xtream
    $playlist_url = "$dns/get.php?username=$username&password=$password&type=m3u_plus&output=ts";
    $playlist_username = $username;
    $playlist_password = $password;

} else {
    // Modo padrão (M3U URL)
    $playlist_url = trim($input['playlist_url'] ?? '');

    if (empty($playlist_url)) {
        http_response_code(400);
        echo json_encode(['error' => 'URL da playlist é obrigatória']);
        exit();
    }

    // Tentar extrair credenciais do URL M3U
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
    $stmt->execute([$playlist_url, $playlist_username, $playlist_password, $userId]);
    
    // Buscar dados atualizados para retornar
    $stmt = $pdo->prepare("SELECT playlist_url, playlist_username, playlist_password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $updatedUser = $stmt->fetch();

    echo json_encode([
        'success' => true,
        'message' => 'Playlist atualizada com sucesso',
        'playlist_url' => $updatedUser['playlist_url'],
        'playlist_username' => $updatedUser['playlist_username'],
        'playlist_password' => $updatedUser['playlist_password']
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao atualizar playlist', 'details' => $e->getMessage()]);
}
?>