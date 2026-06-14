<?php
// api/api_device_status.php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$key = $_GET['device_key'] ?? '';

if ($key === '') {
    echo json_encode(['active' => false, 'error' => 'Clave vacía']);
    exit;
}

try {
    $db = db();
    
    // Verificamos si el dispositivo existe y si está marcado como activo
    $stmt = $db->prepare("SELECT activo FROM dispositivos WHERE clave = ? LIMIT 1");
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    if (!$res) {
        // Si no existe la clave, lo bloqueamos por seguridad
        echo json_encode(['active' => false, 'error' => 'Dispositivo no registrado']);
    } else {
        // Enviamos el estado real (1 = true, 0 = false)
        echo json_encode(['active' => (int)$res['activo'] === 1]);
    }
    
    $stmt->close();
    $db->close();

} catch (Throwable $e) {
    // Si hay error de red, por precaución no bloqueamos, 
    // pero podrías cambiarlo a false si quieres ser más estricto.
    echo json_encode(['active' => true, 'debug' => $e->getMessage()]);
}