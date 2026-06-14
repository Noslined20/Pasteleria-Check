<?php
// admin/asistencias.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit;
}

$PAGE_TITLE = 'Monitor de Asistencias';
require_once __DIR__ . '/_layout_top.php';
?>

<div style="display: grid; grid-template-columns: 1fr 300px; gap: 1.5rem; align-items: start;">
    
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
            <h3 style="font-weight:700;">Registros del día</h3>
            <input type="date" id="fechaFiltro" value="<?= date('Y-m-d') ?>" onchange="loadAsistencias()" style="padding:8px; border:1px solid var(--border); border-radius:8px; font-family:inherit;">
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <tbody id="tablaAsistencias">
                    <tr><td colspan="3" style="padding:2rem; text-align:center; color:var(--text-muted);">Buscando lecturas...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:grid; gap:1.5rem;">
        <div class="card" style="text-align:center;">
            <i data-lucide="check-circle-2" style="color:var(--primary); margin-bottom:10px;"></i>
            <h4 style="font-size:0.8rem; color:var(--text-muted); text-transform:uppercase;">Total Registros Hoy</h4>
            <div id="totalRegistros" style="font-size:2.5rem; font-weight:800; color:var(--primary);">0</div>
        </div>
        <div class="card">
            <h4 style="margin-bottom:1rem; font-size:0.9rem;">Accesos por Dispositivo</h4>
            <div id="listaDispositivosTop" style="font-size:0.85rem; display:grid; gap:8px; color:var(--text-muted);">
                <div style="text-align:center;">Sin datos</div>
            </div>
        </div>
    </div>
</div>

<script>
async function loadAsistencias() {
    const fecha = document.getElementById('fechaFiltro').value;
    const tbody = document.getElementById('tablaAsistencias');
    const totalRegistros = document.getElementById('totalRegistros');
    const listaDispositivos = document.getElementById('listaDispositivosTop');

    tbody.innerHTML = '<tr><td colspan="3" style="padding:2rem; text-align:center; color:var(--text-muted);">Cargando...</td></tr>';

    try {
        const res = await fetch(`../api/admin_asistencias_list.php?fecha=${fecha}`);
        const data = await res.json();

        if (!data.success) {
            tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; color:red;">Error al cargar datos</td></tr>';
            return;
        }

        if (data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" style="padding:2rem; text-align:center; color:var(--text-muted);">Nadie ha checado en esta fecha.</td></tr>';
            totalRegistros.textContent = '0';
            listaDispositivos.innerHTML = '<div style="text-align:center;">Sin datos</div>';
            return;
        }

        // 1. Dibujar la tabla
        let html = '';
        let contadoresDispositivos = {};

        data.rows.forEach(r => {
            // Separar la fecha y la hora (ej. "2026-04-15 08:15:00" -> "08:15:00")
            const hora = r.ts.split(' ')[1] || r.ts;
            
            const badgeColor = r.tipo === 'ENTRADA' ? '#dcfce7' : '#fee2e2';
            const textColor = r.tipo === 'ENTRADA' ? '#166534' : '#991b1b';

            // Contar dispositivos para el panel derecho
            const nombreDisp = r.disp || 'Desconocido';
            contadoresDispositivos[nombreDisp] = (contadoresDispositivos[nombreDisp] || 0) + 1;

            html += `
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding:1rem;">
                        <div style="font-weight:700; color:var(--text-main);">${r.nombre}</div>
                    </td>
                    <td style="padding:1rem;">
                        <span style="background:${badgeColor}; color:${textColor}; padding:4px 12px; border-radius:99px; font-size:0.75rem; font-weight:700;">${r.tipo}</span>
                    </td>
                    <td style="padding:1rem; text-align:right;">
                        <div style="font-weight:600;">${hora}</div>
                        <div style="font-size:0.75rem; color:var(--text-muted);">${nombreDisp}</div>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;

        // 2. Actualizar KPIs del Panel Lateral
        totalRegistros.textContent = data.rows.length;

        let dispHtml = '';
        for (const [disp, cantidad] of Object.entries(contadoresDispositivos)) {
            dispHtml += `<div style="display:flex; justify-content:space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 4px;"><span>${disp}</span> <strong style="color:var(--text-main)">${cantidad}</strong></div>`;
        }
        listaDispositivos.innerHTML = dispHtml;

    } catch (e) {
        console.error("Error Fetch:", e);
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; color:red;">Error de conexión</td></tr>';
    }
}

// Cargar datos al entrar a la página
window.onload = loadAsistencias;
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>