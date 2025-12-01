    <?php
    session_start();
    require_once 'config/database.php';
    require_once 'includes/functions.php';
    require 'db.php';

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $user_data = getUserData($pdo, $user_id);

    /* crear empleado */
    $mensaje = '';
    $tipo = '';
    $token = '';
    $username = '';

    // Procesar el formulario cuando se envía
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $nombre   = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $departamento = trim($_POST['departamento'] ?? '');
        $puesto = trim($_POST['puesto'] ?? '');
        
        // Validaciones
        if (empty($username) || empty($nombre) || empty($apellido) || empty($email)) {
            $mensaje = "Todos los campos obligatorios deben completarse";
            $tipo = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = "Email inválido";
            $tipo = 'error';
        } else {
            // Generar Token de Invitación
            $token = bin2hex(random_bytes(16)); 
            
            try {
                // Verificar si el usuario ya existe
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    throw new Exception("El usuario o email ya existe");
                }
                
                // Insertar Usuario
                $stmt = $pdo->prepare("INSERT INTO users (username, email, role, status, registration_token) VALUES (?, ?, 'empleado', 'pendiente_activacion', ?)");
                $stmt->execute([$username, $email, $token]);
                
                $userId = $pdo->lastInsertId();

                // Crear Ficha de Empleado
                $stmtProfile = $pdo->prepare("INSERT INTO employee_profiles (user_id, first_name, last_name, department, position) VALUES (?, ?, ?, ?, ?)");
                $stmtProfile->execute([$userId, $nombre, $apellido, $departamento, $puesto]);

                $mensaje = "Empleado creado exitosamente";
                $tipo = 'success';
                
            } catch (Exception $e) {
                $mensaje = "Error: " . $e->getMessage();
                $tipo = 'error';
                $token = '';
            }
        }
    }
    ?>

    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Crear Empleado - Identia HR</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/dashboard.css">
    </head>
    <body>
        <button class="menu-toggle" onclick="toggleMenu()">☰</button>

        <div class="dashboard-container">
            <?php include 'includes/sidebar.php'; ?>

            <main class="main-content">
                <header class="main-header">
                    <h1>➕ Crear Nuevo Empleado</h1>
                </header>

                <div class="form-container">
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?= $tipo ?>">
                        <?= $tipo === 'success' ? '✅' : '❌' ?> <?= htmlspecialchars($mensaje) ?>
                    </div>
                <?php endif; ?>

                <?php if ($tipo === 'success' && $token): ?>
                    <div class="token-display">
                        <h3>📧 Código de Invitación Generado</h3>
                        <div class="token-code" id="tokenCode"><?= $token ?></div>
                        <button class="copy-btn" onclick="copiarToken()">📋 Copiar Código</button>
                    </div>

                    <div class="info-box">
                        <strong>🎯 Próximos pasos:</strong><br>
                        1. Envía este código al empleado <strong><?= htmlspecialchars($username) ?></strong><br>
                        2. O usa el botón de enviar invitación en el panel de empleados<br>
                        3. El empleado debe activar su cuenta desde su dispositivo móvil
                    </div>

                    <div class="actions">
                        <button onclick="window.location.href='admin_panel_empleados.php'" class="btn">
                            👥 Ver Todos los Empleados
                        </button>
                        <button onclick="window.location.reload()" class="btn btn-secondary">
                            ➕ Crear Otro
                        </button>
                    </div>
                
                <?php else: ?>
                <form id="newEmployee" class="modal-form" method="POST" action="">
            
                    <div class="form-group">
                        <label for="newEmployee_name">Nombre *</label>
                        <input type="text" id="newEmployee_name" name="nombre" placeholder="Ej: Juan" required class="form-control"
                            value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">                   
                    </div>
                    
                    <div class="form-group">
                        <label for="newEmployee_lastname">Apellido *</label>
                        <input type="text" id="newEmployee_lastname" name="apellido" placeholder="Ej: Pérez" required class="form-control"
                            value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="newEmployee_username">Usuario *</label>
                        <input type="text" id="newEmployee_username" name="username" placeholder="Ej: jperez" required class="form-control"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            pattern="[a-zA-Z0-9]+" title="Solo letras y números, sin espacios">
                    </div>
                    
                    <div class="form-group">
                        <label for="newEmployee_email">Email *</label>
                        <input type="email" id="newEmployee_email" name="email" placeholder="Ej: juan@identia.com" required class="form-control"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="newEmployee_department">Departamento *</label>
                        <input type="text" id="newEmployee_department" name="departamento" placeholder="Ej: Recursos Humanos" required class="form-control"
                            value="<?= htmlspecialchars($_POST['departamento'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="newEmployee_workstation">Puesto *</label>
                        <input type="text" id="newEmployee_workstation" name="puesto" placeholder="Ej: Analista de RRHH" required class="form-control"
                            value="<?= htmlspecialchars($_POST['puesto'] ?? '') ?>">
                    </div>

                    
                    <div class="modal-footer">
                        <button type="button" onclick="window.location.href='admin_panel_empleados.php'" class="btn btn-secondary">← Volver al Panel</button>
                        <button type="submit" class="btn btn-primary">✅ Crear Empleado</button>
                    </div>
                </form>
                <?php endif; ?>
        
        <script>
            function copiarToken() {
                const token = document.getElementById('tokenCode').textContent;
                navigator.clipboard.writeText(token).then(() => {
                    const btn = event.target;
                    const originalText = btn.textContent;
                    btn.textContent = '✓ Copiado!';
                    btn.style.background = '#059669';
                    setTimeout(() => {
                        btn.textContent = originalText;
                        btn.style.background = '#10b981';
                    }, 2000);
                });
            }
        </script>
    </body>
    </html>