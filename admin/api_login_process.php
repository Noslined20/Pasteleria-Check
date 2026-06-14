<?php
// admin/api_login_process.php
declare(strict_types=1);

// Importamos la configuración y la conexión a la base de datos
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

session_start();

// Solo aceptamos peticiones que vengan por POST (desde el formulario)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$user = trim($_POST['user'] ?? '');
$pass = $_POST['pass'] ?? '';

// Verificación básica de campos vacíos
if ($user === '' || $pass === '') {
    header('Location: login.php?error=campos_vacios');
    exit;
}

try {
    $db = db(); // Función definida en tu db.php
    
    // Buscamos al usuario admin en la base de datos
    $stmt = $db->prepare("SELECT id, usuario, pass_hash, activo FROM usuarios_admin WHERE usuario = ? LIMIT 1");
    $stmt->bind_param('s', $user);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    $stmt->close();
    $db->close();

    // 1. Validar si el usuario existe
    if (!$userData) {
        header('Location: login.php?error=invalid');
        exit;
    }

    // 2. Validar si el usuario está activo
    if ((int)$userData['activo'] !== 1) {
        header('Location: login.php?error=desactivado');
        exit;
    }

    // 3. Validar la contraseña (usando el hash que pusimos en el SQL)
    if (password_verify($pass, $userData['pass_hash'])) {
        // ¡ÉXITO! Creamos la sesión del administrador
        $_SESSION['is_admin']   = true;
        $_SESSION['admin_id']   = (int)$userData['id'];
        $_SESSION['admin_user'] = $userData['usuario'];
        
        // Redirigimos al Dashboard que creamos antes
        header('Location: dashboard.php');
        exit;
    } else {
        // Contraseña incorrecta
        header('Location: login.php?error=invalid');
        exit;
    }

} catch (Throwable $e) {
    // Si algo falla en la conexión, lo registramos
    error_log("LOGIN_ERROR: " . $e->getMessage());
    header('Location: login.php?error=db_fail');
    exit;
}