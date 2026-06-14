<?php
// admin/dashboard.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

// Validar que la sesión exista (Seguridad)
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit;
}

// Configurar el título para el _layout_top
$PAGE_TITLE = 'Dashboard Resumen';
require_once __DIR__ . '/_layout_top.php';

// Fecha formateada en español de forma moderna
$dias = ["Domingo","Lunes","Martes","Miércoles","Jueves","Viernes","Sábado"];
$meses = ["","Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre"];
$fechaHoy = $dias[date('w')] . ", " . date('d') . " de " . $meses[date('n')] . " de " . date('Y');
?>

<style>
    /* Estilos específicos para el Dashboard */
    .welcome-banner {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        border-radius: 20px;
        padding: 2.5rem;
        color: white;
        margin-bottom: 2rem;
        box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.4);
        position: relative;
        overflow: hidden;
        animation: fadeIn 0.5s ease;
    }

    .welcome-banner h2 {
        font-size: 1.8rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        position: relative;
        z-index: 2;
    }

    .welcome-banner p {
        opacity: 0.9;
        font-size: 1rem;
        position: relative;
        z-index: 2;
    }

    .banner-pattern {
        position: absolute;
        right: -30px;
        top: -30px;
        opacity: 0.15;
        width: 250px;
        height: 250px;
        transform: rotate(-15deg);
        pointer-events: none;
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .kpi-card {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        padding: 1.5rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid transparent;
    }

    .kpi-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
        border-color: var(--primary-light);
    }

    .kpi-icon {
        width: 64px;
        height: 64px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        box-shadow: 0 8px 15px -3px rgba(0,0,0,0.1);
    }

    .kpi-info h3 {
        font-size: 0.85rem;
        color: var(--text-muted);
        font-weight: 700;
        margin-bottom: 0.4rem;
        text-transform: uppercase;
        letter-spacing: 0.8px;
    }

    .kpi-info .kpi-value {
        font-size: 2.2rem;
        font-weight: 900;
        color: var(--text-main);
        line-height: 1;
    }

    /* Colores Premium */
    .bg-blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
    .bg-green { background: linear-gradient(135deg, #10b981, #047857); }
    .bg-amber { background: linear-gradient(135deg, #f59e0b, #b45309); }
    .bg-purple { background: linear-gradient(135deg, #8b5cf6, #5b21b6); }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="welcome-banner">
    <i data-lucide="shield-check" class="banner-pattern"></i>
    <h2>¡Hola de nuevo, <?= htmlspecialchars($_SESSION['admin_user']) ?>! 👋</h2>
    <p>Resumen del sistema al <b><?= $fechaHoy ?></b></p>
</div>

<div class="kpi-grid">
    <div class="card kpi-card">
        <div class="kpi-icon bg-blue">
            <i data-lucide="users" size="32"></i>
        </div>
        <div class="kpi-info">
            <h3>Personal Activo</h3>
            <div class="kpi-value" id="stat-personas">--</div>
        </div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-icon bg-green">
            <i data-lucide="calendar-check" size="32"></i>
        </div>
        <div class="kpi-info">
            <h3>Asistencias Hoy</h3>
            <div class="kpi-value" id="stat-asistencias">--</div>
        </div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-icon bg-amber">
            <i data-lucide="tablet-smartphone" size="32"></i>
        </div>
        <div class="kpi-info">
            <h3>Kioskos Listos</h3>
            <div class="kpi-value" id="stat-dispositivos">--</div>
        </div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-icon bg-purple">
            <i data-lucide="clock-7" size="32"></i>
        </div>
        <div class="kpi-info">
            <h3>Turnos Config.</h3>
            <div class="kpi-value" id="stat-horarios">--</div>
        </div>
    </div>
</div>

<div class="card">
    <div style="display:flex; align-items:center; gap:12px; margin-bottom:1.5rem;">
        <div style="width:10px; height:10px; border-radius:50%; background:var(--primary); animation: pulse 2s infinite;"></div>
        <h3 style="color: var(--text-main); font-weight:700;">Estado de la Infraestructura</h3>
    </div>
    <p id="dashboard-msg" style="color: var(--text-muted); line-height:1.6;">
        Conectando con el servidor para obtener los datos más recientes...
    </p>
</div>

<style>
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(37, 99, 235, 0); }
        100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
    }
</style>

<script>
async function loadDashboardData() {
    const msg = document.getElementById('dashboard-msg');
    try {
        const res = await fetch('../api/admin_dashboard_stats.php');
        const data = await res.json();
        
        if(data.success) {
            // Actualizar números con animación simple
            animateNumber('stat-personas', data.stats.personas);
            animateNumber('stat-asistencias', data.stats.asistencias);
            animateNumber('stat-dispositivos', data.stats.dispositivos);
            animateNumber('stat-horarios', data.stats.horarios);

            if(data.stats.asistencias > 0) {
                msg.innerHTML = `Hoy se han registrado <b>${data.stats.asistencias}</b> movimientos de personal. El sistema está operando con normalidad a través de <b>${data.stats.dispositivos}</b> dispositivos vinculados.`;
            } else {
                msg.textContent = "El sistema está listo y esperando registros. Abre un Kiosko y escanea un código QR para iniciar la actividad del día.";
            }
        } else {
            msg.textContent = "Error al conectar con la base de datos: " + (data.error || 'Desconocido');
        }
    } catch(e) {
        msg.textContent = "No se pudo obtener la información. Verifica la conexión con el servidor.";
    }
}

// Función para darle un efecto de "conteo" a los números
function animateNumber(id, val) {
    const el = document.getElementById(id);
    let start = 0;
    const end = parseInt(val);
    if(end === 0) { el.textContent = "0"; return; }
    
    let duration = 1000;
    let stepTime = Math.abs(Math.floor(duration / end));
    
    let timer = setInterval(() => {
        start++;
        el.textContent = start;
        if (start == end) clearInterval(timer);
    }, stepTime > 50 ? stepTime : 50);
}

// Cargar al iniciar
document.addEventListener('DOMContentLoaded', loadDashboardData);
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>