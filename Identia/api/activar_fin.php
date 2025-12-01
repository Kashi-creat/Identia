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

    $data = file_get_contents('php://input');
    $clientResponse = json_decode($data, true);

    if (!isset($_SESSION['challenge']) || !isset($_SESSION['activating_user_id'])) {
        throw new Exception("Sesión expirada.");
    }

    // Recrear el ByteBuffer del challenge
    $challengeBytes = new ByteBuffer($_SESSION['challenge']);

    // Decodificar los datos que vienen en Base64 desde el navegador
    $clientDataJSON = base64_decode($clientResponse['response']['clientDataJSON']);
    $attestationObject = base64_decode($clientResponse['response']['attestationObject']);

    // 1. Procesar Huella con los parámetros correctos
    $credential = $webauthn->processCreate(
        $clientDataJSON, 
        $attestationObject, 
        $challengeBytes, 
        false  // requireUserVerification
    );

    // 2. Guardar credentialId como BINARIO (no como string)
    $credentialIdBinary = $credential->credentialId instanceof ByteBuffer 
        ? $credential->credentialId->getBinaryString() 
        : $credential->credentialId;

    $stmt = $pdo->prepare("INSERT INTO webauthn_credentials (user_id, credential_id, public_key, signature_count, transports) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['activating_user_id'],
        $credentialIdBinary,  // Guardar como binario
        $credential->credentialPublicKey,
        $credential->signatureCounter,
        '[]'
    ]);


    // 3. ACTIVAR CUENTA Y BORRAR TOKEN
    $pdo->prepare("UPDATE users SET status='activo', registration_token=NULL WHERE id=?")
        ->execute([$_SESSION['activating_user_id']]);

    unset($_SESSION['challenge'], $_SESSION['activating_user_id']);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    http_response_code(400);
    error_log("ERROR ACTIVAR_FIN: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
?>