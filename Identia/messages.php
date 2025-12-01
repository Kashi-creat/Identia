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

// Marcar mensaje como leído
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
    $stmt->execute([$_GET['read'], $user_id]);
    header('Location: messages.php');
    exit();
}

// Obtener mensajes recibidos
$stmt = $pdo->prepare("
    SELECT 
        m.*,
        CONCAT(ep.first_name, ' ', ep.last_name) as sender_name,
        ep.position as sender_position
    FROM messages m
    LEFT JOIN users u ON m.sender_id = u.id
    LEFT JOIN employee_profiles ep ON u.id = ep.user_id
    WHERE m.receiver_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$user_id]);
$received_messages = $stmt->fetchAll();

// Obtener mensajes enviados
$stmt = $pdo->prepare("
    SELECT 
        m.*,
        CONCAT(ep.first_name, ' ', ep.last_name) as receiver_name,
        ep.position as receiver_position
    FROM messages m
    LEFT JOIN users u ON m.receiver_id = u.id
    LEFT JOIN employee_profiles ep ON u.id = ep.user_id
    WHERE m.sender_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$user_id]);
$sent_messages = $stmt->fetchAll();

$view = $_GET['view'] ?? 'received';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes - Identia HR</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <button class="menu-toggle" onclick="toggleMenu()">☰</button>

    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <h1>💬 Mensajes</h1>
                <button class="btn btn-primary" onclick="openModal('messageModal')">
                    ✉️ Nuevo Mensaje
                </button>
            </header>

            <!-- Pestañas -->
            <div class="card">
                <div style="display: flex; gap: 1rem; border-bottom: 2px solid rgba(59, 130, 246, 0.1); padding-bottom: 1rem;">
                    <a href="messages.php?view=received" 
                       class="btn <?php echo $view === 'received' ? 'btn-primary' : 'btn-secondary'; ?>"
                       style="padding: 0.5rem 1rem;">
                        📥 Recibidos (<?php echo count(array_filter($received_messages, fn($m) => !$m['is_read'])); ?>)
                    </a>
                    <a href="messages.php?view=sent" 
                       class="btn <?php echo $view === 'sent' ? 'btn-primary' : 'btn-secondary'; ?>"
                       style="padding: 0.5rem 1rem;">
                        📤 Enviados
                    </a>
                </div>
            </div>

            <!-- Mensajes Recibidos -->
            <?php if ($view === 'received'): ?>
                <div class="table-container">
                    <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario); text-shadow: 0 0 10px var(--resalte-glow);">
                        📥 Mensajes Recibidos
                    </h3>
                    
                    <?php if (count($received_messages) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Estado</th>
                                    <th>De</th>
                                    <th>Asunto</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($received_messages as $msg): ?>
                                    <tr style="<?php echo !$msg['is_read'] ? 'font-weight: bold; background: rgba(59, 130, 246, 0.05);' : ''; ?>">
                                        <td>
                                            <?php if (!$msg['is_read']): ?>
                                                <span style="color: var(--resalte-primario); font-size: 1.2rem;" title="No leído">●</span>
                                            <?php else: ?>
                                                <span style="color: var(--texto-secundario);" title="Leído">○</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                            <?php if ($msg['sender_position']): ?>
                                                <br><small style="color: var(--texto-secundario);">
                                                    <?php echo htmlspecialchars($msg['sender_position']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($msg['subject']); ?>
                                        </td>
                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td>
                                            <button class="btn-icon" 
                                                    onclick="viewMessage(<?php echo $msg['id']; ?>, 'received')" 
                                                    title="Ver mensaje">
                                                👁️
                                            </button>
                                            <?php if (!$msg['is_read']): ?>
                                                <a href="messages.php?read=<?php echo $msg['id']; ?>" 
                                                   class="btn-icon" 
                                                   title="Marcar como leído">
                                                    ✓
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-info">
                            ℹ️ No tienes mensajes recibidos
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Mensajes Enviados -->
            <?php if ($view === 'sent'): ?>
                <div class="table-container">
                    <h3 style="margin-bottom: 1.5rem; color: var(--resalte-primario); text-shadow: 0 0 10px var(--resalte-glow);">
                        📤 Mensajes Enviados
                    </h3>
                    
                    <?php if (count($sent_messages) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Para</th>
                                    <th>Asunto</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sent_messages as $msg): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($msg['receiver_name']); ?></strong>
                                            <?php if ($msg['receiver_position']): ?>
                                                <br><small style="color: var(--texto-secundario);">
                                                    <?php echo htmlspecialchars($msg['receiver_position']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($msg['subject']); ?>
                                        </td>
                                        <td>
                                            <?php if ($msg['is_read']): ?>
                                                <span class="badge badge-success">Leído</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">No leído</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td>
                                            <button class="btn-icon" 
                                                    onclick="viewMessage(<?php echo $msg['id']; ?>, 'sent')" 
                                                    title="Ver mensaje">
                                                👁️
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-info">
                            ℹ️ No has enviado mensajes todavía
                        </div>
                        <button class="btn btn-primary" onclick="openModal('messageModal')">
                            ✉️ Enviar mi Primer Mensaje
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- MODALS -->
    <?php include 'includes/modals/message_modal.php'; ?>
    
    <!-- Modal Ver Mensaje -->
    <div id="viewMessageModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>📧 Mensaje</h2>
                <button class="modal-close" onclick="closeModal('viewMessageModal')">&times;</button>
            </div>
            <div id="viewMessageContent" class="modal-body">
                <div class="loading-spinner">
                    <div class="spinner"></div>
                    <p>Cargando mensaje...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('viewMessageModal')">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <script src="assets/js/dashboard.js"></script>
    <script>
    function viewMessage(messageId, type) {
        openModal('viewMessageModal');
        
        const content = document.getElementById('viewMessageContent');
        content.innerHTML = `
            <div class="loading-spinner">
                <div class="spinner"></div>
                <p>Cargando mensaje...</p>
            </div>
        `;
        
        fetch(`get-message.php?id=${messageId}&type=${type}`, {
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const msg = data.message;
                content.innerHTML = `
                    <div class="form-group">
                        <label>${type === 'received' ? 'De' : 'Para'}</label>
                        <p><strong>${escapeHtml(msg.contact_name)}</strong></p>
                    </div>
                    <div class="form-group">
                        <label>Asunto</label>
                        <p><strong>${escapeHtml(msg.subject)}</strong></p>
                    </div>
                    <div class="form-group">
                        <label>Fecha</label>
                        <p>${formatDateTime(msg.created_at)}</p>
                    </div>
                    <div class="form-group">
                        <label>Mensaje</label>
                        <div style="background: rgba(59, 130, 246, 0.05); padding: 1rem; border-radius: 8px; white-space: pre-wrap;">
                            <p>${escapeHtml(msg.body)}</p>
                        </div>
                    </div>
                `;
            } else {
                content.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            content.innerHTML = `<div class="alert alert-danger">Error al cargar el mensaje</div>`;
        });
    }
    </script>
</body>
</html>