<?php
// api/admin_asignacion_create.php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Use POST']);
    exit;
}

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) throw new Exception('JSON vacío o inválido.');

    // Limpiar y validar variables
    $persona_id = (int)($data['persona_id'] ?? 0);
    $horario_id = (int)($data['horario_id'] ?? 0);
    $desde = trim((string)($data['desde'] ?? ''));
    $hasta = trim((string)($data['hasta'] ?? ''));

    if ($persona_id <= 0 || $horario_id <= 0 || $desde === '') {
        throw new Exception('Faltan datos obligatorios (Empleado, Turno o Fecha de inicio).');
    }

    // Si la fecha "hasta" está vacía, la guardamos como NULL en la base de datos
    $hasta_val = ($hasta === '') ? null : $hasta;

    $db = db();
    
    // Preparar la consulta SQL
    $stmt = $db->prepare("INSERT INTO asignaciones_horarios (persona_id, horario_id, desde_fecha, hasta_fecha) VALUES (?, ?, ?, ?)");
    
    if (!$stmt) throw new Exception("Error SQL: " . $db->error);
    
    // iiss = integer, integer, string, string
    $stmt->bind_param('iiss', $persona_id, $horario_id, $desde, $hasta_val);
    
    if (!$stmt->execute()) {
        throw new Exception("Error al guardar asignación: " . $stmt->error);
    }
    
    echo json_encode(['success' => true]);
    
    $stmt->close();
    $db->close();

} catch (Throwable $e) {
    // El Airbag para evitar el Error 500
    http_response_code(200); 
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}