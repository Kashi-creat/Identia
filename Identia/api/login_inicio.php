<?php
session_start();
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../db.php';
use lbuchs\WebAuthn\WebAuthn;
use lbuchs\WebAuthn\Binary\ByteBuffer;

header('Content-Type: application/json');

try {
    $rpId = 'gymnospermous-proeducation-ernie.ngrok-free.dev';
    $webauthn = new \lbuchs\WebAuthn\WebAuthn('Identia HR', $rpId);

    $input = json_decode(file_get_contents('php://input'), true);
    $username = trim($input['username'] ?? '');

    if (empty($username)) {
        throw new Exception("Usuario requerido");
    }

    // 1. Buscar usuario activo
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = ? AND status = 'activo'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception("Usuario no encontrado o inactivo");
    }

    // 2. Obtener credenciales WebAuthn del usuario
    $stmt = $pdo->prepare("SELECT credential_id FROM webauthn_credentials WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $credentials = $stmt->fetchAll();

    if (empty($credentials)) {
        throw new Exception("No tiene credenciales registradas");
    }
    // DEBUG: Ver qué credenciales se están enviando
    error_log("=== DEBUG LOGIN_INICIO ===");
    error_log("Usuario: " . $user['username']);
    error_log("Número de credenciales: " . count($credentials));
    foreach ($credentials as $i => $cred) {
        error_log("Credencial $i - Length: " . strlen($cred['credential_id']));
        error_log("Credencial $i - Base64: " . base64_encode($cred['credential_id']));
    }

    // 3. Preparar IDs de credenciales
    $credentialIds = [];
    foreach ($credentials as $cred) {
        $credentialIds[] = new ByteBuffer($cred['credential_id']);
    }

    // 4. Generar desafío para login
    $args = $webauthn->getGetArgs($credentialIds, 20, true, true, true, true, true, false);

    // 5. Guardar en sesión para verificar después
    $_SESSION['login_challenge'] = $args->publicKey->challenge->getBinaryString();
    $_SESSION['login_user_id'] = $user['id'];
    $_SESSION['login_username'] = $user['username'];

    // 6. Preparar respuesta
    $response = [
        'publicKey' => [
            'challenge' => base64_encode($args->publicKey->challenge->getBinaryString()),
            'timeout' => $args->publicKey->timeout,
            'rpId' => $args->publicKey->rpId,
            'userVerification' => $args->publicKey->userVerification,
            'allowCredentials' => []
        ]
    ];

    // Convertir allowCredentials
    if (isset($args->publicKey->allowCredentials)) {
        foreach ($args->publicKey->allowCredentials as $cred) {
            $response['publicKey']['allowCredentials'][] = [
                'type' => $cred->type,
                'id' => base64_encode($cred->id->getBinaryString()),
                'transports' => $cred->transports
            ];
        }
    }
    error_log("Response allowCredentials count: " . count($response['publicKey']['allowCredentials']));
    error_log("Response JSON: " . json_encode($response));
    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?>