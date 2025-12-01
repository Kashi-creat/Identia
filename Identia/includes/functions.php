<?php
/**
 * Funciones principales del sistema
 * Identia HR
 */

/**
 * Obtener datos completos del usuario
 */
function getUserData($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.role,
            u.status,
            ep.first_name,
            ep.last_name,
            CONCAT(ep.first_name, ' ', ep.last_name) as full_name,
            ep.phone,
            ep.address,
            ep.department,
            ep.position,
            ep.hire_date
        FROM users u
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Obtener balance de vacaciones del usuario
 */
function getVacationBalance($pdo, $user_id, $year = null) {
    if ($year === null) {
        $year = date('Y');
    }
    
    $stmt = $pdo->prepare("
        SELECT * FROM vacation_balances 
        WHERE user_id = ? AND year = ?
    ");
    $stmt->execute([$user_id, $year]);
    $balance = $stmt->fetch();
    
    // Si no existe, crear uno nuevo
    if (!$balance) {
        $stmt = $pdo->prepare("
            INSERT INTO vacation_balances (user_id, total_days, used_days, year) 
            VALUES (?, 15, 0, ?)
        ");
        $stmt->execute([$user_id, $year]);
        
        return [
            'total_days' => 15,
            'used_days' => 0,
            'available_days' => 15,
            'year' => $year
        ];
    }
    
    return $balance;
}

/**
 * Obtener cantidad de mensajes no leídos
 */
function getUnreadMessagesCount($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM messages 
        WHERE receiver_id = ? AND is_read = 0
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['count'];
}

/**
 * Obtener cantidad de solicitudes pendientes
 */
function getPendingRequestsCount($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM requests 
        WHERE user_id = ? AND status = 'pendiente'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['count'];
}

/**
 * Obtener solicitudes recientes del usuario
 */
function getRecentRequests($pdo, $user_id, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT * FROM requests 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Solicitar vacaciones
 */
function requestVacation($pdo, $user_id, $data) {
    try {
        // Validar datos
        if (empty($data['start_date']) || empty($data['end_date'])) {
            return ['success' => false, 'message' => 'Debe especificar fecha de inicio y fin'];
        }
        
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $description = $data['description'] ?? '';
        
        // Calcular días solicitados
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $diff = $start->diff($end);
        $days_requested = $diff->days + 1;
        
        // Verificar días disponibles
        $balance = getVacationBalance($pdo, $user_id);
        
        if ($days_requested > $balance['available_days']) {
            return [
                'success' => false, 
                'message' => "No tienes suficientes días disponibles. Solicitaste: $days_requested días, Disponibles: {$balance['available_days']} días"
            ];
        }
        
        // Crear descripción automática si no hay
        if (empty($description)) {
            $description = "Solicitud de vacaciones del " . date('d/m/Y', strtotime($start_date)) . 
                          " al " . date('d/m/Y', strtotime($end_date)) . " ($days_requested días)";
        }
        
        // Insertar solicitud
        $stmt = $pdo->prepare("
            INSERT INTO requests (user_id, type, description, start_date, end_date, status) 
            VALUES (?, 'vacaciones', ?, ?, ?, 'pendiente')
        ");
        $stmt->execute([$user_id, $description, $start_date, $end_date]);
        
        // Crear notificación para RRHH/Admin
        notifyAdmins($pdo, $user_id, 'Nueva solicitud de vacaciones', $description);
        
        return [
            'success' => true, 
            'message' => "Solicitud de vacaciones enviada correctamente. Se solicitaron $days_requested días."
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al procesar la solicitud: ' . $e->getMessage()];
    }
}

/**
 * Enviar mensaje
 */
function sendMessage($pdo, $sender_id, $data) {
    try {
        if (empty($data['receiver_id']) || empty($data['subject']) || empty($data['body'])) {
            return ['success' => false, 'message' => 'Debe completar todos los campos'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, body) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $sender_id,
            $data['receiver_id'],
            $data['subject'],
            $data['body']
        ]);
        
        return ['success' => true, 'message' => 'Mensaje enviado correctamente'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al enviar el mensaje: ' . $e->getMessage()];
    }
}

/**
 * Crear solicitud general
 */
function createRequest($pdo, $user_id, $data) {
    try {
        if (empty($data['type']) || empty($data['description'])) {
            return ['success' => false, 'message' => 'Debe especificar el tipo y descripción'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO requests (user_id, type, description, start_date, end_date, status) 
            VALUES (?, ?, ?, ?, ?, 'pendiente')
        ");
        $stmt->execute([
            $user_id,
            $data['type'],
            $data['description'],
            $data['start_date'] ?? null,
            $data['end_date'] ?? null
        ]);
        
        // Notificar a administradores
        $type_labels = [
            'vacaciones' => 'Vacaciones',
            'permiso_ausencia' => 'Permiso de ausencia',
            'cambio_datos' => 'Cambio de datos',
            'otro' => 'Otra solicitud'
        ];
        
        $type_label = $type_labels[$data['type']] ?? 'Nueva solicitud';
        notifyAdmins($pdo, $user_id, $type_label, $data['description']);
        
        return ['success' => true, 'message' => 'Solicitud enviada correctamente'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al crear la solicitud: ' . $e->getMessage()];
    }
}

/**
 * Notificar a administradores
 */
function notifyAdmins($pdo, $user_id, $title, $message) {
    try {
        // Obtener usuario que hace la solicitud
        $user = getUserData($pdo, $user_id);
        $full_message = "El empleado {$user['full_name']} ha realizado: $message";
        
        // Obtener todos los admins y RRHH
        $stmt = $pdo->prepare("
            SELECT id FROM users 
            WHERE role IN ('admin', 'rrhh') AND status = 'activo'
        ");
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        // Crear notificación para cada admin
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link) 
            VALUES (?, 'request', ?, ?, '/admin/requests.php')
        ");
        
        foreach ($admins as $admin) {
            $stmt->execute([$admin['id'], $title, $full_message]);
        }
        
    } catch (Exception $e) {
        // Log error pero no interrumpir el flujo
        error_log("Error al notificar admins: " . $e->getMessage());
    }
}

/**
 * Obtener lista de usuarios para mensajes
 */
function getUsersForMessages($pdo, $current_user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            CONCAT(ep.first_name, ' ', ep.last_name) as name,
            ep.position,
            u.role
        FROM users u
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE u.id != ? AND u.status = 'activo'
        ORDER BY u.role, ep.first_name
    ");
    $stmt->execute([$current_user_id]);
    return $stmt->fetchAll();
}

/**
 * Obtener detalle de solicitud
 */
function getRequestDetail($pdo, $request_id, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            CONCAT(ep.first_name, ' ', ep.last_name) as user_name
        FROM requests r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE r.id = ? AND r.user_id = ?
    ");
    $stmt->execute([$request_id, $user_id]);
    return $stmt->fetch();
}

/**
 * Sanitizar entrada HTML
 */
function sanitize($input) {
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}

/**
 * Formatear fecha
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

// - - - - - - - ADMIN FUNCTIONS - - - - - - - //

/**
 * Obtener estadísticas generales para el admin dashboard
 */
function getAdminStats($pdo) {
    $stats = [];
    
    // Total de empleados
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'empleado'");
    $stats['total_employees'] = $stmt->fetch()['count'];
    
    // Empleados activos
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'empleado' AND status = 'activo'");
    $stats['active_employees'] = $stmt->fetch()['count'];
    
    // Empleados pendientes de activación
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'empleado' AND status = 'pendiente_activacion'");
    $stats['pending_activation'] = $stmt->fetch()['count'];
    
    // Solicitudes pendientes
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM requests WHERE status = 'pendiente'");
    $stats['pending_requests'] = $stmt->fetch()['count'];
    
    // Empleados de vacaciones hoy
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as count 
        FROM requests 
        WHERE type = 'vacaciones' 
        AND status = 'aprobado' 
        AND start_date <= ? 
        AND end_date >= ?
    ");
    $stmt->execute([$today, $today]);
    $stats['active_vacations'] = $stmt->fetch()['count'];
    
    // Solicitudes este mes
    $first_day = date('Y-m-01');
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM requests 
        WHERE created_at >= ?
    ");
    $stmt->execute([$first_day]);
    $stats['requests_this_month'] = $stmt->fetch()['count'];
    
    // Empleados nuevos este mes
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE role = 'empleado' AND created_at >= ?
    ");
    $stmt->execute([$first_day]);
    $stats['employees_this_month'] = $stmt->fetch()['count'];
    
    // Días de vacaciones aprobados este mes
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(DATEDIFF(end_date, start_date) + 1), 0) as total 
        FROM requests 
        WHERE type = 'vacaciones' 
        AND status = 'aprobado' 
        AND updated_at >= ?
    ");
    $stmt->execute([$first_day]);
    $stats['vacation_days_approved'] = $stmt->fetch()['total'];
    
    return $stats;
}

/**
 * Obtener solicitudes pendientes para el admin
 */
function getPendingRequestsForAdmin($pdo, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            CONCAT(ep.first_name, ' ', ep.last_name) as employee_name,
            ep.department,
            ep.position
        FROM requests r
        INNER JOIN users u ON r.user_id = u.id
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE r.status = 'pendiente'
        ORDER BY r.created_at ASC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Obtener todas las solicitudes con filtros
 */
function getAllRequests($pdo, $filters = []) {
    $where = ["1=1"];
    $params = [];
    
    if (isset($filters['status']) && $filters['status'] !== '') {
        $where[] = "r.status = ?";
        $params[] = $filters['status'];
    }
    
    if (isset($filters['type']) && $filters['type'] !== '') {
        $where[] = "r.type = ?";
        $params[] = $filters['type'];
    }
    
    if (isset($filters['user_id']) && $filters['user_id'] !== '') {
        $where[] = "r.user_id = ?";
        $params[] = $filters['user_id'];
    }
    
    if (isset($filters['date_from']) && $filters['date_from'] !== '') {
        $where[] = "DATE(r.created_at) >= ?";
        $params[] = $filters['date_from'];
    }
    
    if (isset($filters['date_to']) && $filters['date_to'] !== '') {
        $where[] = "DATE(r.created_at) <= ?";
        $params[] = $filters['date_to'];
    }
    
    $where_clause = implode(' AND ', $where);
    
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            CONCAT(ep.first_name, ' ', ep.last_name) as employee_name,
            ep.department,
            ep.position,
            u.email
        FROM requests r
        INNER JOIN users u ON r.user_id = u.id
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE $where_clause
        ORDER BY 
            CASE r.status 
                WHEN 'pendiente' THEN 1 
                WHEN 'aprobado' THEN 2 
                WHEN 'rechazado' THEN 3 
            END,
            r.created_at DESC
    ");
    
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Obtener empleados recientes
 */
function getRecentEmployees($pdo, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.status,
            u.created_at,
            CONCAT(ep.first_name, ' ', ep.last_name) as full_name,
            ep.department,
            ep.position
        FROM users u
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE u.role = 'empleado'
        ORDER BY u.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Aprobar solicitud
 */
function approveRequest($pdo, $request_id, $comment = '') {
    try {
        $pdo->beginTransaction();
        
        // Obtener la solicitud
        $stmt = $pdo->prepare("SELECT * FROM requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        if (!$request) {
            throw new Exception("Solicitud no encontrada");
        }
        
        // Actualizar solicitud
        $stmt = $pdo->prepare("
            UPDATE requests 
            SET status = 'aprobado', 
                admin_comment = ?, 
                updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$comment, $request_id]);
        
        // Si es solicitud de vacaciones, descontar días
        if ($request['type'] === 'vacaciones' && $request['start_date'] && $request['end_date']) {
            $start = new DateTime($request['start_date']);
            $end = new DateTime($request['end_date']);
            $days = $start->diff($end)->days + 1;
            
            $year = date('Y', strtotime($request['start_date']));
            
            // Verificar si existe balance para el año
            $stmt = $pdo->prepare("
                SELECT * FROM vacation_balances 
                WHERE user_id = ? AND year = ?
            ");
            $stmt->execute([$request['user_id'], $year]);
            $balance = $stmt->fetch();
            
            if ($balance) {
                $stmt = $pdo->prepare("
                    UPDATE vacation_balances 
                    SET used_days = used_days + ?,
                        available_days = total_days - (used_days + ?)
                    WHERE user_id = ? AND year = ?
                ");
                $stmt->execute([$days, $days, $request['user_id'], $year]);
            } else {
                // Crear balance si no existe
                $stmt = $pdo->prepare("
                    INSERT INTO vacation_balances (user_id, year, total_days, used_days, available_days)
                    VALUES (?, ?, 15, ?, ?)
                ");
                $stmt->execute([$request['user_id'], $year, $days, 15 - $days]);
            }
        }
        
        // Crear notificación para el empleado
        $message = "Tu solicitud ha sido aprobada";
        if ($comment) {
            $message .= ": " . $comment;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link) 
            VALUES (?, 'request_approved', 'Solicitud Aprobada', ?, '/requests.php')
        ");
        $stmt->execute([$request['user_id'], $message]);
        
        $pdo->commit();
        
        return ['success' => true, 'message' => 'Solicitud aprobada correctamente'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Error al aprobar solicitud: ' . $e->getMessage()];
    }
}

/**
 * Rechazar solicitud
 */
function rejectRequest($pdo, $request_id, $comment = '') {
    try {
        // Obtener la solicitud
        $stmt = $pdo->prepare("SELECT user_id FROM requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        if (!$request) {
            throw new Exception("Solicitud no encontrada");
        }
        
        // Actualizar solicitud
        $stmt = $pdo->prepare("
            UPDATE requests 
            SET status = 'rechazado', 
                admin_comment = ?, 
                updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$comment, $request_id]);
        
        // Crear notificación para el empleado
        $message = "Tu solicitud ha sido rechazada";
        if ($comment) {
            $message .= ". Motivo: " . $comment;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link) 
            VALUES (?, 'request_rejected', 'Solicitud Rechazada', ?, '/requests.php')
        ");
        $stmt->execute([$request['user_id'], $message]);
        
        return ['success' => true, 'message' => 'Solicitud rechazada'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al rechazar solicitud: ' . $e->getMessage()];
    }
}

/**
 * Obtener detalle completo de una solicitud para admin
 */
function getRequestDetailForAdmin($pdo, $request_id) {
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            CONCAT(ep.first_name, ' ', ep.last_name) as employee_name,
            ep.department,
            ep.position,
            ep.phone,
            u.email,
            u.username
        FROM requests r
        INNER JOIN users u ON r.user_id = u.id
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE r.id = ?
    ");
    $stmt->execute([$request_id]);
    return $stmt->fetch();
}

/**
 * Obtener todos los empleados activos
 */
function getAllActiveEmployees($pdo) {
    $stmt = $pdo->query("
        SELECT 
            u.id,
            u.username,
            u.email,
            CONCAT(ep.first_name, ' ', ep.last_name) as full_name,
            ep.department,
            ep.position
        FROM users u
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE u.role = 'empleado' AND u.status = 'activo'
        ORDER BY ep.first_name, ep.last_name
    ");
    return $stmt->fetchAll();
}

/**
 * Obtener balance de vacaciones de todos los empleados
 */
function getAllVacationBalances($pdo, $year = null) {
    if ($year === null) {
        $year = date('Y');
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            vb.*,
            CONCAT(ep.first_name, ' ', ep.last_name) as employee_name,
            ep.department,
            u.email
        FROM vacation_balances vb
        INNER JOIN users u ON vb.user_id = u.id
        LEFT JOIN employee_profiles ep ON u.id = ep.user_id
        WHERE vb.year = ? AND u.role = 'empleado' AND u.status = 'activo'
        ORDER BY ep.first_name, ep.last_name
    ");
    $stmt->execute([$year]);
    return $stmt->fetchAll();
}

/**
 * Desactivar empleado
 */
function deactivateEmployee($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET status = 'inactivo' WHERE id = ?");
        $stmt->execute([$user_id]);
        
        return ['success' => true, 'message' => 'Empleado desactivado correctamente'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al desactivar empleado: ' . $e->getMessage()];
    }
}

/**
 * Reactivar empleado
 */
function reactivateEmployee($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET status = 'activo' WHERE id = ?");
        $stmt->execute([$user_id]);
        
        return ['success' => true, 'message' => 'Empleado reactivado correctamente'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error al reactivar empleado: ' . $e->getMessage()];
    }
}