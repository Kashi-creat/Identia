<?php
session_start();
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../db.php';
use lbuchs\WebAuthn\WebAuthn;

header('Content-Type: application/json');

try {
    $rpId = 'gymnospermous-proeducation-ernie.ngrok-free.dev';
    $webauthn = new \lbuchs\WebAuthn\WebAuthn('Identia HR', $rpId);

    $input = json_decode(file_get_contents('php://input'), true);
    $username = trim($input['username'] ?? '');
    $token    = trim($input['token'] ?? '');

    // 1. Validar Invitación
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = ? AND registration_token = ? AND status = 'pendiente_activacion'");
    $stmt->execute([$username, $token]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception("Código inválido o usuario ya activo.");
    }

    // 2. Generar Reto WebAuthn
    $args = $webauthn->getCreateArgs($user['id'], $user['username'], $user['username']);

    // Guardar el objeto ByteBuffer completo serializándolo manualmente
    $_SESSION['challenge'] = $args->publicKey->challenge->getBinaryString();
    $_SESSION['challenge_base64'] = base64_encode($args->publicKey->challenge->getBinaryString());
    $_SESSION['activating_user_id'] = $user['id'];

    // Convertir el objeto a JSON manualmente para evitar problemas de encoding
    $response = [
        'publicKey' => [
            'rp' => $args->publicKey->rp,
            'user' => [
                'id' => base64_encode($args->publicKey->user->id),
                'name' => $args->publicKey->user->name,
                'displayName' => $args->publicKey->user->displayName
            ],
            'challenge' => base64_encode($args->publicKey->challenge->getBinaryString()),
            'pubKeyCredParams' => $args->publicKey->pubKeyCredParams,
            'timeout' => $args->publicKey->timeout,
            'attestation' => $args->publicKey->attestation ?? 'none',
            'authenticatorSelection' => $args->publicKey->authenticatorSelection ?? []
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?>