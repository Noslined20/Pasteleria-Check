<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
session_start(); require_once __DIR__ . '/../config/db.php';
if (!($_SESSION['is_admin']??false)) { http_response_code(401); echo json_encode(['success'=>false]); exit; }

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$id=(int)($data['id']??0); $activo=(int)($data['activo']??0);
if($id<=0){ http_response_code(400); echo json_encode(['success'=>false]); exit; }

try{ $c=db(); $st=$c->prepare("UPDATE horarios SET activo=? WHERE id=?"); $st->bind_param('ii',$activo,$id); $st->execute(); $st->close(); $c->close(); echo json_encode(['success'=>true]); }
catch(Throwable $e){ http_response_code(500); echo json_encode(['success'=>false]); }
