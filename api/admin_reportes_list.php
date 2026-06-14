<?php
// api/admin_reportes_list.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
session_start();

$ini = $_GET['ini'] ?? date('Y-m-d');
$fin = $_GET['fin'] ?? date('Y-m-d');

try {
    $db = db();
    // Consulta avanzada que une Asistencias con Personas y Dispositivos
    $query = "SELECT a.ts, p.nombre as empleado, p.area, a.tipo, d.nombre as dispositivo 
              FROM asistencias a
              JOIN personas p ON a.persona_id = p.id
              LEFT JOIN dispositivos d ON a.dispositivo_id = d.id
              WHERE DATE(a.ts) BETWEEN '$ini' AND '$fin'
              ORDER BY a.ts DESC";
    
    $res = $db->query($query);
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    echo json_encode(['success' => true, 'rows' => $rows]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}