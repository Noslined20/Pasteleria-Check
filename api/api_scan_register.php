<?php
// api/api_scan_register.php
declare(strict_types=1);

// Apagamos los errores en pantalla para que no rompan el formato JSON
error_reporting(0);
ini_set('display_errors', '0');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

// Este archivo no usa sesión de admin, porque lo usa la tablet (kiosko)
// La seguridad se basa en la 'device_key' (Clave del dispositivo)

try {
    // 1. Recibir los datos enviados por la cámara (JS)
    $input = json_decode(file_get_contents('php://input'), true);
    
    $device_key = trim((string)($input['device_key'] ?? ''));
    $payload    = trim((string)($input['payload'] ?? ''));

    if ($device_key === '' || $payload === '') {
        throw new Exception("Faltan credenciales o no se leyó el QR correctamente.");
    }

    $db = db();

    // 2. Validar que el dispositivo (Tablet/Kiosko) esté registrado y activo
    $stmt = $db->prepare("SELECT id, nombre, activo FROM dispositivos WHERE clave = ? LIMIT 1");
    $stmt->bind_param('s', $device_key);
    $stmt->execute();
    $device = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$device) {
        throw new Exception("Dispositivo no autorizado.");
    }
    if ((int)$device['activo'] !== 1) {
        throw new Exception("Este kiosko ha sido desactivado por el administrador.");
    }

    // 3. Descifrar el QR. 
    // Dependiendo de cómo generaste el QR, a veces viene como "CHK1|UID|FIRMA" o solo el "UID".
    // Vamos a extraer el UID de manera inteligente.
    $partes = explode('|', $payload);
    $uid = (count($partes) >= 2 && $partes[0] === 'CHK1') ? $partes[1] : $payload;

    // 4. Buscar al empleado por su UID
    $stmt = $db->prepare("SELECT id, nombre, activo FROM personas WHERE persona_uid = ? LIMIT 1");
    $stmt->bind_param('s', $uid);
    $stmt->execute();
    $persona = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$persona) {
        throw new Exception("Código QR inválido o empleado no encontrado.");
    }
    if ((int)$persona['activo'] !== 1) {
        throw new Exception("Acceso denegado: Empleado inactivo.");
    }

    // 5. Lógica de Entrada / Salida
    // Buscamos cuál fue el ÚLTIMO registro de esta persona el día de hoy
    $hoy = date('Y-m-d');
    $stmt = $db->prepare("SELECT tipo FROM asistencias WHERE persona_id = ? AND DATE(ts) = ? ORDER BY ts DESC LIMIT 1");
    $stmt->bind_param('is', $persona['id'], $hoy);
    $stmt->execute();
    $ultimo_registro = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Si no hay registros hoy, o el último fue SALIDA -> Toca ENTRADA.
    // Si el último registro fue ENTRADA -> Toca SALIDA.
    $tipo = 'ENTRADA';
    if ($ultimo_registro && $ultimo_registro['tipo'] === 'ENTRADA') {
        $tipo = 'SALIDA';
    }

    // 6. Guardar la asistencia
    $stmt = $db->prepare("INSERT INTO asistencias (persona_id, dispositivo_id, tipo) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $persona['id'], $device['id'], $tipo);
    
    if (!$stmt->execute()) {
        throw new Exception("Error al guardar el registro en la base de datos.");
    }
    $stmt->close();

    // 7. Responder con éxito para que la pantalla se ponga verde
    echo json_encode([
        'success' => true,
        'persona' => $persona['nombre'],
        'tipo'    => $tipo,
        'hora'    => date('h:i A') // Ejemplo: 08:30 AM
    ]);

    $db->close();

} catch (Throwable $e) {
    echo json_encode([
        'success' => false, 
        'error'   => $e->getMessage()
    ]);
}