<?php
// config/boot_api.php
declare(strict_types=1);

// Todas las APIs devuelven JSON
header('Content-Type: application/json; charset=utf-8');

// Cabeceras de seguridad
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');


