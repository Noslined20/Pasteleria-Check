<?php
// api/admin_reportes_pdf.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

session_start();
if (!isset($_SESSION['is_admin'])) exit('No autorizado');

$ini = $_GET['ini'] ?? date('Y-m-d');
$fin = $_GET['fin'] ?? date('Y-m-d');

$db = db();
$res = $db->query("SELECT a.ts, p.nombre as empleado, p.area, a.tipo FROM asistencias a JOIN personas p ON a.persona_id = p.id WHERE DATE(a.ts) BETWEEN '$ini' AND '$fin' ORDER BY a.ts ASC");
$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Asistencia</title>
    <style>
        body { font-family: 'Inter', sans-serif; padding: 40px; color: #1e293b; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 20px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .title { font-size: 24px; font-weight: 800; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8fafc; text-align: left; padding: 12px; border-bottom: 2px solid #e2e8f0; font-size: 12px; text-transform: uppercase; }
        td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; }
        .in { background: #dcfce7; color: #166534; }
        .out { background: #fee2e2; color: #991b1b; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="background:#fff3cd; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #ffeeba;">
        💡 <b>Tip de Ingeniero:</b> Se ha abierto el diálogo de impresión. Selecciona <b>"Guardar como PDF"</b> en el destino para generar el archivo profesional.
    </div>

    <div class="header">
        <div>
            <div class="title">REPORTE DE ASISTENCIA</div>
            <div style="color:#64748b;">Periodo: <?= $ini ?> al <?= $fin ?></div>
        </div>
        <div style="text-align:right; font-size:12px; color:#94a3b8;">Generado el: <?= date('d/m/Y H:i') ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha y Hora</th>
                <th>Nombre del Empleado</th>
                <th>Área</th>
                <th>Movimiento</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($rows as $r): ?>
            <tr>
                <td><?= $r['ts'] ?></td>
                <td><b><?= $r['empleado'] ?></b></td>
                <td><?= $r['area'] ?></td>
                <td>
                    <span class="badge <?= $r['tipo'] === 'ENTRADA' ? 'in' : 'out' ?>">
                        <?= $r['tipo'] ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>