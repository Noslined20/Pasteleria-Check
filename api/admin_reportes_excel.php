<?php
// api/admin_reportes_excel.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

session_start();
if (!isset($_SESSION['is_admin'])) exit('No autorizado');

$ini = $_GET['ini'] ?? date('Y-m-d');
$fin = $_GET['fin'] ?? date('Y-m-d');

try {
    $db = db();
    $query = "SELECT a.ts, p.nombre as empleado, p.area, a.tipo, d.nombre as dispositivo 
              FROM asistencias a
              JOIN personas p ON a.persona_id = p.id
              LEFT JOIN dispositivos d ON a.dispositivo_id = d.id
              WHERE DATE(a.ts) BETWEEN '$ini' AND '$fin'
              ORDER BY a.ts ASC";
    $res = $db->query($query);
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    // CABECERAS PARA FORZAR DESCARGA DE EXCEL
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=Reporte_Asistencia_{$ini}_{$fin}.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    // Construcción de la tabla para Excel
    echo "<table border='1'>";
    echo "<tr><th colspan='4' style='background:#2563eb; color:#ffffff; font-size:16px;'>REPORTE DE ASISTENCIA ($ini al $fin)</th></tr>";
    echo "<tr style='background:#f1f5f9;'><th>FECHA/HORA</th><th>EMPLEADO</th><th>TIPO</th><th>DISPOSITIVO</th></tr>";
    
    foreach ($rows as $r) {
        $color = ($r['tipo'] === 'ENTRADA') ? '#166534' : '#991b1b';
        echo "<tr>";
        echo "<td>{$r['ts']}</td>";
        echo "<td>" . utf8_decode($r['empleado']) . "</td>";
        echo "<td style='color:$color; font-weight:bold;'>{$r['tipo']}</td>";
        echo "<td>" . utf8_decode($r['dispositivo'] ?? '---') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    $db->close();
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage();
}