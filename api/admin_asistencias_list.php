<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
session_start();
require_once __DIR__ . '/../config/db.php';

if (!($_SESSION['is_admin']??false)) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'No autorizado']); exit; }

$fecha = (string)($_GET['fecha'] ?? date('Y-m-d'));
$persona = trim((string)($_GET['persona'] ?? ''));
$disp = (int)($_GET['dispositivo_id'] ?? 0);

$sql = "SELECT a.id,a.tipo,a.ts,p.nombre,IFNULL(d.nombre,'-') disp, d.id did
        FROM asistencias a
        JOIN personas p ON p.id=a.persona_id
        LEFT JOIN dispositivos d ON d.id=a.dispositivo_id
        WHERE DATE(a.ts)=? ";
$types = 's'; $params = [$fecha];
if ($persona !== '') { $sql .= " AND p.nombre LIKE ? "; $types .= 's'; $params[] = "%{$persona}%"; }
if ($disp>0) { $sql .= " AND a.dispositivo_id=? "; $types .= 'i'; $params[] = $disp; }
$sql .= " ORDER BY a.ts DESC";

try {
  $conn = db(); $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$params); $stmt->execute();
  $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  // también mandamos lista de dispositivos para el filtro
  $res2 = $conn->query("SELECT id,nombre FROM dispositivos ORDER BY nombre ASC");
  $disps = $res2->fetch_all(MYSQLI_ASSOC); $res2->close(); $conn->close();
  echo json_encode(['success'=>true,'rows'=>$rows,'dispositivos'=>$disps]);
}catch(Throwable $e){
  http_response_code(500); echo json_encode(['success'=>false,'error'=>'Error al listar']);
}
