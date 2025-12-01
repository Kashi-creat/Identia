<?php
/**
 * Configuración de la base de datos
 * Identia HR System
 */

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'identia');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8');

// Crear conexión PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // En producción, no mostrar detalles del error
    if (defined('DEBUG') && DEBUG === true) {
        die("Error de conexión a la base de datos: " . $e->getMessage());
    } else {
        die("Error de conexión a la base de datos. Por favor contacte al administrador.");
    }
}

// Configuración de zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');