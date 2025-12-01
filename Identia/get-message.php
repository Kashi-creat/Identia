<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$user_id = $_SESSION['user_id'];
$message_id = $_GET['id'] ?? null;
$type = $_GET['type'] ?? 'received';

if (!$message_id) {
    echo json_encode(['success' => false, 'message' => 'ID no especificado']);
    exit();
}

try {
    if ($type === 'received') {
        $stmt = $pdo->prepare("
            SELECT 
                m.*,
                CONCAT(ep.first_name, ' ', ep.last_name) as contact_name
            FROM messages m
            LEFT JOIN users u ON m.sender_id = u.id
            LEFT JOIN employee_profiles ep ON u.id = ep.user_id
            WHERE m.id = ? AND m.receiver_id = ?
        ");
        $stmt->execute([$message_id, $user_id]);
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                m.*,
                CONCAT(ep.first_name, ' ', ep.last_name) as contact_name
            FROM messages m
            LEFT JOIN users u ON m.receiver_id = u.id
            LEFT JOIN employee_profiles ep ON u.id = ep.user_id
            WHERE m.id = ? AND m.sender_id = ?
        ");
        $stmt->execute([$message_id, $user_id]);
    }
    
    $message = $stmt->fetch();
    
    if (!$message) {
        echo json_encode(['success' => false, 'message' => 'Mensaje no encontrado']);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
