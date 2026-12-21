<?php
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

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
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Productos</h1>
  <button class="btn btn-accent" style="background:#0876A8;color:#fff;padding:8px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer" onclick="openProdModal(0)"><i class="bi bi-plus-lg"></i> Nuevo</button>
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
        <th style="text-align:right">Acción</th>
      </tr>
    </thead>
    <tbody id="prod-tbody">
      <tr><td colspan="5" style="text-align:center;color:#64748b">Cargando productos...</td></tr>
    </tbody>
  </table>
</div>

<div class="prod-mobile-list" id="prod-mobile-list"></div>

<div class="overlay" id="overlay-product" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:100;align-items:center;justify-content:center;padding:1rem">
  <div class="modal" style="width:100%;max-width:460px;padding:1.5rem;max-height:90dvh;overflow-y:auto">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h3 id="prod-modal-title" style="margin:0">Editar producto</h3>
      <button type="button" onclick="closeProdModal()" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:#475569">✕</button>
    </div>
    <input type="hidden" id="prod-id" value="0">
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Nombre *</label>
      <input type="text" id="prod-nombre" style="width:100%;min-height:44px">
    </div>
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Precio *</label>
      <input type="number" id="prod-precio" inputmode="numeric" style="width:100%;min-height:44px">
    </div>
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Unidad</label>
      <input type="text" id="prod-unidad" placeholder="unidad" style="width:100%;min-height:44px">
    </div>
    <div id="prod-err" style="display:none;color:#dc2626;font-size:.85rem;margin-bottom:.75rem;font-weight:600"></div>
    <div style="display:flex;gap:8px;justify-content:space-between;position:sticky;bottom:0;background:#fff;padding-top:10px">
      <button type="button" id="btn-del-prod" class="btn btn-outline" style="color:#dc2626;border-color:#fca5a5;min-height:44px" onclick="deleteProd()"><i class="bi bi-trash"></i> Eliminar</button>
      <button type="button" class="btn btn-accent" style="background:#0876A8;color:#fff;border:none;padding:0 20px;border-radius:8px;font-weight:600;min-height:44px;cursor:pointer" onclick="saveProd()"><i class="bi bi-check2"></i> Guardar</button>
    </div>
  </div>
</div>

<script>
let allProds = [];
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
      <td style="text-align:right"><button class="btn btn-outline btn-sm" onclick="openProdModal(${p.id})"><i class="bi bi-pencil"></i> Editar</button></td>
    </tr>`).join('');
  mlist.innerHTML = list.map(p => `
    <div class="prod-m-row">
      <div class="prod-m-img">${p.foto?`<img src="${p.foto}" style="width:100%;height:100%;object-fit:cover">`:'<i class="bi bi-box-seam" style="color:#64748b"></i>'}</div>
      <div class="prod-m-info">
        <div class="prod-m-name">${esc(p.nombre)}</div>
        <div class="prod-m-meta">${esc(p.categoria||'General')}</div>
        <div class="prod-m-price">₲ ${Number(p.precio||0).toLocaleString('es-PY')}</div>
      </div>
      <button class="btn btn-outline btn-sm" style="min-height:44px" onclick="openProdModal(${p.id})">Editar</button>
    </div>`).join('');
}
function openProdModal(id) {
  const p = allProds.find(x => x.id == id) || {};
  document.getElementById('prod-modal-title').textContent = id ? 'Editar producto' : 'Nuevo producto';
  document.getElementById('prod-id').value = id || 0;
  document.getElementById('prod-nombre').value = p.nombre || '';
  document.getElementById('prod-precio').value = p.precio || '';
  document.getElementById('prod-unidad').value = p.unidad || 'unidad';
  document.getElementById('btn-del-prod').style.display = id ? 'inline-flex' : 'none';
  document.getElementById('prod-err').style.display = 'none';
  document.getElementById('overlay-product').style.display = 'flex';
}
function closeProdModal() { document.getElementById('overlay-product').style.display = 'none'; }
async function saveProd() {
  const id = document.getElementById('prod-id').value;
  const fd = new FormData();
  fd.append('action', id > 0 ? 'update' : 'create');
  fd.append('id', id);
  fd.append('nombre', document.getElementById('prod-nombre').value);
  fd.append('precio', document.getElementById('prod-precio').value);
  fd.append('unidad', document.getElementById('prod-unidad').value);
  try {
    const res = await fetch('/api/products.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Error al guardar');
    closeProdModal(); loadProds();
  } catch (e) {
    const err = document.getElementById('prod-err');
    err.textContent = e.message; err.style.display = 'block';
  }
}
async function deleteProd() {
  const id = document.getElementById('prod-id').value;
  if (!id || !confirm('¿Seguro que querés eliminar este producto del catálogo?')) return;
  const fd = new FormData();
  fd.append('action', 'delete'); fd.append('id', id);
  await fetch('/api/products.php', { method: 'POST', body: fd });
  closeProdModal(); loadProds();
}
function esc(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
loadProds();
</script>
<?php renderAdminEnd(); ?>
