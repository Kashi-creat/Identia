<?php
// Obtener la página actual
$current_page = basename($_SERVER['PHP_SELF']);

// Contador de mensajes no leídos (si no está definido)
if (!isset($unread_messages)) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $unread_messages = $result['count'];
}


// Verificar autenticación y rol de administrador
if (!isset($_SESSION['user_id'])) {
    header('Location: login_interfaz_movil.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Verificar que sea admin o rrhh
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-icon">I</div>
        <div>
            <span class="identia-logo">identia</span>
            <span class="sgap-text">HR</span>
        </div>
    </div>

    <div class="user-info">
        <h3><?php echo htmlspecialchars($user_data['first_name'] . ' ' . $user_data['last_name']); ?></h3>
        <p><?php echo htmlspecialchars($user_data['position'] ?? 'Empleado'); ?></p>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <?php if (in_array($user['role'], ['admin', 'rrhh'])):?>
            <li>
                <a href="admin_dashboard.php" class="<?php echo $current_page === 'admin_dashboard.php' ? 'active' : ''; ?>">
                    📊 Admin Panel
                </a>
            </li>
            <?php else: ?>
                <li>
                    <a href="empleado_dashboard.php" class="<?php echo $current_page === 'empleado_dashboard.php' ? 'active' : ''; ?>">
                        📊 Menu
                    </a>
                </li>
            <?php endif; ?>
            
            <li>
                <a href="profile.php" class="<?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                    👤 Mi Perfil
                </a>
            </li>

            <?php if (in_array($user['role'], ['admin', 'rrhh'])):?>
            <li>
                <a href="admin_requests.php" class="<?php echo $current_page === 'admin_requests.php' ? 'active' : ''; ?>">
                    📝 Ver Solicitudes
                </a>
            </li>
            <?php else: ?>
            <li>
                <a href="requests.php" class="<?php echo $current_page === 'requests.php' ? 'active' : ''; ?>">
                    📝 Solicitudes
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (in_array($user['role'], ['admin', 'rrhh'])):?>
            <li>
                <a href="admin_panel_empleados.php" class="<?php echo $current_page === 'admin_panel_empleados.php' ? 'active' : ''; ?>">
                    👥 Empleados
                </a>
            </li>
            <?php endif; ?>
            
            <li>
                <a href="messages.php" class="<?php echo $current_page === 'messages.php' ? 'active' : ''; ?>">
                    💬 Mensajes
                    <?php if ($unread_messages > 0): ?>
                        <span class="badge badge-danger" style="margin-left: auto; font-size: 0.7rem;">
                            <?php echo $unread_messages; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="security.php" class="<?php echo $current_page === 'security.php' ? 'active' : ''; ?>">
                    🔒 Seguridad
                </a>
            </li>
        </ul>
    </nav>
</aside>