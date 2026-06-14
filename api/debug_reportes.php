<?php
// /api/debug_reportes.php   -- SUBE ESTE ARCHIVO y ejecútalo en tu navegador
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: text/plain; charset=utf-8');

echo "DEBUG REPORTES - inicio\n\n";

// 1) Sesión
session_start();
echo "SESSION is_admin: " . (($_SESSION['is_admin'] ?? false) ? 'TRUE' : 'FALSE') . "\n";

// 2) Comprobar autoload composer
$autoload = __DIR__ . '/../vendor/autoload.php';
echo "Comprobar vendor/autoload.php => " . ($autoload) . "\n";
echo "Existe vendor/autoload.php? " . (file_exists($autoload) ? "SI\n" : "NO\n");
if (file_exists($autoload)) {
    echo "Intentando require autoload...\n";
    try {
        require_once $autoload;
        echo "autoload OK\n";
    } catch (Throwable $e) {
        echo "Error require autoload: " . $e->getMessage() . "\n";
    }
}
echo "\n";

// 3) Conexión a BD
echo "Probando conexión DB...\n";
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
try {
    $db = db();
    echo "Conexión DB OK. Host: ".DB_HOST." DB: ".DB_NAME."\n";
    // describir tablas importantes
    $tables = ['asistencias','personas','dispositivos','usuarios_admin'];
    foreach ($tables as $t) {
        $res = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($t)."'");
        echo "Existe tabla `$t`? " . ($res->num_rows ? "SI\n" : "NO\n");
    }
} catch (Throwable $e) {
    echo "Error conectando a DB: " . $e->getMessage() . "\n";
    exit;
}
echo "\n";

// 4) Probar una consulta corta (primeras 5 filas de asistencias)
echo "Probando SELECT en `asistencias` (5 filas):\n";
try {
    $q = $db->query("SELECT * FROM asistencias LIMIT 5");
    if ($q === false) {
        echo "Query falla: " . $db->error . "\n";
    } else {
        $rows = $q->fetch_all(MYSQLI_ASSOC);
        echo "Filas devueltas: " . count($rows) . "\n";
        foreach ($rows as $i => $r) {
            echo "Fila ".($i+1).": " . json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
        }
    }
} catch (Throwable $e) {
    echo "Excepción consulta: " . $e->getMessage() . "\n";
}

echo "\n";

// 5) Probar generar PDF/Excel HEAD (solo acceso)
$u_pdf  = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/api/admin_reportes_pdf.php?ini=' . date('Y-m-01') . '&fin=' . date('Y-m-d');
$u_xlsx = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/api/admin_reportes_excel.php?ini=' . date('Y-m-01') . '&fin=' . date('Y-m-d');
echo "URL PDF test: $u_pdf\n";
echo "URL XLSX test: $u_xlsx\n";
echo "Puedes abrir esas dos URLs en otra pestaña (en la misma sesión) y revisar Network/Logs.\n";

echo "\nFIN DEBUG\n";
