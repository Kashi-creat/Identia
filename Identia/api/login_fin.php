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

    // Verificar sesión
    if (!isset($_SESSION['login_challenge']) || !isset($_SESSION['login_user_id'])) {
        throw new Exception("Sesión expirada. Intenta de nuevo.");
    }

    $data = file_get_contents('php://input');
    $assertion = json_decode($data, true);

    if (!$assertion || !isset($assertion['id'])) {
        throw new Exception("Datos de autenticación inválidos");
    }

    // 1. Buscar la credencial usada
    $stmt = $pdo->prepare("SELECT credential_id, public_key, signature_count FROM webauthn_credentials WHERE user_id = ?");
    $stmt->execute([$_SESSION['login_user_id']]);
    $credentials = $stmt->fetchAll();

    $matchedCredential = null;
    foreach ($credentials as $cred) {
        // Comparar el credential ID
        if (base64_encode($cred['credential_id']) === $assertion['rawId']) {
            $matchedCredential = $cred;
            break;
        }
    }

    if (!$matchedCredential) {
        throw new Exception("Credencial no encontrada");
    }

    // 2. Recrear el challenge
    $challengeBytes = new ByteBuffer($_SESSION['login_challenge']);

    // 3. Decodificar los datos del navegador
    $clientDataJSON = base64_decode($assertion['response']['clientDataJSON']);
    $authenticatorData = base64_decode($assertion['response']['authenticatorData']);
    $signature = base64_decode($assertion['response']['signature']);

    // 4. Verificar la firma usando processGet
    $isValid = $webauthn->processGet(
        $clientDataJSON,
        $authenticatorData,
        $signature,
        $matchedCredential['public_key'],
        $challengeBytes,
        $matchedCredential['signature_count'],
        false, // requireUserVerification
        true   // requireUserPresent
    );

    if (!$isValid) {
        throw new Exception("Firma inválida");
    }

    // 5. Actualizar contador de firma (protección contra clonación)
    $newSignatureCount = $webauthn->getSignatureCounter();
    if ($newSignatureCount !== null) {
        $stmt = $pdo->prepare("UPDATE webauthn_credentials SET signature_count = ? WHERE credential_id = ?");
        $stmt->execute([$newSignatureCount, $matchedCredential['credential_id']]);
    }

    // 6. Establecer sesión de usuario autenticado
    $_SESSION['user_id'] = $_SESSION['login_user_id'];
    $_SESSION['username'] = $_SESSION['login_username'];
    $_SESSION['authenticated'] = true;
    $_SESSION['login_time'] = time();

    // Limpiar variables temporales de login
    unset($_SESSION['login_challenge'], $_SESSION['login_user_id'], $_SESSION['login_username']);

    echo json_encode([
        'success' => true,
        'username' => $_SESSION['username'],
        'message' => 'Login exitoso'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    error_log("ERROR LOGIN: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
?>