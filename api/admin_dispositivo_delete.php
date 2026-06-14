<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
require_once __DIR__ . '/../config/db.php';
session_start();

if (!($_SESSION['is_admin'] ?? false)) { 
    echo json_encode(['success'=>false,'error'=>'No autorizado']); 
    exit; 
}

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($in['id'] ?? 0);

if ($id <= 0){ 
    echo json_encode(['success'=>false,'error'=>'ID inválido']); 
    exit; 
}

try {
    $db = db();

    // 1. VERIFICAR SI TIENE HISTORIAL (Descomentado y mejorado)
    $chk = $db->prepare("SELECT COUNT(*) as c FROM asistencias WHERE dispositivo_id=?");
    $chk->bind_param('i', $id); 
    $chk->execute();
    $res = $chk->get_result()->fetch_assoc();
    $c = (int)($res['c'] ?? 0); 
    $chk->close();

    if ($c > 0) { 
        $db->close(); 
        // Avisamos al usuario por qué no se puede
        echo json_encode([
            'success'=>false,
            'error'=>"No se puede eliminar: Este dispositivo tiene asistencias registradas. Mejor desactívalo."
        ]); 
        exit; 
    }

    // 2. SI NO TIENE HISTORIAL, PROCEDER A BORRAR
    $st = $db->prepare("DELETE FROM dispositivos WHERE id=? LIMIT 1");
    $st->bind_param('i', $id);
    $st->execute();
    
    if ($st->affected_rows > 0) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false, 'error'=>'No se encontró el dispositivo o ya fue eliminado']);
    }
    
    $st->close(); 
    $db->close();

} catch(Throwable $e) {
    // Mostrar el error real para que sepas qué pasa
    echo json_encode(['success'=>false, 'error'=>'Error DB: ' . $e->getMessage()]);
}