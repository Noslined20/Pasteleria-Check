<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
require_once __DIR__ . '/../config/db.php';
session_start();
if (!($_SESSION['is_admin'] ?? false)) { echo json_encode(['success'=>false,'error'=>'No autorizado']); exit; }

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($input['id'] ?? 0);
if ($id<=0){ echo json_encode(['success'=>false,'error'=>'ID inválido']); exit; }

try{
  $db = db();

  // ¿Tiene asistencias ligadas?
  $chk = $db->prepare("SELECT COUNT(*) c FROM asistencias WHERE persona_id=?");
  $chk->bind_param('i',$id); $chk->execute();
  $c = (int)($chk->get_result()->fetch_assoc()['c'] ?? 0);
  $chk->close();

  if ($c > 0) {
    // Política segura: no borrar si hay historial; sugiere inactivar.
    echo json_encode(['success'=>false,'error'=>'No se puede eliminar: hay asistencias ligadas. Inactiva la persona.']);
    $db->close(); exit;
  }

  $st = $db->prepare("DELETE FROM personas WHERE id=? LIMIT 1");
  $st->bind_param('i',$id); $st->execute(); $ok = $st->affected_rows>0; $st->close();
  $db->close();
  echo json_encode(['success'=>$ok]);
} catch(Throwable $e){
  echo json_encode(['success'=>false,'error'=>'DB error']);
}
