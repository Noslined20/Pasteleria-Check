<?php
// tools/qr_payload.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

// Cambia por el UID insertado
$uid = '00000000-0000-4000-8000-000000000001';
$firma = hash_hmac('sha256', $uid, QR_HMAC_SECRET);
$payload = "CHK1|{$uid}|{$firma}";

echo "<p><b>Payload QR:</b></p>";
echo "<pre>{$payload}</pre>";
echo "<p>Genera un código QR con ese texto (puede ser un generador online por ahora).</p>";

