<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require 'db.php';

// Obtener todos los empleados
$stmt = $pdo->query("
    SELECT u.id, u.username, u.email, u.status, u.registration_token, u.created_at,
           ep.first_name, ep.last_name
    FROM users u
    LEFT JOIN employee_profiles ep ON u.id = ep.user_id
    WHERE u.role = 'empleado'
    ORDER BY u.created_at DESC
");
$empleados = $stmt->fetchAll();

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
    header('Location: admin_panel_empleados.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Empleados - Identia HR</title>
    <style>        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        .btn-success {
            background: #10b981;
        }
        .btn-success:hover {
            background: #059669;
        }
        .table-container {
            padding: 30px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f9fafb;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            color: #4b5563;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-pendiente {
            background: #fef3c7;
            color: #92400e;
        }
        .status-activo {
            background: #d1fae5;
            color: #065f46;
        }
        .status-desactivado {
            background: #fee2e2;
            color: #991b1b;
        }
        .btn-small {
            padding: 8px 16px;
            font-size: 13px;
            border-radius: 6px;
        }
        .message {
            padding: 15px 30px;
            margin: 20px 30px;
            border-radius: 8px;
            display: none;
        }
        .message.show {
            display: block;
        }
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }
        .empty-state svg {
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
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
                <h1>👥 Gestión de Empleados</h1>
                <button class="logout-btn" onclick="location.href='logout.php'">Cerrar Sesión</button>
                <p>Administra las cuentas de los empleados y envía invitaciones de activación</p>
            </header>

            <div class="actions">
                <a href="admin_crear_empleado.php" class="btn btn-success">+ Crear Nuevo Empleado</a>
            </div>

            <div id="message" class="message"></div>

            <div class="table-container">
                <?php if (empty($empleados)): ?>
                    <div class="empty-state">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <h3>No hay empleados registrados</h3>
                        <p>Crea el primer empleado para comenzar</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Email</th>
                                <th>Estado</th>
                                <th>Fecha Creación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($empleados as $emp): ?>
                            <tr>
                                <td><?= $emp['id'] ?></td>
                                <td><strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong></td>
                                <td><?= htmlspecialchars($emp['username']) ?></td>
                                <td><?= htmlspecialchars($emp['email']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $emp['status'] ?>">
                                        <?= $emp['status'] ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($emp['created_at'])) ?></td>
                                <td>
                                    <?php if ($emp['status'] === 'pendiente_activacion'): ?>
                                        <button 
                                            class="btn btn-email btn-small" 
                                            onclick="enviarInvitacion(<?= $emp['id'] ?>, '<?= htmlspecialchars($emp['email']) ?>')">
                                            📧 Enviar Invitación
                                        </button>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">✓ Activado</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['flash_message']['success'] ? 'success' : 'danger'; ?>">
                    <?php 
                    echo htmlspecialchars($_SESSION['flash_message']['message']); 
                    unset($_SESSION['flash_message']);
                    ?>
                </div>
            <?php endif; ?>

        </main>
    </div>
    
    <!-- Scripts -->
    <script>
        function showMessage(text, type) {
            const msg = document.getElementById('message');
            msg.textContent = text;
            msg.className = 'message show ' + type;
            setTimeout(() => {
                msg.className = 'message';
            }, 5000);
        }

        async function enviarInvitacion(userId, email) {
            if (!confirm(`¿Enviar invitación a ${email}?`)) {
                return;
            }

            try {
                const response = await fetch('api/admin_enviar_invitacion.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ user_id: userId })
                });

                const data = await response.json();

                if (data.success) {
                    showMessage('✅ Invitación enviada correctamente a ' + email, 'success');
                } else {
                    showMessage('❌ Error: ' + data.error, 'error');
                }
            } catch (error) {
                showMessage('❌ Error al enviar invitación', 'error');
                console.error(error);
            }
        }
    </script>

    <!-- MODALS -->
    <?php include 'includes/modals/admin_request_detail_modal.php'; ?>
    <?php include 'includes/modals/admin_reject_modal.php'; ?>

    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/admin.js"></script>
</body>
</html>
