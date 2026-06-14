<?php
// api/admin_horario_create.php
declare(strict_types=1);

// Estas dos líneas obligan a PHP a mostrar los errores en vez de dar "Error 500"
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

// Aseguramos que la respuesta siempre sea leída como JSON
header('Content-Type: application/json; charset=utf-8');

session_start();

// 1. Validar Seguridad
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método no permitido. Use POST.']);
    exit;
}

try {
    // 2. Leer los datos enviados por Javascript (Fetch)
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('El JSON recibido está vacío o es inválido.');
    }

    // 3. Extraer y limpiar variables
    $nombre = trim((string)($data['nombre'] ?? ''));
    $entrada = trim((string)($data['entrada'] ?? ''));
    $salida = trim((string)($data['salida'] ?? ''));
    $tolerancia = (int)($data['tolerancia'] ?? 15);
    $descanso = (int)($data['descanso'] ?? 60);

    if ($nombre === '' || $entrada === '' || $salida === '') {
        throw new Exception('Faltan datos obligatorios (Nombre, Entrada o Salida).');
    }

    // 4. Conectar a la Base de Datos
    $db = db();
    
    // 5. Preparar la consulta SQL (Protección contra Inyección SQL)
    // Usamos los nombres exactos de las columnas que creamos en tu base de datos
    $stmt = $db->prepare("INSERT INTO horarios (nombre, entrada_hhmm, salida_hhmm, tolerancia_min, descanso_min) VALUES (?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        throw new Exception("Error en prepare SQL: " . $db->error);
    }
    
    // Las letras 'sssii' significan: String, String, String, Integer, Integer
    $stmt->bind_param('sssii', $nombre, $entrada, $salida, $tolerancia, $descanso);
    
    if (!$stmt->execute()) {
        throw new Exception("Error al guardar en la base de datos: " . $stmt->error);
    }
    
    // 6. ¡Éxito!
    echo json_encode(['success' => true]);
    
    $stmt->close();
    $db->close();

} catch (Throwable $e) {
    // EL AIRBAG: Si algo de arriba falla (incluso errores críticos), 
    // forzamos a PHP a devolver un JSON con el error exacto en lugar de un 500.
    http_response_code(200); 
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}