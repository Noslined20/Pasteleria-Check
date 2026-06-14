<?php
// /api/admin_dispositivos_list.php
declare(strict_types=1);

// Cabecera JSON y sin warnings mezclados
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
session_start();

// Autorización
if (!($_SESSION['is_admin'] ?? false)) {
  echo json_encode(['success'=>false,'error'=>'No autorizado']); exit;
}

// Levanta excepciones de mysqli
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function table_exists(mysqli $db, string $name): bool {
  $st = $db->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
  $st->bind_param('s',$name);
  $st->execute();
  $ok = (bool)$st->get_result()->fetch_row();
  $st->close();
  return $ok;
}

try {
  // Conexión
  $db = db(); // asegúrate que en db.php apunta a grupoac2023_Proyecto
  $db->set_charset('utf8mb4');

  // ¿Existe la tabla?
  if (!table_exists($db,'dispositivos')) {
    echo json_encode([
      'success'=>true,
      'rows'=>[],
      'note'=>'Tabla dispositivos no existe en la BD actual'
    ]);
    $db->close(); exit;
  }

  // Consulta
  $rows = [];
  $rs = $db->query("SELECT id, nombre, ubicacion, clave, activo FROM dispositivos ORDER BY nombre");
  while ($r = $rs->fetch_assoc()) $rows[] = $r;
  $db->close();

  echo json_encode(['success'=>true,'rows'=>$rows]); exit;

} catch (Throwable $e) {
  // NO rompemos la UI: devolvemos success:true con nota
  error_log('admin_dispositivos_list.php ERROR: '.$e->getMessage());
  echo json_encode([
    'success'=>true,
    'rows'=>[],
    'note'=>'API degradado: '.$e->getMessage()
  ]);
  exit;
}
