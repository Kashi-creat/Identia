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
$user_data = getUserData($pdo, $user_id);

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] === 'update_profile') {
        try {
            $stmt = $pdo->prepare("
                UPDATE employee_profiles 
                SET first_name = ?, 
                    last_name = ?, 
                    phone = ?, 
                    address = ?
                WHERE user_id = ?
            ");
            
            $stmt->execute([
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['phone'],
                $_POST['address'],
                $user_id
            ]);
            
            $response = ['success' => true, 'message' => 'Perfil actualizado correctamente'];
            $_SESSION['flash_message'] = $response;
            header('Location: profile.php');
            exit();
            
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Identia HR</title>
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
                <h1>👤 Mi Perfil</h1>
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

            <div class="table-container" style="grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));">
                <!-- Información Personal -->
                <div class="card">
                    <h3>📋 Información Personal</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label for="first_name">Nombre *</label>
                            <input type="text" 
                                   id="first_name" 
                                   name="first_name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['first_name'] ?? ''); ?>"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Apellido *</label>
                            <input type="text" 
                                   id="last_name" 
                                   name="last_name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['last_name'] ?? ''); ?>"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Teléfono</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>"
                                   placeholder="+54 9 11 1234-5678">
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Dirección</label>
                            <textarea id="address" 
                                      name="address" 
                                      class="form-control" 
                                      rows="3"
                                      placeholder="Calle, Número, Ciudad, Provincia"><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            💾 Guardar Cambios
                        </button>
                    </form>
                </div>

                <!-- Información de Cuenta -->
                <div class="card">
                    <h3>🔐 Información de Cuenta</h3>
                    
                    <div class="card-info">
                        <label>Usuario</label>
                        <span><?php echo htmlspecialchars($user_data['username']); ?></span>
                    </div>
                    
                    <div class="card-info">
                        <label>Email</label>
                        <span><?php echo htmlspecialchars($user_data['email'] ?? 'No registrado'); ?></span>
                    </div>
                    
                    <div class="card-info">
                        <label>Rol</label>
                        <span class="badge badge-info">
                            <?php 
                            $roles = ['admin' => 'Administrador', 'rrhh' => 'Recursos Humanos', 'empleado' => 'Empleado'];
                            echo $roles[$user_data['role']] ?? $user_data['role']; 
                            ?>
                        </span>
                    </div>
                    
                    <div class="card-info">
                        <label>Estado</label>
                        <span class="badge <?php echo $user_data['status'] === 'activo' ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo ucfirst($user_data['status']); ?>
                        </span>
                    </div>
                    
                    <div class="card-info">
                        <label>Departamento</label>
                        <span><?php echo htmlspecialchars($user_data['department'] ?? 'No asignado'); ?></span>
                    </div>
                    
                    <div class="card-info">
                        <label>Cargo</label>
                        <span><?php echo htmlspecialchars($user_data['position'] ?? 'No asignado'); ?></span>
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
                    
                    <div class="alert alert-info" style="margin-top: 1.5rem;">
                        ℹ️ Para cambiar tu email o rol, contacta al departamento de RRHH.
                    </div>
                </div>
            </div>

            <!-- Cambiar Contraseña -->
            <div class="card" style="max-width: 600px;">
                <h3>🔑 Seguridad</h3>
                <p style="color: var(--texto-secundario); margin-bottom: 1rem;">
                    Para configurar o cambiar tu método de autenticación biométrica, 
                    visita la sección de <a href="security.php" style="color: var(--resalte-primario);">Seguridad</a>.
                </p>
                <button class="btn btn-secondary" onclick="location.href='security.php'">
                    🔒 Ir a Seguridad
                </button>
            </div>
        </main>
    </div>

    <script src="assets/js/dashboard.js"></script>
</body>
</html>