<?php
// api/admin_dashboard_stats.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['is_admin'])) { echo json_encode(['success'=>false]); exit; }

try {
    $db = db();
    $hoy = date('Y-m-d');

    // 1. Contar Personas Activas
    $res1 = $db->query("SELECT COUNT(*) as total FROM personas WHERE activo = 1");
    $totalPersonas = $res1->fetch_assoc()['total'];

    // 2. Contar Asistencias de hoy
    $res2 = $db->query("SELECT COUNT(*) as total FROM asistencias WHERE DATE(ts) = '$hoy'");
    $totalHoy = $res2->fetch_assoc()['total'];

    // 3. Contar Dispositivos Activos
    $res3 = $db->query("SELECT COUNT(*) as total FROM dispositivos WHERE activo = 1");
    $totalDisp = $res3->fetch_assoc()['total'];

    // 4. Contar Horarios creados
    $res4 = $db->query("SELECT COUNT(*) as total FROM horarios");
    $totalHorarios = $res4->fetch_assoc()['total'];

    echo json_encode([
        'success' => true,
        'stats' => [
            'personas' => $totalPersonas,
            'asistencias' => $totalHoy,
            'dispositivos' => $totalDisp,
            'horarios' => $totalHorarios
        ]
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}