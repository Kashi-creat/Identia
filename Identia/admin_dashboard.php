<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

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

if (!$user || !in_array($user['role'], ['admin', 'rrhh'])) {
    header('Location: empleado_dashboard.php');
    exit();
}

// Obtener datos del usuario
$user_data = getUserData($pdo, $user_id);

// Obtener estadísticas generales
$stats = getAdminStats($pdo);

// Obtener solicitudes pendientes
$pending_requests = getPendingRequestsForAdmin($pdo, 10);

// Obtener empleados recientes
$recent_employees = getRecentEmployees($pdo, 5);

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve_request':
                $response = approveRequest($pdo, $_POST['request_id'], $_POST['comment'] ?? '');
                break;
            case 'reject_request':
                $response = rejectRequest($pdo, $_POST['request_id'], $_POST['comment'] ?? '');
                break;
        }
    }
    
    // Si es AJAX
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    $_SESSION['flash_message'] = $response;
    header('Location: admin_dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Identia HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <button class="menu-toggle" onclick="toggleMenu()">☰</button>

    <div class="dashboard-container">
        <!-- SIDEBAR -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <header class="main-header">
                <h1>👋 Panel de Administración</h1>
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

            <!-- ESTADÍSTICAS -->
            <div class="card-grid">
                <div class="card">
                    <h3>👥 Total Empleados</h3>
                    <div class="big-number"><?php echo $stats['total_employees']; ?></div>
                    <div class="card-info" style="margin-top: 1rem;">
                        <label>Activos</label>
                        <span class="badge badge-success"><?php echo $stats['active_employees']; ?></span>
                    </div>
                    <div class="card-info">
                        <label>Pendientes de Activación</label>
                        <span class="badge badge-warning"><?php echo $stats['pending_activation']; ?></span>
                    </div>
                </div>

                <div class="card">
                    <h3>📝 Solicitudes</h3>
                    <div class="big-number"><?php echo $stats['pending_requests']; ?></div>
                    <div class="card-info" style="margin-top: 1rem;">
                        <label>Pendientes de Revisión</label>
                        <span><?php echo $stats['pending_requests']; ?> solicitudes</span>
                    </div>
                    <button class="btn btn-primary" style="width: 100%; margin-top: 1rem;" onclick="location.href='admin_requests.php'">
                        Ver Solicitudes
                    </button>
                </div>

                <div class="card">
                    <h3>📅 Vacaciones</h3>
                    <div class="big-number"><?php echo $stats['active_vacations']; ?></div>
                    <div class="card-info" style="margin-top: 1rem;">
                        <label>Empleados de Vacaciones Hoy</label>
                        <span><?php echo $stats['active_vacations']; ?> personas</span>
                    </div>
                </div>

                <div class="card">
                    <h3>📊 Este Mes</h3>
                    <div class="card-info">
                        <label>Nuevas Solicitudes</label>
                        <span class="highlight"><?php echo $stats['requests_this_month']; ?></span>
                    </div>
                    <div class="card-info">
                        <label>Empleados Nuevos</label>
                        <span class="highlight"><?php echo $stats['employees_this_month']; ?></span>
                    </div>
                    <div class="card-info">
                        <label>Días de Vacaciones Aprobados</label>
                        <span class="highlight"><?php echo $stats['vacation_days_approved']; ?></span>
                    </div>
                </div>
            </div>

            <!-- ACCIONES RÁPIDAS -->
            <div class="card">
                <h3>⚡ Acciones Rápidas</h3>
                <div class="quick-actions">
                    <button class="btn btn-primary" onclick="location.href='admin_crear_empleado.php'">
                        👤 Crear Empleado
                    </button>
                    <button class="btn btn-secondary" onclick="location.href='admin_requests.php'">
                        📝 Ver Solicitudes
                    </button>
                    <button class="btn btn-secondary" onclick="openModal('messageModal')">💬 Enviar Mensaje</button>
                </div>
            </div>

            <!-- SOLICITUDES PENDIENTES -->
            <div class="table-container" style="margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario); text-shadow: 0 0 10px var(--resalte-glow);">
                    📋 Solicitudes Pendientes de Aprobación
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th>Tipo</th>
                            <th>Fecha Solicitud</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pending_requests) > 0): ?>
                            <?php foreach ($pending_requests as $request): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($request['employee_name']); ?></strong></td>
                                    <td>
                                        <?php
                                        $type_icons = [
                                            'vacaciones' => '📅',
                                            'permiso_ausencia' => '🏥',
                                            'cambio_datos' => '✏️',
                                            'otro' => '📋'
                                        ];
                                        echo $type_icons[$request['type']] ?? '📋';
                                        ?>
                                        <?php echo ucfirst(str_replace('_', ' ', $request['type'])); ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars(substr($request['description'], 0, 50)) . (strlen($request['description']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <button class="btn-icon" onclick="viewRequest(<?php echo $request['id']; ?>)" title="Ver detalles">
                                            👁️
                                        </button>
                                        <button class="btn-icon" onclick="approveRequestModal(<?php echo $request['id']; ?>)" title="Aprobar">
                                            ✅
                                        </button>
                                        <button class="btn-icon" onclick="rejectRequestModal(<?php echo $request['id']; ?>)" title="Rechazar">
                                            ❌
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--texto-secundario); padding: 2rem;">
                                    ✅ No hay solicitudes pendientes
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <?php if (count($pending_requests) > 0): ?>
                    <div style="text-align: center; margin-top: 1.5rem;">
                        <button class="btn btn-secondary" onclick="location.href='admin_solicitudes.php'">
                            Ver Todas las Solicitudes →
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- EMPLEADOS RECIENTES -->
            <div class="table-container" style="margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario); text-shadow: 0 0 10px var(--resalte-glow);">
                    👥 Empleados Agregados Recientemente
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Departamento</th>
                            <th>Estado</th>
                            <th>Fecha de Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_employees) > 0): ?>
                            <?php foreach ($recent_employees as $emp): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($emp['full_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($emp['username']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['department'] ?? 'No asignado'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $emp['status'] === 'activo' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($emp['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($emp['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--texto-secundario);">
                                    No hay empleados recientes
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODALS -->
    <?php
    include 'includes/modals/request_modal.php'; 
    include 'includes/modals/request_detail_modal.php';
    include 'includes/modals/message_modal.php';
    include 'includes/modals/admin_request_detail_modal.php';
    include 'includes/modals/admin_reject_modal.php';
    include 'includes/modals/admin_approve_modal.php'; 
    ?>

    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/admin.js"></script>
</body>
</html>