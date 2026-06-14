<?php
// config/config.php
declare(strict_types=1);

// 1. Zona horaria del sistema (Cámbiala según el estado del cliente si es necesario)
date_default_timezone_set('America/Mexico_City');

// 2. ====== DETECCIÓN AUTOMÁTICA DE ENTORNO ======
// Esto verifica si estás corriendo el proyecto en tu computadora (localhost) o en un servidor web real.
$isLocalhost = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']) || $_SERVER['SERVER_NAME'] === 'localhost';

if ($isLocalhost) {
    // Credenciales para tu computadora (XAMPP, Laragon, etc.)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root'); // Usuario por defecto en local
    define('DB_PASS', '');     // Contraseña por defecto en local (suele estar vacía)
    define('DB_NAME', 'checador_demo'); // Nombre de la BD que crearemos en tu entorno local

    // Detectar si el proyecto está en una subcarpeta (ej. localhost/checador/)
    $folderPath = '/checador'; // CAMBIA ESTO si tu carpeta en htdocs se llama diferente
    define('BASE_URL', 'http://localhost' . $folderPath);
} else {
    // Credenciales para Producción (El servidor del nuevo cliente)
    define('DB_HOST', 'localhost'); // En la mayoría de hostings (Hostinger, cPanel) es localhost
    define('DB_USER', 'usuario_db_cliente');
    define('DB_PASS', 'password_db_cliente');
    define('DB_NAME', 'nombre_db_cliente');

    // Autodetectar el dominio real en producción usando HTTPS
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    define('BASE_URL', $protocol . "://" . $_SERVER['HTTP_HOST']); 
}

// 3. ====== SEGURIDAD QR ======
// Esta es la llave maestra para los QRs. 
// En una instalación nueva de un cliente, te recomiendo cambiar esta frase.
define('QR_HMAC_SECRET', 'LLAVE_SECRETA_CHEKADOR_V3_2026_MX');

// Puedes agregar más configuraciones globales aquí en el futuro (ej. Nombre de la empresa)
define('APP_NAME', 'Sistema de Asistencia Pro');