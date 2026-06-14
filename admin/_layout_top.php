<?php
// admin/_layout_top.php
declare(strict_types=1);

// Título de la página (fallback)
$PAGE_TITLE = $PAGE_TITLE ?? 'Panel de Control';

// Detectar página actual para marcar el menú activo
$current_page = basename($_SERVER['PHP_SELF']);

// Función para verificar si un link está activo
function is_active($page, $current) {
    return ($page === $current) ? 'active' : '';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars(APP_NAME . ' · ' . $PAGE_TITLE, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    :root {
      /* Paleta de colores Premium */
      --primary: #2563eb;
      --primary-dark: #1d4ed8;
      --primary-light: rgba(37, 99, 235, 0.1);
      --bg-body: #f8fafc;
      --sidebar-bg: rgba(255, 255, 255, 0.8);
      --text-main: #0f172a;
      --text-muted: #64748b;
      --white: #ffffff;
      --border: #e2e8f0;
      --shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      
      /* Dimensiones */
      --sidebar-width: 260px;
      --header-height: 70px;
      --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Inter', sans-serif;
      background-color: var(--bg-body);
      color: var(--text-main);
      overflow-x: hidden;
    }

    /* --- CONTENEDOR PRINCIPAL --- */
    .admin-wrapper {
      display: flex;
      min-height: 100vh;
    }

    /* --- SIDEBAR (MENÚ LATERAL) --- */
    .sidebar {
      width: var(--sidebar-width);
      background: var(--sidebar-bg);
      backdrop-filter: blur(12px);
      border-right: 1px solid var(--border);
      position: fixed;
      height: 100vh;
      z-index: 100;
      transition: var(--transition);
      display: flex;
      flex-direction: column;
      padding: 1.5rem;
    }

    .sidebar-header {
      display: flex;
      align-items: center;
      gap: 12px;
      padding-bottom: 2rem;
    }

    .logo-box {
      width: 40px;
      height: 40px;
      background: var(--primary);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    }

    .brand-name {
      font-weight: 800;
      font-size: 1.2rem;
      letter-spacing: -0.5px;
      color: var(--text-main);
    }

    /* Navegación */
    .nav-list {
      list-style: none;
      flex-grow: 1;
    }

    .nav-item { margin-bottom: 0.5rem; }

    .nav-link {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 0.8rem 1rem;
      text-decoration: none;
      color: var(--text-muted);
      font-weight: 500;
      border-radius: 12px;
      transition: var(--transition);
    }

    .nav-link i { width: 20px; height: 20px; }

    .nav-link:hover {
      background: var(--primary-light);
      color: var(--primary);
      transform: translateX(5px);
    }

    .nav-link.active {
      background: var(--primary);
      color: var(--white);
      box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.25);
    }

    /* Footer del Sidebar */
    .sidebar-footer {
        padding-top: 1rem;
        border-top: 1px solid var(--border);
    }

    /* --- CONTENIDO --- */
    .main-content {
      flex: 1;
      margin-left: var(--sidebar-width);
      transition: var(--transition);
      width: calc(100% - var(--sidebar-width));
    }

    /* Header Superior */
    .top-header {
      height: var(--header-height);
      background: rgba(248, 250, 252, 0.8);
      backdrop-filter: blur(8px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 2rem;
      position: sticky;
      top: 0;
      z-index: 90;
    }

    .page-title-area h1 {
        font-size: 1.25rem;
        font-weight: 700;
    }

    .user-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        background: var(--white);
        padding: 6px 12px;
        border-radius: 99px;
        border: 1px solid var(--border);
        cursor: pointer;
    }

    .avatar {
        width: 32px;
        height: 32px;
        background: #e2e8f0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: var(--text-muted);
    }

    /* --- ÁREA DE CONTENIDO (PÁGINAS) --- */
    .content-body {
      padding: 2rem;
      max-width: 1200px;
      margin: 0 auto;
      animation: fadeIn 0.5s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* --- RESPONSIVIDAD (MÓVIL) --- */
    .menu-toggle {
        display: none; /* Oculto en PC */
        background: var(--white);
        border: 1px solid var(--border);
        padding: 8px;
        border-radius: 8px;
        cursor: pointer;
    }

    @media (max-width: 1024px) {
        .sidebar {
            transform: translateX(-100%);
        }
        .main-content {
            margin-left: 0;
            width: 100%;
        }
        .sidebar.open {
            transform: translateX(0);
            box-shadow: 20px 0 50px rgba(0,0,0,0.1);
        }
        .menu-toggle {
            display: block;
        }
        .top-header {
            padding: 0 1rem;
        }
    }

    /* --- ESTILOS UNIFICADOS PARA TARJETAS (CARDS) --- */
    .card {
        background: var(--white);
        border-radius: 20px;
        padding: 1.5rem;
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
        margin-bottom: 1.5rem;
    }
  </style>
</head>
<body>

<div class="admin-wrapper">
  
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="logo-box">
        <i data-lucide="clock"></i>
      </div>
      <span class="brand-name">CHEKADOR</span>
    </div>

    <nav class="nav-list">
      <div class="nav-item">
        <a href="dashboard.php" class="nav-link <?= is_active('dashboard.php', $current_page) ?>">
          <i data-lucide="layout-dashboard"></i>
          <span>Dashboard</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="asistencias.php" class="nav-link <?= is_active('asistencias.php', $current_page) ?>">
          <i data-lucide="calendar-check"></i>
          <span>Asistencias</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="personas.php" class="nav-link <?= is_active('personas.php', $current_page) ?>">
          <i data-lucide="users"></i>
          <span>Personal</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="horarios.php" class="nav-link <?= is_active('horarios.php', $current_page) ?>">
          <i data-lucide="clock-4"></i>
          <span>Horarios</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="dispositivos.php" class="nav-link <?= is_active('dispositivos.php', $current_page) ?>">
          <i data-lucide="tablet"></i>
          <span>Dispositivos</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="reportes.php" class="nav-link <?= is_active('reportes.php', $current_page) ?>">
          <i data-lucide="file-bar-chart"></i>
          <span>Reportes</span>
        </a>
      </div>
    </nav>

    <div class="sidebar-footer">
      <a href="logout.php" class="nav-link" style="color: var(--err);">
        <i data-lucide="log-out"></i>
        <span>Cerrar Sesión</span>
      </a>
    </div>
  </aside>

  <main class="main-content">
    
    <header class="top-header">
      <button class="menu-toggle" onclick="toggleMenu()">
        <i data-lucide="menu"></i>
      </button>

      <div class="page-title-area">
        <h1><?= htmlspecialchars($PAGE_TITLE) ?></h1>
      </div>

      <div class="user-area">
        <div class="user-profile">
          <div class="avatar"><?= strtoupper(substr($_SESSION['admin_user'] ?? 'A', 0, 1)) ?></div>
          <span style="font-weight:600; font-size:0.9rem;"><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></span>
          <i data-lucide="chevron-down" size="16"></i>
        </div>
      </div>
    </header>

    <div class="content-body">
