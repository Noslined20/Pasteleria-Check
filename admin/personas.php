<?php
// admin/personas.php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit;
}

$PAGE_TITLE = 'Gestión de Personal';
require_once __DIR__ . '/_layout_top.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h2 style="font-size: 1.25rem; font-weight: 700;">Directorio de Empleados</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">CRUD completo: Registra, edita, elimina y genera QRs.</p>
        </div>
        <button class="nav-link active" onclick="openModal('modalAdd')" style="border:none; cursor:pointer;">
            <i data-lucide="user-plus"></i>
            <span>Nuevo Empleado</span>
        </button>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; min-width: 600px;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid var(--border);">
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">EMPLEADO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">ÁREA / PUESTO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem;">ESTADO</th>
                    <th style="padding: 12px; color: var(--text-muted); font-size: 0.85rem; text-align: right;">ACCIONES</th>
                </tr>
            </thead>
            <tbody id="listaPersonas">
                <tr><td colspan="4" style="padding: 2rem; text-align: center; color: var(--text-muted);">Cargando personal...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div id="modalAdd" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div class="card" style="width:90%; max-width:500px; animation: slideUp 0.3s ease;">
        <h3 style="margin-bottom:1.5rem;">Registrar Nuevo Empleado</h3>
        <div style="display:grid; gap:1rem;">
            <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Nombre Completo</label><input type="text" id="nombre" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1rem;">
                <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Área</label><input type="text" id="area" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
                <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Puesto</label><input type="text" id="puesto" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
            </div>
        </div>
        <div style="margin-top:2rem; display:flex; justify-content:flex-end; gap:10px;">
            <button onclick="closeModal('modalAdd')" style="padding:10px 20px; background:none; border:1px solid var(--border); border-radius:8px; cursor:pointer;">Cancelar</button>
            <button onclick="guardarPersona()" style="padding:10px 20px; background:var(--primary); color:white; border:none; border-radius:8px; cursor:pointer; font-weight:600;">Guardar</button>
        </div>
    </div>
</div>

<div id="modalEdit" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div class="card" style="width:90%; max-width:500px; animation: slideUp 0.3s ease;">
        <h3 style="margin-bottom:1.5rem;">Editar Empleado</h3>
        <input type="hidden" id="e_id">
        <div style="display:grid; gap:1rem;">
            <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Nombre Completo</label><input type="text" id="e_nombre" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1rem;">
                <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Área</label><input type="text" id="e_area" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
                <div><label style="display:block; font-weight:600; font-size:0.8rem; margin-bottom:0.4rem;">Puesto</label><input type="text" id="e_puesto" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px;"></div>
            </div>
        </div>
        <div style="margin-top:2rem; display:flex; justify-content:flex-end; gap:10px;">
            <button onclick="closeModal('modalEdit')" style="padding:10px 20px; background:none; border:1px solid var(--border); border-radius:8px; cursor:pointer;">Cancelar</button>
            <button onclick="actualizarPersona()" style="padding:10px 20px; background:var(--primary); color:white; border:none; border-radius:8px; cursor:pointer; font-weight:600;">Actualizar</button>
        </div>
    </div>
</div>

<div id="modalQR" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:1000; align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div class="card" style="width:90%; max-width:400px; text-align:center; animation: slideUp 0.3s ease;">
        <h3 id="qr_title" style="margin-bottom:1rem; color:var(--text-main);">Código QR</h3>
        <div id="qrcode" style="display:flex; justify-content:center; margin: 1.5rem 0; padding: 10px; background: white; border-radius: 12px; border: 1px solid var(--border);"></div>
        <p id="qr_payload" style="font-size: 0.75rem; color: var(--text-muted); word-break: break-all; margin-bottom: 1.5rem;"></p>
        <div style="display:flex; justify-content:center; gap:10px;">
            <button onclick="closeModal('modalQR')" style="padding:10px 20px; background:none; border:1px solid var(--border); border-radius:8px; cursor:pointer;">Cerrar</button>
            <a id="btnDownloadQR" style="padding:10px 20px; background:#10b981; color:white; border:none; border-radius:8px; cursor:pointer; text-decoration:none; font-weight:600; display:none;">Descargar PNG</a>
        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

