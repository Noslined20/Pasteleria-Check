<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
require_once __DIR__ . '/../config/db.php';
session_start();
if (!($_SESSION['is_admin'] ?? false)) { echo json_encode(['success'=>false,'error'=>'No autorizado']); exit; }

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($in['id'] ?? 0);
$nombre = trim($in['nombre'] ?? '');
$ubic   = trim($in['ubicacion'] ?? '');

if ($id<=0 || $nombre===''){ echo json_encode(['success'=>false,'error'=>'Datos inválidos']); exit; }

try{
  $db = db();
  $st = $db->prepare("UPDATE dispositivos SET nombre=?, ubicacion=? WHERE id=? LIMIT 1");
  $st->bind_param('ssi',$nombre,$ubic,$id);
  $st->execute();
  $ok = $st->affected_rows>=0;
  $st->close(); $db->close();
  echo json_encode(['success'=>$ok]);
} catch(Throwable $e){
  echo json_encode(['success'=>false,'error'=>'DB error']);
}
