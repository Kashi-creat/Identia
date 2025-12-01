<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Obtener datos del usuario
$user_data = getUserData($pdo, $user_id);
$vacation_balance = getVacationBalance($pdo, $user_id);
$unread_messages = getUnreadMessagesCount($pdo, $user_id);
$pending_requests = getPendingRequestsCount($pdo, $user_id);
$recent_requests = getRecentRequests($pdo, $user_id, 5);

// Procesar acciones de modals
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'request_vacation':
                $response = requestVacation($pdo, $user_id, $_POST);
                break;
            case 'send_message':
                $response = sendMessage($pdo, $user_id, $_POST);
                break;
            case 'create_request':
                $response = createRequest($pdo, $user_id, $_POST);
                break;
        }
    }
    
    // Si es AJAX, devolver JSON
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    // Si no es AJAX, guardar mensaje en sesión y recargar
    $_SESSION['flash_message'] = $response;
    header('Location: empleado_dashboard.php');
    exit();
}

// Mapeos
$request_types = [
    'vacaciones' => 'Vacaciones',
    'permiso_ausencia' => 'Permiso',
    'cambio_datos' => 'Cambio de Datos',
    'otro' => 'Otro'
];

$status_badges = [
    'pendiente' => 'badge-warning',
    'aprobado' => 'badge-success',
    'rechazado' => 'badge-danger'
];

$status_labels = [
    'pendiente' => 'Pendiente',
    'aprobado' => 'Aprobado',
    'rechazado' => 'Rechazado'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Portal - Identia HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <button class="menu-toggle" onclick="toggleMenu()">
        <span class="menu-icon">☰</span>
    </button>

    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <header class="main-header">
                <h1>👋 Bienvenido, <?php echo htmlspecialchars($user_data['first_name']); ?></h1>
                <button class="logout-btn" onclick="location.href='logout.php'">Cerrar Sesión</button>
            </header>

            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['flash_message']['success'] ? 'success' : 'danger'; ?>">
                    <?php 
                    echo htmlspecialchars($_SESSION['flash_message']['message']); 
                    unset($_SESSION['flash_message']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- CARDS DE INFORMACIÓN -->
            <div class="card-grid">
                <div class="card">
                    <h3>📋 Mi Información</h3>
                    <div class="card-info">
                        <label>Estado de Cuenta</label>
                        <span class="badge <?php echo $user_data['status'] === 'activo' ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo ucfirst($user_data['status']); ?>
                        </span>
                    </div>
                    <div class="card-info">
                        <label>Departamento</label>
                        <span><?php echo htmlspecialchars($user_data['department'] ?? 'No asignado'); ?></span>
                    </div>
                    <div class="card-info">
                        <label>Fecha de Ingreso</label>
                        <span>
                            <?php 
                            echo $user_data['hire_date'] 
                                ? date('d/m/Y', strtotime($user_data['hire_date'])) 
                                : 'No registrada'; 
                            ?>
                        </span>
                    </div>
                </div>

                <div class="card">
                    <h3>📅 Vacaciones</h3>
                    <div class="card-info">
                        <label>Días Disponibles</label>
                        <span class="big-number"><?php echo $vacation_balance['available_days']; ?></span>
                    </div>
                    <div class="card-info">
                        <label>Días Usados</label>
                        <span><?php echo $vacation_balance['used_days']; ?> de <?php echo $vacation_balance['total_days']; ?></span>
                    </div>
                    <button class="btn btn-primary" style="width: 100%; margin-top: 1rem;" onclick="openModal('vacationModal')">
                        Solicitar Vacaciones
                    </button>
                </div>

                <div class="card">
                    <h3>💬 Notificaciones</h3>
                    <div class="card-info">
                        <label>Mensajes Nuevos</label>
                        <span class="big-number"><?php echo $unread_messages; ?></span>
                    </div>
                    <div class="card-info">
                        <label>Solicitudes Pendientes</label>
                        <span><?php echo $pending_requests; ?></span>
                    </div>
                    <button class="btn btn-secondary" style="width: 100%; margin-top: 1rem;" onclick="openModal('messageModal')">
                        Nuevo Mensaje
                    </button>
                </div>
            </div>

            <!-- ACCIONES RÁPIDAS -->
            <div class="card">
                <h3>⚡ Acciones Rápidas</h3>
                <div class="quick-actions">
                    <button class="btn btn-primary" onclick="openModal('requestModal')">📝 Nueva Solicitud</button>
                    <button class="btn btn-secondary" onclick="openModal('messageModal')">💬 Enviar Mensaje</button>
                    <button class="btn btn-secondary" onclick="location.href='profile.php'">👤 Editar Perfil</button>
                </div>
            </div>

            <!-- ÚLTIMAS SOLICITUDES -->
            <div class="table-container" style="margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario); text-shadow: 0 0 10px var(--resalte-glow);">
                    📋 Mis Últimas Solicitudes
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_requests) > 0): ?>
                            <?php foreach ($recent_requests as $request): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($request['created_at'])); ?></td>
                                    <td><?php echo $request_types[$request['type']]; ?></td>
                                    <td><?php echo htmlspecialchars($request['description']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_badges[$request['status']]; ?>">
                                            <?php echo $status_labels[$request['status']]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-icon" onclick="viewRequest(<?php echo $request['id']; ?>)" title="Ver detalles">
                                            👁️
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--texto-secundario);">
                                    No tienes solicitudes registradas
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODALS -->
    <?php include 'includes/modals/vacation_modal.php'; ?>
    <?php include 'includes/modals/message_modal.php'; ?>
    <?php include 'includes/modals/request_modal.php'; ?>
    <?php include 'includes/modals/request_detail_modal.php'; ?>

    <script src="assets/js/dashboard.js"></script>
</body>
</html>