// 1. CARGAR PERSONAS (READ)
async function loadPersonas() {
    try {
        const res = await fetch('../api/admin_personas_list.php');
        const data = await res.json();
        const tbody = document.getElementById('listaPersonas');
        
        if (!data.success) { tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:red;">Error al cargar datos</td></tr>'; return; }
        if (data.rows.length === 0) { tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding: 2rem;">No hay empleados registrados.</td></tr>'; return; }

        let html = '';
        data.rows.forEach(r => {
            const isActivo = parseInt(r.activo) === 1;
            const badge = isActivo ? '<span style="background:#dcfce7; color:#166534; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:bold;">Activo</span>' : '<span style="background:#fee2e2; color:#991b1b; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:bold;">Inactivo</span>';
            
            // Pasamos los datos usando comillas simples para evitar errores en JS
            html += `
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding:12px;"><strong>${r.nombre}</strong></td>
                    <td style="padding:12px;">${r.area || '---'}<br><span style="font-size:0.75rem; color:var(--text-muted);">${r.puesto || '---'}</span></td>
                    <td style="padding:12px;">${badge}</td>
                    <td style="padding:12px; text-align:right; gap:5px; display:flex; justify-content:flex-end;">
                        <button onclick="mostrarQR('${r.persona_uid}', '${r.nombre}')" style="padding:6px 10px; border:none; background:var(--primary-light); color:var(--primary); border-radius:6px; cursor:pointer;" title="Ver QR"><i data-lucide="qr-code" size="18"></i></button>
                        <button onclick="abrirEditar(${r.id}, '${r.nombre}', '${r.area}', '${r.puesto}')" style="padding:6px 10px; border:1px solid var(--border); background:white; border-radius:6px; cursor:pointer;" title="Editar"><i data-lucide="edit-3" size="18"></i></button>
                        <button onclick="togglePersona(${r.id})" style="padding:6px 10px; border:1px solid var(--border); background:white; border-radius:6px; cursor:pointer;" title="Activar/Desactivar"><i data-lucide="power" size="18"></i></button>
                        <button onclick="borrarPersona(${r.id})" style="padding:6px 10px; border:none; background:#fee2e2; color:#991b1b; border-radius:6px; cursor:pointer;" title="Eliminar"><i data-lucide="trash-2" size="18"></i></button>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
        lucide.createIcons();
    } catch (e) { console.error(e); }
}

// 2. CREAR PERSONA (CREATE)
async function guardarPersona() {
    const nombre = document.getElementById('nombre').value.trim();
    const area = document.getElementById('area').value.trim();
    const puesto = document.getElementById('puesto').value.trim();
    if (!nombre) { alert('El nombre es obligatorio'); return; }

    try {
        const res = await fetch('../api/admin_persona_create.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nombre, area, puesto })
        });
        const data = await res.json();
        if (data.success) {
            closeModal('modalAdd');
            document.getElementById('nombre').value = ''; document.getElementById('area').value = ''; document.getElementById('puesto').value = '';
            loadPersonas();
        } else alert('Error: ' + data.error);
    } catch (e) { alert('Error de conexión'); }
}

// 3. ACTUALIZAR PERSONA (UPDATE)
function abrirEditar(id, nombre, area, puesto) {
    document.getElementById('e_id').value = id;
    document.getElementById('e_nombre').value = nombre;
    document.getElementById('e_area').value = area !== 'null' ? area : '';
    document.getElementById('e_puesto').value = puesto !== 'null' ? puesto : '';
    openModal('modalEdit');
}

async function actualizarPersona() {
    const id = document.getElementById('e_id').value;
    const nombre = document.getElementById('e_nombre').value.trim();
    const area = document.getElementById('e_area').value.trim();
    const puesto = document.getElementById('e_puesto').value.trim();
    if (!nombre) { alert('El nombre es obligatorio'); return; }

    try {
        const res = await fetch('../api/admin_persona_update.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, nombre, area, puesto })
        });
        const data = await res.json();
        if (data.success) {
            closeModal('modalEdit');
            loadPersonas();
        } else alert('Error: ' + data.error);
    } catch (e) { alert('Error de conexión'); }
}

// 4. MOSTRAR Y DESCARGAR QR
async function mostrarQR(uid, nombre) {
    document.getElementById('qr_title').textContent = 'QR de ' + nombre;
    document.getElementById('qrcode').innerHTML = ''; // Limpiar
    document.getElementById('btnDownloadQR').style.display = 'none'; // Ocultar botón temporalmente
    openModal('modalQR');

    try {
        const res = await fetch('../api/admin_persona_qr.php?uid=' + encodeURIComponent(uid));
        const data = await res.json();
        if(!data.success) { document.getElementById('qr_payload').textContent = 'Error: ' + data.error; return; }
        
        document.getElementById('qr_payload').textContent = data.payload;
        
        // Generar QR visual
        new QRCode(document.getElementById("qrcode"), {
            text: data.payload,
            width: 250, height: 250,
            colorDark : "#000000", colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.M
        });

        // Esperar a que el canvas se dibuje y extraer la imagen para descarga
        setTimeout(() => {
            const canvas = document.querySelector('#qrcode canvas');
            if (canvas) {
                const btnDescarga = document.getElementById('btnDownloadQR');
                btnDescarga.href = canvas.toDataURL("image/png");
                btnDescarga.download = `QR_${nombre.replace(/\s+/g, '_')}.png`;
                btnDescarga.style.display = 'block'; // Mostrar botón
            }
        }, 500);

    } catch(e) { document.getElementById('qr_payload').textContent = 'Error de red'; }
}

// 5. ACTIVAR / DESACTIVAR Y BORRAR
async function togglePersona(id) {
    try {
        const res = await fetch('../api/admin_persona_toggle.php', { method: 'POST', body: JSON.stringify({ id }) });
        const data = await res.json();
        if (data.success) loadPersonas();
    } catch (e) {}
}

async function borrarPersona(id) {
    if(!confirm('¿Eliminar empleado? Esto es irreversible.')) return;
    try {
        const res = await fetch('../api/admin_persona_delete.php', { method: 'POST', body: JSON.stringify({ id }) });
        const data = await res.json();
        if (data.success) loadPersonas(); else alert('Error: ' + data.error);
    } catch (e) {}
}

window.onload = loadPersonas;
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>