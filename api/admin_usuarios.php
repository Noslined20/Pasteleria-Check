<?php
// /api/admin_usuarios.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

session_start();
if (!($_SESSION['is_admin'] ?? false)) {
  echo json_encode(['success'=>false, 'error'=>'No autorizado']); 
  exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  $method = $_SERVER['REQUEST_METHOD'];

  if ($method === 'GET') {
    // ============ LISTAR ============
    $db = db();
    $rs = $db->query("SELECT id, usuario, activo, creado_ts FROM usuarios_admin ORDER BY usuario");
    $rows = [];
    while ($r = $rs->fetch_assoc()) { 
      $rows[] = $r; 
    }
    $db->close();
    echo json_encode(['success'=>true, 'rows'=>$rows]); 
    exit;
  }

  if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true) ?? [];
    $op  = $in['op'] ?? '';

    if ($op === 'create') {
      // ============ CREAR ============
      $usuario = trim($in['usuario'] ?? '');
      $pass    = (string)($in['pass'] ?? '');
      if ($usuario === '' || $pass === '') {
        echo json_encode(['success'=>false,'error'=>'Usuario y contraseña requeridos']); 
        exit;
      }

      $db = db();
      // Ver si ya existe
      $st = $db->prepare("SELECT id FROM usuarios_admin WHERE usuario=? LIMIT 1");
      $st->bind_param('s',$usuario);
      $st->execute();
      $existe = $st->get_result()->fetch_assoc();
      $st->close();
      if ($existe) {
        $db->close();
        echo json_encode(['success'=>false,'error'=>'Ese usuario ya existe']); 
        exit;
      }

      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $st = $db->prepare("INSERT INTO usuarios_admin (usuario, pass_hash, activo) VALUES (?,?,1)");
      $st->bind_param('ss',$usuario,$hash);
      $st->execute();
      $st->close(); 
      $db->close();
      echo json_encode(['success'=>true]); 
      exit;
    }

    if ($op === 'reset_pass') {
      // ============ CAMBIAR CONTRASEÑA ============
      $id   = (int)($in['id'] ?? 0);
      $pass = (string)($in['pass'] ?? '');
      if ($id<=0 || $pass==='') {
        echo json_encode(['success'=>false,'error'=>'Datos inválidos']); 
        exit;
      }
      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $db = db();
      $st = $db->prepare("UPDATE usuarios_admin SET pass_hash=? WHERE id=? LIMIT 1");
      $st->bind_param('si',$hash,$id);
      $st->execute();
      $st->close(); 
      $db->close();
      echo json_encode(['success'=>true]); 
      exit;
    }

    if ($op === 'toggle') {
      // ============ ACTIVAR/DESACTIVAR ============
      $id = (int)($in['id'] ?? 0);
      if ($id<=0) { 
        echo json_encode(['success'=>false,'error'=>'ID inválido']); 
        exit; 
      }

      $db = db();
      // ¿cuántos activos hay?
      $rs = $db->query("SELECT COUNT(*) c FROM usuarios_admin WHERE activo=1");
      $cAct = (int)($rs->fetch_assoc()['c'] ?? 0);

      // ¿estado actual de este?
      $st = $db->prepare("SELECT activo FROM usuarios_admin WHERE id=?");
      $st->bind_param('i',$id);
      $st->execute();
      $r = $st->get_result()->fetch_assoc();
      $st->close();
      if (!$r) {
        $db->close(); 
        echo json_encode(['success'=>false,'error'=>'Usuario no existe']); 
        exit;
      }
      $activoActual = (int)$r['activo'];

      if ($activoActual === 1 && $cAct <= 1) {
        $db->close();
        echo json_encode(['success'=>false,'error'=>'No puedes desactivar el último usuario activo']); 
        exit;
      }

      $st = $db->prepare("UPDATE usuarios_admin SET activo = 1 - activo WHERE id=? LIMIT 1");
      $st->bind_param('i',$id);
      $st->execute();
      $st->close(); 
      $db->close();
      echo json_encode(['success'=>true]); 
      exit;
    }

    if ($op === 'delete') {
      // ============ ELIMINAR ============
      $id = (int)($in['id'] ?? 0);
      if ($id<=0) { 
        echo json_encode(['success'=>false,'error'=>'ID inválido']); 
        exit; 
      }

      // No te dejes borrar a ti mismo (para no quedarte fuera)
      if (($_SESSION['admin_id'] ?? 0) == $id) {
        echo json_encode(['success'=>false,'error'=>'No puedes eliminar tu propio usuario']); 
        exit;
      }

      $db = db();
      // ¿cuántos activos hay?
      $rs = $db->query("SELECT COUNT(*) c FROM usuarios_admin WHERE activo=1");
      $cAct = (int)($rs->fetch_assoc()['c'] ?? 0);

      // Si el que vas a borrar está activo y es el único, evita
      $st = $db->prepare("SELECT activo FROM usuarios_admin WHERE id=?");
      $st->bind_param('i',$id);
      $st->execute();
      $r = $st->get_result()->fetch_assoc();
      $st->close();
      if (!$r) { 
        $db->close(); 
        echo json_encode(['success'=>false,'error'=>'Usuario no existe']); 
        exit; 
      }

      if ((int)$r['activo'] === 1 && $cAct <= 1) {
        $db->close();
        echo json_encode(['success'=>false,'error'=>'No puedes eliminar el único usuario activo']); 
        exit;
      }

      $st = $db->prepare("DELETE FROM usuarios_admin WHERE id=? LIMIT 1");
      $st->bind_param('i',$id);
      $st->execute();
      $st->close(); 
      $db->close();
      echo json_encode(['success'=>true]); 
      exit;
    }

    echo json_encode(['success'=>false,'error'=>'Operación no válida']); 
    exit;
  }

  echo json_encode(['success'=>false,'error'=>'Método no soportado']); 
  exit;

} catch (Throwable $e) {
  error_log('admin_usuarios.php ERROR: '.$e->getMessage());
  echo json_encode(['success'=>false,'error'=>'Error interno']); 
  exit;
}
