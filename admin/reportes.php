<?php
// admin/reportes.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
session_start();
if (!isset($_SESSION['is_admin'])) { header('Location: login.php'); exit; }

$PAGE_TITLE = 'Reportes de Asistencia';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="card">
    <h2 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem;">Generador de Reportes</h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.4rem;">Desde</label>
            <input type="date" id="f_ini" value="<?= date('Y-m-01') ?>" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;">
        </div>
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.4rem;">Hasta</label>
            <input type="date" id="f_fin" value="<?= date('Y-m-d') ?>" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;">
        </div>
        <div style="display: flex; align-items: flex-end;">
            <button onclick="cargarReporte()" class="btn-save" style="width:100%;">
                <i data-lucide="search" size="18"></i> Filtrar Vista
            </button>
        </div>
    </div>

    <div style="display: flex; gap: 10px; margin-bottom: 1.5rem; flex-wrap: wrap;">
        <button onclick="exportar('pdf')" style="padding:10px 16px; background:#fff; border:1px solid var(--border); border-radius:10px; cursor:pointer; display:flex; align-items:center; gap:8px; font-weight:600;">
            <i data-lucide="file-text" style="color: #ef4444;"></i> Descargar PDF
        </button>
        <button onclick="exportar('excel')" style="padding:10px 16px; background:#fff; border:1px solid var(--border); border-radius:10px; cursor:pointer; display:flex; align-items:center; gap:8px; font-weight:600;">
            <i data-lucide="file-spreadsheet" style="color: #10b981;"></i> Descargar Excel
        </button>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; min-width: 800px;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid var(--border);">
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">FECHA/HORA</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">EMPLEADO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">TIPO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">DISPOSITIVO</th>
                </tr>
            </thead>
            <tbody id="listaReportes">
                <tr><td colspan="4" style="text-align:center; padding:2rem; color:var(--text-muted);">Haz clic en filtrar para ver datos.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
async function cargarReporte() {
    const ini = document.getElementById('f_ini').value;
    const fin = document.getElementById('f_fin').value;
    const tbody = document.getElementById('listaReportes');
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:2rem;">Cargando...</td></tr>';

    try {
        const res = await fetch(`../api/admin_reportes_list.php?ini=${ini}&fin=${fin}`);
        const data = await res.json();
        if(data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:2rem;">No hay registros.</td></tr>';
            return;
        }
        let html = '';
        data.rows.forEach(r => {
            const color = r.tipo === 'ENTRADA' ? '#166534' : '#991b1b';
            const bg = r.tipo === 'ENTRADA' ? '#dcfce7' : '#fee2e2';
            html += `<tr style="border-bottom: 1px solid var(--border);">
                <td style="padding:12px;">${r.ts}</td>
                <td style="padding:12px;"><strong>${r.empleado}</strong><br><small style="color:var(--text-muted)">${r.area || ''}</small></td>
                <td style="padding:12px;"><span style="background:${bg}; color:${color}; padding:4px 10px; border-radius:20px; font-size:0.7rem; font-weight:800;">${r.tipo}</span></td>
                <td style="padding:12px;">${r.dispositivo || '---'}</td>
            </tr>`;
        });
        tbody.innerHTML = html;
    } catch(e) { console.error(e); }
}

function exportar(tipo) {
    const ini = document.getElementById('f_ini').value;
    const fin = document.getElementById('f_fin').value;
    // Redirigir a la API de exportación en una pestaña nueva
    const url = `../api/admin_reportes_${tipo}.php?ini=${ini}&fin=${fin}`;
    window.open(url, '_blank');
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>