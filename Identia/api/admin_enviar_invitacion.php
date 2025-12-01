<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/email_helper.php';
require __DIR__ . '/../db.php';

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = intval($input['user_id'] ?? 0);

    if (!$userId) {
        throw new Exception("ID de usuario requerido");
    }

    // Obtener datos del usuario
    $stmt = $pdo->prepare("
        SELECT u.username, u.email, u.registration_token, u.status,
               ep.first_name, ep.last_name
        FROM users u
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE u.id = ? AND u.status = 'pendiente_activacion'
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception("Usuario no encontrado o ya está activo");
    }

    // Configurar la URL de activación (ajusta según tu dominio ngrok)
    $activationUrl = "https://gymnospermous-proeducation-ernie.ngrok-free.dev/identia/activar_interfaz_movil.php";
    
    // Enviar email usando PHPMailer
    $resultado = enviarEmailInvitacion(
        $user['email'],
        $user['first_name'] . ' ' . $user['last_name'],
        $user['username'],
        $user['registration_token'],
        $activationUrl
    );

    if (!$resultado['success']) {
        throw new Exception("Error al enviar email: " . ($resultado['error'] ?? 'Error desconocido'));
    }

    echo json_encode([
        'success' => true,
        'message' => 'Invitación enviada correctamente',
        'email' => $user['email']
    ]);

} catch (Exception $e) {
    http_response_code(400);
    error_log("ERROR ENVIAR INVITACION: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
?>