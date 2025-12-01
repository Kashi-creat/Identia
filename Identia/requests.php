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

// Obtener filtro
$filter = $_GET['filter'] ?? 'all';

// Construir query según filtro
$query = "SELECT * FROM requests WHERE user_id = ?";
$params = [$user_id];

if ($filter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Estadísticas
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pendiente' THEN 1 ELSE 0 END) as pendiente,
        SUM(CASE WHEN status = 'aprobado' THEN 1 ELSE 0 END) as aprobado,
        SUM(CASE WHEN status = 'rechazado' THEN 1 ELSE 0 END) as rechazado
    FROM requests 
    WHERE user_id = ?
");
$stats->execute([$user_id]);
$statistics = $stats->fetch();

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
    <title>Mis Solicitudes - Identia HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <button class="menu-toggle" onclick="toggleMenu()">☰</button>

    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <h1>📝 Mis Solicitudes</h1>
                <button class="btn btn-primary" onclick="openModal('requestModal')">
                    ➕ Nueva Solicitud
                </button>
            </header>

            <!-- Estadísticas -->
            <div class="card-grid">
                <div class="card">
                    <h3>📊 Total</h3>
                    <div class="big-number"><?php echo $statistics['total']; ?></div>
                    <p style="color: var(--texto-secundario); margin-top: 0.5rem;">Solicitudes totales</p>
                </div>
                
                <div class="card">
                    <h3>⏳ Pendientes</h3>
                    <div class="big-number"><?php echo $statistics['pendiente']; ?></div>
                    <p style="color: var(--texto-secundario); margin-top: 0.5rem;">En revisión</p>
                </div>
                
                <div class="card">
                    <h3>✅ Aprobadas</h3>
                    <div class="big-number"><?php echo $statistics['aprobado']; ?></div>
                    <p style="color: var(--texto-secundario); margin-top: 0.5rem;">Solicitudes aprobadas</p>
                </div>
                
                <div class="card">
                    <h3>❌ Rechazadas</h3>
                    <div class="big-number"><?php echo $statistics['rechazado']; ?></div>
                    <p style="color: var(--texto-secundario); margin-top: 0.5rem;">No aprobadas</p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card">
                <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                    <strong style="color: var(--texto-secundario);">Filtrar por:</strong>
                    <a href="requests.php?filter=all" 
                       class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-secondary'; ?>"
                       style="padding: 0.5rem 1rem;">
                        Todas
                    </a>
                    <a href="requests.php?filter=pendiente" 
                       class="btn <?php echo $filter === 'pendiente' ? 'btn-primary' : 'btn-secondary'; ?>"
                       style="padding: 0.5rem 1rem;">
                        Pendientes
                    </a>
                    <a href="requests.php?filter=aprobado" 
                       class="btn <?php echo $filter === 'aprobado' ? 'btn-primary' : 'btn-secondary'; ?>"
                       style="padding: 0.5rem 1rem;">
                        Aprobadas
                    </a>
                    <a href="requests.php?filter=rechazado" 
                       class="btn <?php echo $filter === 'rechazado' ? 'btn-primary' : 'btn-secondary'; ?>"
                       style="padding: 0.5rem 1rem;">
                        Rechazadas
                    </a>
                </div>
            </div>

            <!-- Lista de Solicitudes -->
            <div class="table-container">
                <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario); text-shadow: 0 0 10px var(--resalte-glow);">
                    📋 Lista de Solicitudes
                </h3>
                
                <?php if (count($requests) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th>Fechas</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td><strong>#<?php echo $request['id']; ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($request['created_at'])); ?></td>
                                    <td><?php echo $request_types[$request['type']]; ?></td>
                                    <td style="max-width: 300px;">
                                        <?php echo htmlspecialchars(substr($request['description'], 0, 50)); ?>
                                        <?php if (strlen($request['description']) > 50) echo '...'; ?>
                                    </td>
                                    <td>
                                        <?php if ($request['start_date'] && $request['end_date']): ?>
                                            <?php echo date('d/m', strtotime($request['start_date'])); ?>
                                            - 
                                            <?php echo date('d/m/Y', strtotime($request['end_date'])); ?>
                                        <?php elseif ($request['start_date']): ?>
                                            <?php echo date('d/m/Y', strtotime($request['start_date'])); ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $status_badges[$request['status']]; ?>">
                                            <?php echo $status_labels[$request['status']]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-icon" 
                                                onclick="viewRequest(<?php echo $request['id']; ?>)" 
                                                title="Ver detalles">
                                            👁️
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info">
                        ℹ️ No tienes solicitudes 
                        <?php 
                        if ($filter !== 'all') {
                            echo 'con el estado "' . $status_labels[$filter] . '"';
                        }
                        ?>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('requestModal')">
                        ➕ Crear mi Primera Solicitud
                    </button>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- MODALS -->
    <?php 
    $vacation_balance = getVacationBalance($pdo, $user_id);
    include 'includes/modals/vacation_modal.php'; 
    include 'includes/modals/request_modal.php'; 
    include 'includes/modals/request_detail_modal.php'; 
    ?>

    <script src="assets/js/dashboard.js"></script>
</body>
</html>