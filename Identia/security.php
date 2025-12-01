<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_data = getUserData($pdo, $user_id);

// Obtener credenciales WebAuthn del usuario
$stmt = $pdo->prepare("SELECT * FROM webauthn_credentials WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$credentials = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguridad - Identia HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <button class="menu-toggle" onclick="toggleMenu()">
        <span class="menu-icon">☰</span>
    </button>

    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <h1>🔒 Seguridad</h1>
                <button class="logout-btn" onclick="location.href='logout.php'">Cerrar Sesión</button>
            </header>

            <!-- Información de Seguridad -->
            <div class="card">
                <h3>🛡️ Estado de Seguridad</h3>
                <div style="display: grid; gap: 1.5rem; margin-top: 1rem;">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="font-size: 2rem;">
                            <?php echo count($credentials) > 0 ? '✅' : '⚠️'; ?>
                        </div>
                        <div>
                            <strong>Autenticación Biométrica</strong>
                            <p style="color: var(--texto-secundario); margin: 0;">
                                <?php if (count($credentials) > 0): ?>
                                    Tienes <?php echo count($credentials); ?> dispositivo(s) registrado(s)
                                <?php else: ?>
                                    No tienes dispositivos registrados
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="font-size: 2rem;">✅</div>
                        <div>
                            <strong>Cuenta Activa</strong>
                            <p style="color: var(--texto-secundario); margin: 0;">
                                Tu cuenta está activa y verificada
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dispositivos Registrados -->
            <div class="card">
                <h3>📱 Dispositivos de Autenticación</h3>
                <p style="color: var(--texto-secundario); margin-bottom: 1.5rem;">
                    Estos son los dispositivos que puedes usar para iniciar sesión con autenticación biométrica (huella dactilar, reconocimiento facial, etc.)
                </p>
                
                <?php if (count($credentials) > 0): ?>
                    <div class="table-container" style="padding: 0; box-shadow: none; border: 1px solid rgba(59, 130, 246, 0.1);">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Tipo</th>
                                    <th>Fecha de Registro</th>
                                    <th>Último Uso</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($credentials as $index => $cred): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td>
                                            🔐 Credencial Biométrica
                                            <?php 
                                            $transports = json_decode($cred['transports'] ?? '[]', true);
                                            if (in_array('usb', $transports)) echo '<br><small style="color: var(--texto-secundario);">USB/NFC</small>';
                                            if (in_array('internal', $transports)) echo '<br><small style="color: var(--texto-secundario);">Interno</small>';
                                            ?>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($cred['created_at'])); ?></td>
                                        <td>
                                            <?php 
                                            if ($cred['signature_count'] > 0) {
                                                echo '<span class="badge badge-success">En uso</span>';
                                            } else {
                                                echo '<span class="badge badge-warning">No usado</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <button class="btn-icon" onclick="alert('Funcionalidad próximamente')" title="Eliminar dispositivo">
                                                🗑️
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        ⚠️ No tienes dispositivos de autenticación registrados. Registra tu huella dactilar o reconocimiento facial para mayor seguridad.
                    </div>
                <?php endif; ?>
                
                <div style="margin-top: 1.5rem;">
                    <button class="btn btn-primary" onclick="alert('Esta funcionalidad debe integrarse con tu sistema de login WebAuthn')">
                        ➕ Agregar Nuevo Dispositivo
                    </button>
                </div>
            </div>

            <!-- Información Adicional -->
            <div class="card">
                <h3>ℹ️ Información de Seguridad</h3>
                <div style="color: var(--texto-secundario); line-height: 1.8;">
                    <p><strong>🔐 ¿Qué es la autenticación biométrica?</strong></p>
                    <p>La autenticación biométrica te permite iniciar sesión usando tu huella dactilar, reconocimiento facial u otros métodos biométricos en lugar de contraseñas tradicionales.</p>
                    
                    <p style="margin-top: 1rem;"><strong>✅ Beneficios:</strong></p>
                    <ul style="list-style-position: inside;">
                        <li>Mayor seguridad que las contraseñas tradicionales</li>
                        <li>Inicio de sesión más rápido y conveniente</li>
                        <li>Protección contra phishing y robo de credenciales</li>
                        <li>Cumplimiento con estándares de seguridad modernos</li>
                    </ul>
                    
                    <p style="margin-top: 1rem;"><strong>📱 Dispositivos compatibles:</strong></p>
                    <ul style="list-style-position: inside;">
                        <li>Teléfonos móviles con huella dactilar o Face ID</li>
                        <li>Laptops con Windows Hello</li>
                        <li>Llaves de seguridad USB (YubiKey, etc.)</li>
                        <li>Computadoras con Touch ID</li>
                    </ul>
                </div>
            </div>

            <!-- Actividad Reciente -->
            <div class="card">
                <h3>🕐 Actividad de Sesión</h3>
                <div class="card-info">
                    <label>Última Sesión</label>
                    <span>Actualmente conectado</span>
                </div>
                <div class="card-info">
                    <label>Dispositivo Actual</label>
                    <span id="deviceInfo">Cargando...</span>
                </div>
                <div class="card-info">
                    <label>Ubicación Aproximada</label>
                    <span>Chacabuco, Buenos Aires, AR</span>
                </div>
                
                <div class="alert alert-info" style="margin-top: 1rem;">
                    ℹ️ Si detectas actividad sospechosa, cierra sesión inmediatamente y contacta al administrador.
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/dashboard.js"></script>
    <script>
    // Detectar información del dispositivo
    document.addEventListener('DOMContentLoaded', function() {
        const deviceInfo = document.getElementById('deviceInfo');
        const userAgent = navigator.userAgent;
        let device = 'Navegador desconocido';
        
        if (userAgent.indexOf('Chrome') > -1) device = '🌐 Google Chrome';
        else if (userAgent.indexOf('Firefox') > -1) device = '🦊 Mozilla Firefox';
        else if (userAgent.indexOf('Safari') > -1) device = '🧭 Safari';
        else if (userAgent.indexOf('Edge') > -1) device = '🔷 Microsoft Edge';
        
        if (userAgent.indexOf('Mobile') > -1) device += ' (Móvil)';
        
        deviceInfo.textContent = device;
    });
    </script>
</body>
</html>