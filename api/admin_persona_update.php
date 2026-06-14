<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
require_once __DIR__ . '/../config/db.php';
session_start();
if (!($_SESSION['is_admin'] ?? false)) { echo json_encode(['success'=>false,'error'=>'No autorizado']); exit; }

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($input['id'] ?? 0);
$nombre = trim($input['nombre'] ?? '');
$area   = trim($input['area'] ?? '');
$puesto = trim($input['puesto'] ?? '');

if ($id<=0 || $nombre===''){ echo json_encode(['success'=>false,'error'=>'Datos inválidos']); exit; }

try{
  $db = db();
  $st = $db->prepare("UPDATE personas SET nombre=?, area=?, puesto=? WHERE id=? LIMIT 1");
  $st->bind_param('sssi', $nombre, $area, $puesto, $id);
  $st->execute();
  $ok = $st->affected_rows >= 0;
  $st->close();
  $db->close();
  echo json_encode(['success'=>$ok]);
} catch(Throwable $e){
  echo json_encode(['success'=>false,'error'=>'DB error']);
}
