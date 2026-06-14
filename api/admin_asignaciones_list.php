<?php
// api/admin_asignaciones_list.php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

try {
    $db = db();
    
    // 1. Obtener empleados activos para el menú desplegable (Select)
    $q1 = $db->query("SELECT id, nombre FROM personas WHERE activo = 1 ORDER BY nombre ASC");
    $personas = $q1 ? $q1->fetch_all(MYSQLI_ASSOC) : [];

    // 2. Obtener las asignaciones vigentes uniendo 3 tablas (Asignaciones, Personas y Horarios)
    $query = "SELECT a.id, a.desde_fecha, p.nombre, h.nombre as horario 
              FROM asignaciones_horarios a 
              JOIN personas p ON a.persona_id = p.id 
              JOIN horarios h ON a.horario_id = h.id 
              ORDER BY a.desde_fecha DESC";
              
    $q2 = $db->query($query);
    $vigentes = $q2 ? $q2->fetch_all(MYSQLI_ASSOC) : [];

    echo json_encode([
        'success' => true, 
        'personas' => $personas, 
        'vigentes' => $vigentes
    ]);
    
    $db->close();
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}