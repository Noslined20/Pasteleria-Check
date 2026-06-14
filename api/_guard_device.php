<?php
// api/_guard_device.php
declare(strict_types=1);
require_once __DIR__ . '/../config/boot_api.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/config.php';

/**
 * Lee el body y retorna JSON como array. Termina con 400 si no es válido.
 */
function require_json(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success'=>false,'error'=>'JSON inválido o vacío']);
        exit;
    }
    return $data;
}

/**
 * Verifica que el device_key (clave) exista en la BD y esté activo.
 * Retorna el array del dispositivo ['id'=>int, 'nombre'=>string].
 */
function require_valid_device(mysqli $conn, string $device_key): array {
    if ($device_key === '') {
        http_response_code(400);
        echo json_encode(['success'=>false,'error'=>'Falta la clave del dispositivo']);
        exit;
    }

    // CORRECCIÓN: Buscamos por la columna 'clave'
    $stmt = $conn->prepare("SELECT id, nombre, activo FROM dispositivos WHERE clave=? LIMIT 1");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success'=>false,'error'=>'Error DB: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param('s', $device_key);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // 1. Si no existe el dispositivo
    if (!$r) {
        http_response_code(401); // Unauthorized
        echo json_encode(['success'=>false,'error'=>'Dispositivo no autorizado (Clave incorrecta)']);
        exit;
    }

    // 2. Si existe pero está inactivo (activo = 0)
    if ((int)$r['activo'] !== 1) {
        http_response_code(403); // Forbidden
        echo json_encode(['success'=>false,'error'=>'Dispositivo desactivado por el administrador']);
        exit;
    }

    return $r;
}

/**
 * Valida firma HMAC del QR (firma = HMAC_SHA256(uid, QR_HMAC_SECRET)).
 * Asegúrate de que QR_HMAC_SECRET esté definido en config.php
 */
function hmac_ok(string $uid, string $firma): bool {
    // Si no has definido la constante en config.php, usa un valor temporal para probar
    $secret = defined('QR_HMAC_SECRET') ? QR_HMAC_SECRET : 'SECRETO_SUPER_SEGURO';
    
    $calc = hash_hmac('sha256', $uid, $secret);
    return hash_equals($calc, $firma); // timing-safe
}