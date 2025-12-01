<?php
session_start();
require_once '../config/database.php';
require_once '../includes/admin_functions.php';

header('Content-Type: application/json');

// Verificar autenticación y rol
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !in_array($user['role'], ['admin', 'rrhh'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Verificar que sea petición AJAX
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    echo json_encode(['success' => false, 'message' => 'Petición inválida']);
    exit();
}

$request_id = $_GET['id'] ?? null;

if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'ID de solicitud no especificado']);
    exit();
}

try {
    $request = getRequestDetailForAdmin($pdo, $request_id);
    
    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Solicitud no encontrada']);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'request' => $request
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener la solicitud: ' . $e->getMessage()
    ]);
}