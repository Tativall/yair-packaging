<?php
require_once '../config/pg.php';
require_once '../config/r2.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

$r2Status = r2ConfigStatus();
$r2Ok = !in_array(false, $r2Status, true);

$pdo = getPgConnection();
$cats = [];
if ($pdo) {
    try {
        $cats = $pdo->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC")->fetchAll();
    } catch (Throwable $e) {}
}

renderAdminStart('Productos', 'productos');
?>
<style>
  .prod-mobile-list{display:none}
  @media (max-width: 768px) {
    .prod-desktop-table{display:none !important}
    .prod-mobile-list{display:flex;flex-direction:column;gap:10px}
    .prod-m-row{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:10px;display:flex;align-items:center;gap:12px}
    .prod-m-img{width:56px;height:56px;min-width:56px;border-radius:10px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;overflow:hidden;font-size:1.4rem}
    .prod-m-info{flex:1;min-width:0}
    .prod-m-name{font-weight:700;font-size:.9rem;color:#101C32;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .prod-m-meta{font-size:.78rem;color:#5b6b7f;margin-top:2px}
    .prod-m-price{font-weight:700;color:#20AFA3;font-size:.9rem;margin-top:2px}
  }
</style>

<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:1rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Fotos del catálogo</h1>
  <span style="font-size:.82rem;padding:4px 10px;border-radius:20px;font-weight:600;background:<?= $r2Ok?'#dcfce7':'#fee2e2' ?>;color:<?= $r2Ok?'#166534':'#991b1b' ?>">
    R2: <?= $r2Ok ? 'Variables OK' : 'Faltan: ' . implode(', ', array_keys(array_filter($r2Status, fn($v)=>!$v))) ?>
  </span>
</div>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:1rem">
  <input type="text" id="prod-search" placeholder="Buscar producto..." oninput="filterProds()" style="flex:1;min-width:200px">
  <select id="prod-cat-filter" onchange="filterProds()" style="min-width:180px">
    <option value="">Todas las categorías</option>
    <?php foreach ($cats as $c): ?>
      <option value="<?= htmlspecialchars($c['nombre']) ?>"><?= htmlspecialchars($c['nombre']) ?></option>
    <?php endforeach; ?>
  </select>
</div>

<div class="table-wrap prod-desktop-table">
  <table>
    <thead>
      <tr>
        <th style="width:60px">Foto</th>
        <th>Nombre</th>
        <th>Categoría</th>
        <th>Precio</th>
        <th style="text-align:right">Foto</th>
      </tr>
    </thead>
    <tbody id="prod-tbody">
      <tr><td colspan="5" style="text-align:center;color:#64748b">Cargando productos...</td></tr>
    </tbody>
  </table>
</div>

<div class="prod-mobile-list" id="prod-mobile-list"></div>

<div class="overlay" id="overlay-photo" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:100;align-items:center;justify-content:center;padding:1rem">
  <div class="modal" style="width:100%;max-width:420px;padding:1.5rem">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h3 id="photo-modal-title" style="margin:0;font-size:1.1rem">Foto del producto</h3>
      <button type="button" onclick="closePhotoModal()" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:#475569">✕</button>
    </div>
    <input type="hidden" id="photo-prod-id" value="0">
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:1rem">
      <label class="btn btn-outline btn-sm" style="min-height:44px;display:inline-flex;align-items:center;gap:6px;cursor:pointer">
        <i class="bi bi-camera"></i> Tomar foto
        <input type="file" accept="image/*" capture="environment" style="display:none" onchange="previewPhoto(this)">
      </label>
      <label class="btn btn-outline btn-sm" style="min-height:44px;display:inline-flex;align-items:center;gap:6px;cursor:pointer">
        <i class="bi bi-image"></i> Galería
        <input type="file" accept="image/*" style="display:none" onchange="previewPhoto(this)">
      </label>
    </div>
    <img id="photo-preview" style="display:none;width:100%;max-height:220px;object-fit:contain;border-radius:10px;background:#f8fafc;margin-bottom:1rem" alt="Vista previa">
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Medidas (opcional, visible en catálogo)</label>
      <input type="text" id="photo-medidas" placeholder="Ej: 40×30×30" style="width:100%">
    </div>
    <div id="photo-err" style="display:none;color:#dc2626;font-size:.85rem;margin-bottom:.75rem;font-weight:600"></div>
    <div style="display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-outline" onclick="closePhotoModal()">Cancelar</button>
      <button type="button" class="btn btn-accent" style="background:#0876A8;color:#fff;border:none;padding:0 20px;border-radius:8px;font-weight:600;min-height:44px;cursor:pointer" onclick="uploadPhoto()"><i class="bi bi-cloud-upload"></i> Guardar foto</button>
    </div>
  </div>
</div>

<script>
let allProds = [];
let selectedFile = null;
async function loadProds() {
  const res = await fetch('/api/products.php?action=list', { cache: 'no-store' });
  const data = await res.json();
  if (data.success) { allProds = data.products; filterProds(); }
}
function filterProds() {
  const q = (document.getElementById('prod-search').value || '').toLowerCase();
  const cat = document.getElementById('prod-cat-filter').value;
  const list = allProds.filter(p => (!cat || p.categoria === cat) && (!q || (p.nombre||'').toLowerCase().includes(q) || (p.codigo||'').toLowerCase().includes(q)));
  const tbody = document.getElementById('prod-tbody');
  const mlist = document.getElementById('prod-mobile-list');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#64748b">Sin resultados</td></tr>';
    mlist.innerHTML = '<div style="text-align:center;padding:2rem;color:#64748b">Sin resultados</div>';
    return;
  }
  tbody.innerHTML = list.map(p => `
    <tr>
      <td><div style="width:42px;height:42px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center">${p.foto?`<img src="${p.foto}" style="width:100%;height:100%;object-fit:cover;border-radius:8px">`:'<i class="bi bi-box-seam" style="color:#64748b"></i>'}</div></td>
      <td><strong>${esc(p.nombre)}</strong></td>
      <td>${esc(p.categoria||'General')}</td>
      <td style="font-weight:700;color:#20AFA3">₲ ${Number(p.precio||0).toLocaleString('es-PY')}</td>
      <td style="text-align:right;white-space:nowrap">
        <button class="btn btn-outline btn-sm" onclick="openPhotoModal(${p.id},'${esc(p.nombre)}')"><i class="bi bi-camera"></i> Foto</button>
        <a href="ofertas.php?producto_id=${p.id}" class="btn btn-outline btn-sm" style="color:#d97706;border-color:#fcd34d"><i class="bi bi-fire"></i> Oferta</a>
      </td>
    </tr>`).join('');
  mlist.innerHTML = list.map(p => `
    <div class="prod-m-row">
      <div class="prod-m-img">${p.foto?`<img src="${p.foto}" style="width:100%;height:100%;object-fit:cover">`:'<i class="bi bi-box-seam" style="color:#64748b"></i>'}</div>
      <div class="prod-m-info">
        <div class="prod-m-name">${esc(p.nombre)}</div>
        <div class="prod-m-meta">${esc(p.categoria||'General')}</div>
        <div class="prod-m-price">₲ ${Number(p.precio||0).toLocaleString('es-PY')}</div>
      </div>
      <div style="display:flex;gap:6px">
        <button class="btn btn-outline btn-sm" style="min-height:44px" onclick="openPhotoModal(${p.id},'${esc(p.nombre)}')"><i class="bi bi-camera"></i> Foto</button>
        <a href="ofertas.php?producto_id=${p.id}" class="btn btn-outline btn-sm" style="min-height:44px;display:inline-flex;align-items:center;color:#d97706;border-color:#fcd34d"><i class="bi bi-fire"></i></a>
      </div>
    </div>`).join('');
}
function openPhotoModal(id, nombre) {
  selectedFile = null;
  const prod = allProds.find(x => x.id == id) || {};
  document.getElementById('photo-prod-id').value = id;
  document.getElementById('photo-modal-title').textContent = nombre;
  document.getElementById('photo-medidas').value = prod.medidas || '';
  document.getElementById('photo-preview').style.display = 'none';
  document.getElementById('photo-err').style.display = 'none';
  document.getElementById('overlay-photo').style.display = 'flex';
}
function closePhotoModal() { document.getElementById('overlay-photo').style.display = 'none'; }
function previewPhoto(input) {
  if (!input.files || !input.files[0]) return;
  selectedFile = input.files[0];
  const img = document.getElementById('photo-preview');
  img.src = URL.createObjectURL(selectedFile);
  img.style.display = 'block';
}
function resizeImage(file, maxDim = 1200) {
  return new Promise((resolve) => {
    const reader = new FileReader();
    reader.onload = (ev) => {
      const img = new Image();
      img.onload = () => {
        let w = img.width, h = img.height;
        if (w > maxDim || h > maxDim) {
          if (w >= h) { h = Math.round(h * maxDim / w); w = maxDim; }
          else { w = Math.round(w * maxDim / h); h = maxDim; }
        }
        const canvas = document.createElement('canvas');
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
        canvas.toBlob(blob => {
          resolve(blob ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : file);
        }, 'image/jpeg', 0.82);
      };
      img.onerror = () => resolve(file);
      img.src = ev.target.result;
    };
    reader.onerror = () => resolve(file);
    reader.readAsDataURL(file);
  });
}
async function uploadPhoto() {
  const err = document.getElementById('photo-err');
  err.style.display = 'none';
  const id = document.getElementById('photo-prod-id').value;
  const medidas = document.getElementById('photo-medidas').value.trim();
  try {
    const fdMed = new FormData();
    fdMed.append('action', 'save_medidas');
    fdMed.append('id', id);
    fdMed.append('medidas', medidas);
    const resMed = await fetch('/api/products.php', { method: 'POST', body: fdMed });
    const dataMed = await resMed.json();
    if (!dataMed.success) throw new Error(dataMed.error || 'Error al guardar medidas');

    if (selectedFile) {
      const compressed = await resizeImage(selectedFile, 1200);
      const fd = new FormData();
      fd.append('action', 'upload_photo');
      fd.append('id', id);
      fd.append('foto', compressed);
      const res = await fetch('/api/products.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Error al subir foto');
    }
    closePhotoModal(); loadProds();
  } catch (e) {
    err.textContent = e.message; err.style.display = 'block';
  }
}
function esc(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
loadProds();
</script>
<?php renderAdminEnd(); ?>
