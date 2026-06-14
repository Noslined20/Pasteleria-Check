<?php
// admin/dispositivos.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit;
}

$PAGE_TITLE = 'Dispositivos y Kioskos';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h2 style="font-size: 1.25rem; font-weight: 700;">Gestión de Escáneres</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Agrega tablets o celulares autorizados para leer QRs.</p>
        </div>
        <button class="nav-link active" onclick="openModal('modalDevice')" style="border:none; cursor:pointer;">
            <i data-lucide="smartphone"></i>
            <span>Nuevo Dispositivo</span>
        </button>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; min-width: 600px;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid var(--border);">
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">DISPOSITIVO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">CLAVE / LINK</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">ESTADO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem; text-align: right;">ACCIONES</th>
                </tr>
            </thead>
            <tbody id="listaDispositivos">
                <tr><td colspan="4" style="padding: 2rem; text-align: center; color: var(--text-muted);">Cargando dispositivos...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div id="modalDevice" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div class="card" style="width:90%; max-width:500px; animation: slideUp 0.3s ease;">
        <h3 style="margin-bottom:1.5rem;">Vincular Nuevo Dispositivo</h3>
        <div style="display:grid; gap:1rem;">
            <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Nombre (Ej: Tablet Entrada)</label><input type="text" id="d_nombre" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
            <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Ubicación</label><input type="text" id="d_ubicacion" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
        </div>
        <div style="margin-top:2rem; display:flex; justify-content:flex-end; gap:10px;">
            <button onclick="closeModal('modalDevice')" style="padding:10px 20px; background:none; border:1px solid var(--border); border-radius:8px; cursor:pointer;">Cancelar</button>
            <button onclick="guardarDispositivo()" style="padding:10px 20px; background:var(--primary); color:white; border:none; border-radius:8px; cursor:pointer; font-weight:600;">Generar Clave</button>
        </div>
    </div>
</div>

<div id="modalEditDevice" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div class="card" style="width:90%; max-width:500px; animation: slideUp 0.3s ease;">
        <h3 style="margin-bottom:1.5rem;">Editar Dispositivo</h3>
        <input type="hidden" id="e_id">
        <div style="display:grid; gap:1rem;">
            <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Nombre</label><input type="text" id="e_nombre" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
            <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Ubicación</label><input type="text" id="e_ubicacion" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
        </div>
        <div style="margin-top:2rem; display:flex; justify-content:flex-end; gap:10px;">
            <button onclick="closeModal('modalEditDevice')" style="padding:10px 20px; background:none; border:1px solid var(--border); border-radius:8px; cursor:pointer;">Cancelar</button>
            <button onclick="actualizarDispositivo()" style="padding:10px 20px; background:var(--primary); color:white; border:none; border-radius:8px; cursor:pointer; font-weight:600;">Actualizar</button>
        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

async function loadDispositivos() {
    try {
        const res = await fetch('../api/admin_dispositivos_list.php');
        const data = await res.json();
        const tbody = document.getElementById('listaDispositivos');
        
        if (!data.success || data.rows.length === 0) { tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Sin dispositivos.</td></tr>'; return; }

        let html = '';
        data.rows.forEach(d => {
            const isActivo = parseInt(d.activo) === 1;
            const badge = isActivo ? '<span style="background:#dcfce7; color:#166534; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:bold;">Activo</span>' : '<span style="background:#fee2e2; color:#991b1b; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:bold;">Inactivo</span>';
            const baseURL = window.location.origin + '/checador/scanner/index.php?device=';
            
            html += `
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding:12px;"><strong>${d.nombre}</strong><br><span style="font-size:0.75rem; color:var(--text-muted);">${d.ubicacion||'Sin ubi'}</span></td>
                    <td style="padding:12px;">
                        <input type="text" readonly value="${d.clave}" style="padding:4px; border:1px solid var(--border); border-radius:4px; font-size:0.75rem; width:100px;">
                        <button onclick="copiarLink('${baseURL}${d.clave}')" style="padding:4px; border:none; background:var(--primary-light); color:var(--primary); cursor:pointer;"><i data-lucide="copy" size="16"></i></button>
                    </td>
                    <td style="padding:12px;">${badge}</td>
                    <td style="padding:12px; text-align:right; gap:5px; display:flex; justify-content:flex-end;">
                        <button onclick="abrirEditar(${d.id}, '${d.nombre}', '${d.ubicacion}')" style="padding:6px; border:1px solid var(--border); background:white; border-radius:6px; cursor:pointer;"><i data-lucide="edit-3" size="18"></i></button>
                        <button onclick="toggleDispositivo(${d.id})" style="padding:6px; border:1px solid var(--border); background:white; border-radius:6px; cursor:pointer;"><i data-lucide="power" size="18"></i></button>
                        <button onclick="borrarDispositivo(${d.id})" style="padding:6px; border:none; background:#fee2e2; color:#991b1b; border-radius:6px; cursor:pointer;"><i data-lucide="trash-2" size="18"></i></button>
                    </td>
                </tr>`;
        });
        tbody.innerHTML = html;
        lucide.createIcons();
    } catch (e) {}
}

function copiarLink(url) { navigator.clipboard.writeText(url).then(()=>alert("URL Copiada")); }

async function guardarDispositivo() {
    const nombre = document.getElementById('d_nombre').value; const ubicacion = document.getElementById('d_ubicacion').value;
    if(!nombre) return alert("Nombre requerido");
    try {
        const res = await fetch('../api/admin_dispositivo_create.php', { method: 'POST', body: JSON.stringify({ nombre, ubicacion }) });
        const data = await res.json();
        if(data.success) { closeModal('modalDevice'); loadDispositivos(); } else alert("Error: "+data.error);
    } catch(e) {}
}

function abrirEditar(id, nombre, ubicacion) {
    document.getElementById('e_id').value = id; document.getElementById('e_nombre').value = nombre; document.getElementById('e_ubicacion').value = ubicacion!=='null'?ubicacion:'';
    openModal('modalEditDevice');
}

async function actualizarDispositivo() {
    const id = document.getElementById('e_id').value; const nombre = document.getElementById('e_nombre').value; const ubicacion = document.getElementById('e_ubicacion').value;
    try {
        const res = await fetch('../api/admin_dispositivo_update.php', { method: 'POST', body: JSON.stringify({ id, nombre, ubicacion }) });
        const data = await res.json();
        if(data.success) { closeModal('modalEditDevice'); loadDispositivos(); } else alert("Error: "+data.error);
    } catch(e) {}
}

async function toggleDispositivo(id) {
    try { const res = await fetch('../api/admin_dispositivo_toggle.php', { method:'POST', body:JSON.stringify({id}) }); if((await res.json()).success) loadDispositivos(); } catch(e){}
}

async function borrarDispositivo(id) {
    if(!confirm("¿Eliminar dispositivo?")) return;
    try { const res = await fetch('../api/admin_dispositivo_delete.php', { method:'POST', body:JSON.stringify({id}) }); const data=await res.json(); if(data.success) loadDispositivos(); else alert(data.error); } catch(e){}
}

window.onload = loadDispositivos;
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>