<?php
// api/admin_horarios_list.php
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
    
    // Traemos todos los horarios ordenados alfabéticamente
    $res = $db->query("SELECT id, nombre, entrada_hhmm, salida_hhmm, tolerancia_min, descanso_min FROM horarios ORDER BY nombre ASC");
    
    if (!$res) {
        throw new Exception("Error al consultar horarios: " . $db->error);
    }
    
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['success' => true, 'rows' => $rows]);
    
    $db->close();
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}