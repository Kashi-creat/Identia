<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Verificar autenticación y rol
if (!isset($_SESSION['user_id'])) {
    header('Location: login_interfaz_movil.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user || !in_array($user['role'], ['admin', 'rrhh'])) {
    header('Location: empleado_dashboard.php');
    exit();
}

$user_data = getUserData($pdo, $user_id);

// Obtener filtros
$filters = [
    'status' => $_GET['status'] ?? '',
    'type' => $_GET['type'] ?? '',
    'user_id' => $_GET['user_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? ''
];

// Obtener todas las solicitudes con filtros
$requests = getAllRequests($pdo, $filters);

// Obtener lista de empleados para filtro
$employees = getAllActiveEmployees($pdo);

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
    
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    $_SESSION['flash_message'] = $response;
    header('Location: admin_requests.php');
    exit();
}

$type_labels = [
    'vacaciones' => 'Vacaciones',
    'permiso_ausencia' => 'Permiso de Ausencia',
    'cambio_datos' => 'Cambio de Datos',
    'otro' => 'Otra Solicitud'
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
    <title>Gestión de Solicitudes - Identia HR</title>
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
                <h1>📝 Gestión de Solicitudes</h1>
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

            <!-- FILTROS -->
            <div class="card" style="margin-bottom: 2rem;">
                <h3>🔍 Filtrar Solicitudes</h3>
                <form method="GET" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1.5rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter_status">Estado</label>
                        <select id="filter_status" name="status" class="form-control">
                            <option value="">Todos</option>
                            <option value="pendiente" <?php echo $filters['status'] === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="aprobado" <?php echo $filters['status'] === 'aprobado' ? 'selected' : ''; ?>>Aprobado</option>
                            <option value="rechazado" <?php echo $filters['status'] === 'rechazado' ? 'selected' : ''; ?>>Rechazado</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter_type">Tipo</label>
                        <select id="filter_type" name="type" class="form-control">
                            <option value="">Todos</option>
                            <option value="vacaciones" <?php echo $filters['type'] === 'vacaciones' ? 'selected' : ''; ?>>Vacaciones</option>
                            <option value="permiso_ausencia" <?php echo $filters['type'] === 'permiso_ausencia' ? 'selected' : ''; ?>>Permiso</option>
                            <option value="cambio_datos" <?php echo $filters['type'] === 'cambio_datos' ? 'selected' : ''; ?>>Cambio de Datos</option>
                            <option value="otro" <?php echo $filters['type'] === 'otro' ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter_employee">Empleado</label>
                        <select id="filter_employee" name="user_id" class="form-control">
                            <option value="">Todos</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>" <?php echo $filters['user_id'] == $emp['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($emp['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter_date_from">Desde</label>
                        <input type="date" id="filter_date_from" name="date_from" class="form-control" value="<?php echo $filters['date_from']; ?>">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter_date_to">Hasta</label>
                        <input type="date" id="filter_date_to" name="date_to" class="form-control" value="<?php echo $filters['date_to']; ?>">
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">
                            🔍 Filtrar
                        </button>
                        <a href="admin_requests.php" class="btn btn-secondary" style="flex: 1; text-align: center; text-decoration: none;">
                            🔄 Limpiar
                        </a>
                    </div>
                </form>
            </div>

            <!-- TABLA DE SOLICITUDES -->
            <div class="table-container">
                <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario);">
                    📋 Solicitudes (<?php echo count($requests); ?>)
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th>Tipo</th>
                            <th>Fechas</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Fecha Solicitud</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($requests) > 0): ?>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($request['employee_name']); ?></strong>
                                        <br>
                                        <small style="color: var(--texto-secundario);">
                                            <?php echo htmlspecialchars($request['department'] ?? 'Sin dept.'); ?>
                                        </small>
                                    </td>
                                    <td><?php echo $type_labels[$request['type']] ?? $request['type']; ?></td>
                                    <td>
                                        <?php if ($request['start_date']): ?>
                                            <?php echo date('d/m/Y', strtotime($request['start_date'])); ?>
                                            <?php if ($request['end_date']): ?>
                                                <br>→ <?php echo date('d/m/Y', strtotime($request['end_date'])); ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($request['description'], 0, 40)) . (strlen($request['description']) > 40 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_badges[$request['status']]; ?>">
                                            <?php echo $status_labels[$request['status']]; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($request['created_at'])); ?></td>
                                    <td>
                                        <button class="btn-icon" onclick="viewRequest(<?php echo $request['id']; ?>)" title="Ver detalles">
                                            👁️
                                        </button>
                                        <?php if ($request['status'] === 'pendiente'): ?>
                                            <button class="btn-icon" onclick="approveRequestModal(<?php echo $request['id']; ?>)" title="Aprobar">
                                                ✅
                                            </button>
                                            <button class="btn-icon" onclick="rejectRequestModal(<?php echo $request['id']; ?>)" title="Rechazar">
                                                ❌
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--texto-secundario); padding: 3rem;">
                                    No se encontraron solicitudes con los filtros aplicados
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
    include 'includes/modals/admin_request_detail_modal.php';
    include 'includes/modals/admin_reject_modal.php';
    include 'includes/modals/admin_approve_modal.php'; 
    ?>

    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/admin.js"></script>
</body>
</html>