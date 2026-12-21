<?php
require_once '../config/supabase.php';
requireAdmin();
$rows = supabase('GET','settings?clave=eq.nombre_negocio&select=valor&limit=1');
$bizName = $rows[0]['valor'] ?? 'Envayair';
$newOrders = count(supabase('GET','pedidos?estado=eq.nuevo&select=id'));
$categorias = supabase('GET','categorias?select=*&order=orden.asc');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Productos — <?= htmlspecialchars($bizName) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
@media (max-width: 768px) {
  .sidebar { position: fixed !important; left: -280px !important; top: 56px !important; bottom: 0 !important; width: 260px !important; z-index: 60 !important; transition: left .25s ease !important; }
  .sidebar.open { left: 0 !important; }
  .search-bar, .filter-bar { position: sticky !important; top: 56px !important; z-index: 25 !important; background: var(--bg-main) !important; }
  .prod-grid { display: flex !important; flex-direction: column !important; gap: 10px !important; }
  .prod-card { display: flex !important; flex-direction: row !important; align-items: center !important; padding: 10px !important; gap: 12px !important; }
  .prod-card-img { width: 56px !important; height: 56px !important; min-width: 56px !important; border-radius: 10px !important; }
  .prod-card-body { flex: 1 !important; min-width: 0 !important; padding: 0 !important; }
  .prod-card-name { display: -webkit-box !important; -webkit-line-clamp: 2 !important; -webkit-box-orient: vertical !important; overflow: hidden !important; font-size: .9rem !important; }
  .prod-card-actions { display: flex !important; align-items: center !important; gap: 6px !important; margin-top: 0 !important; }
  .prod-card-actions .btn { min-height: 44px !important; padding: 0 14px !important; }
  .prod-card-actions .btn-red { display: none !important; }
  #overlay-product .modal { width: 100% !important; max-width: 100% !important; height: 100dvh !important; max-height: 100dvh !important; border-radius: 0 !important; overflow-y: auto !important; }
  #overlay-product .modal input, #overlay-product .modal select { min-height: 44px !important; }
  #overlay-product .modal .modal-footer { position: sticky !important; bottom: 0 !important; background: var(--bg-card, #1e293b) !important; padding: 12px 0 !important; z-index: 5 !important; }
}
</style>

  <script>if(localStorage.getItem("theme")==="light") document.documentElement.setAttribute("data-theme","light");</script>
</head>
<body class="admin-body">
<div class="topbar">
  <button class="hamburger-btn" onclick="document.querySelector('.sidebar').classList.toggle('open')" aria-label="Menú"><span></span><span></span><span></span></button>
  <a href="../index.php" class="topbar-logo">ENVA<span>YAIR</span></a>
  <div class="topbar-actions">
      <button class="btn btn-ghost btn-sm" onclick="toggleTheme()" title="Tema">🌓</button>
    <a href="../index.php" class="btn btn-ghost btn-sm" target="_blank">Catálogo</a>
    <a href="logout.php" class="btn btn-ghost btn-sm">Salir</a>
  </div>
</div>

<div class="admin-layout">
  <div class="sidebar">
    <div class="sidebar-section">Principal</div>
    <a href="dashboard.php" class="sidebar-item"><span class="icon">📊</span> Dashboard</a>
    <a href="productos.php" class="sidebar-item active"><span class="icon">📦</span> Productos</a>
    <a href="categorias.php" class="sidebar-item"><span class="icon">🏷️</span> Categorías</a>
    <a href="pedidos.php" class="sidebar-item">
      <span class="icon">🛒</span> Pedidos
      <?php if($newOrders>0):?><span class="sidebar-badge"><?=$newOrders?></span><?php endif;?>
    </a>
    <div class="sidebar-section">Config</div>
    <a href="ajustes.php" class="sidebar-item"><span class="icon">⚙️</span> Ajustes</a>
  </div>

  <div class="admin-content">
    <div class="page-header">
      <div><div class="page-title">Productos</div><div class="page-sub">Administrá tu catálogo</div></div>
      <button class="btn btn-accent" onclick="openProductModal(null)">+ Nuevo</button>
    </div>

    <!-- Filtros -->
    <div style="display:flex;gap:8px;margin-bottom:1.25rem;flex-wrap:wrap">
      <div class="search-box" style="max-width:100%;flex:1">
        <span>🔍</span>
        <input type="text" id="prod-search" placeholder="Buscar producto..." oninput="filterProds()" />
      </div>
      <select id="cat-filter" onchange="filterProds()" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;font-family:var(--font);font-size:.85rem;outline:none;background:#fff">
        <option value="">Todas</option>
        <?php foreach($categorias as $c): ?>
        <option value="<?= htmlspecialchars($c['nombre']) ?>"><?= htmlspecialchars($c['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="prod-grid-admin" id="prod-grid">
      <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--muted)">Cargando...</div>
    </div>
  </div>
</div>

<!-- MODAL PRODUCTO (mobile-optimized) -->
<div class="overlay" id="overlay-product">
  <div class="modal" style="max-width:560px">
    <div class="modal-handle"></div>
    <button class="modal-close" onclick="closeModal('product')">✕</button>
    <h3 id="prod-modal-title">Nuevo producto</h3>
    <p class="modal-sub">Completá los datos del producto</p>
    <input type="hidden" id="prod-id" />
    <input type="hidden" id="prod-photo-current" />

    <div class="form-row">
      <div class="form-group">
        <label>Nombre *</label>
        <input type="text" id="prod-nombre" placeholder="Nombre del producto" autocomplete="off" />
      </div>
      <div class="form-group">
        <label>Categoría *</label>
        <select id="prod-cat">
          <option value="">Seleccionar...</option>
          <?php foreach($categorias as $c): ?>
          <option value="<?= htmlspecialchars($c['nombre']) ?>"><?= htmlspecialchars($c['icono']) ?> <?= htmlspecialchars($c['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label>Descripción</label>
      <textarea id="prod-desc" placeholder="Describe el producto brevemente..."></textarea>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Precio (₲)</label>
        <input type="number" id="prod-precio" placeholder="8500" min="0" inputmode="numeric" />
      </div>
      <div class="form-group">
        <label>Unidad</label>
        <input type="text" id="prod-unidad" placeholder="unid, rollo, kg..." />
      </div>
    </div>

    <div class="form-group">
      <label>Medidas (separadas por coma)</label>
      <input type="text" id="prod-medidas" placeholder="30×20×20, 40×30×30, A medida" />
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Etiqueta especial</label>
        <select id="prod-badge">
          <option value="">Sin etiqueta</option>
          <option value="popular">⭐ Popular</option>
          <option value="new">🆕 Nuevo</option>
          <option value="oferta">🔥 Oferta</option>
        </select>
      </div>
      <div class="form-group">
        <label>Emoji (sin foto)</label>
        <input type="text" id="prod-emoji" placeholder="📦" maxlength="4" style="font-size:1.5rem;text-align:center" />
      </div>
    </div>

    <!-- FOTO — mobile optimized -->
    <div class="form-group">
      <label>📷 Foto del producto</label>
      <div class="upload-area" id="upload-area">
        <input type="file" id="prod-photo-input" accept="image/*" capture="environment" onchange="previewPhoto(event)" />
        <div class="upload-icon">📷</div>
        <div class="upload-text">Tocá para subir foto o sacar una</div>
        <div class="upload-hint">JPG, PNG, WEBP — máx. 3MB · Funciona con la cámara del celular</div>
        <img id="prod-photo-preview" class="upload-preview" alt="preview" />
      </div>
      <button type="button" onclick="clearPhoto()" id="btn-clear-photo" style="display:none;margin-top:6px" class="btn btn-outline btn-sm">🗑 Quitar foto</button>
    </div>

    <div class="modal-footer">
      <button class="btn btn-accent btn-block" onclick="saveProduct()">💾 Guardar producto</button>
    </div>
  </div>
</div>

<!-- MOBILE NAV -->
<nav class="mobile-nav">
  <a href="dashboard.php" class="mobile-nav-item"><span class="icon">📊</span>Panel</a>
  <a href="productos.php" class="mobile-nav-item active"><span class="icon">📦</span>Productos</a>
  <a href="categorias.php" class="mobile-nav-item"><span class="icon">🏷️</span>Categorías</a>
  <a href="pedidos.php" class="mobile-nav-item">
    <span class="icon">🛒</span>Pedidos
    <?php if($newOrders>0):?><span class="mobile-nav-badge"><?=$newOrders?></span><?php endif;?>
  </a>
  <a href="ajustes.php" class="mobile-nav-item"><span class="icon">⚙️</span>Config</a>
</nav>

<script src="../assets/js/admin.js"></script>
<script>
let allProds = [];

async function loadProds() {
  const res  = await fetch('/api/products.php?action=list');
  const data = await res.json();
  if (data.success) { allProds = data.products; filterProds(); }
}

function filterProds() {
  const search = document.getElementById('prod-search').value.toLowerCase();
  const catF   = document.getElementById('cat-filter').value;
  let filtered = allProds.filter(p => {
    const ms = !search || p.nombre.toLowerCase().includes(search) || (p.descripcion||'').toLowerCase().includes(search);
    const mc = !catF   || p.categoria === catF;
    return ms && mc;
  });
  renderGrid(filtered);
}

function renderGrid(prods) {
  const grid = document.getElementById('prod-grid');
  if (!prods.length) {
    grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:3rem;color:var(--muted)">No se encontraron productos</div>';
    return;
  }
  const badgeMap = {popular:'⭐',new:'🆕',oferta:'🔥'};
  grid.innerHTML = prods.map(p => {
    const precio = Number(p.precio||0).toLocaleString('es-PY');
    const foto   = p.foto ? `<img src="${p.foto}" alt="${p.nombre}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">` : '';
    const badge  = p.etiqueta ? `<span style="position:absolute;top:6px;right:6px;background:var(--accent);color:#fff;font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:10px">${badgeMap[p.etiqueta]||p.etiqueta}</span>` : '';
    return `<div class="prod-card-admin">
      <div class="prod-card-img" style="background:#f1f5f9">
        ${foto}<span style="position:relative;z-index:1;${p.foto?'opacity:0':''}">${p.emoji||'📦'}</span>${badge}
      </div>
      <div class="prod-card-body">
        <div class="prod-card-cat">${p.categoria||'—'}</div>
        <div class="prod-card-name">${p.nombre}</div>
        <div class="prod-card-price" onclick="event.stopPropagation();editPriceInline(this,${p.id},${Number(p.precio||0)})" title="Tocá para editar precio">₲ ${precio}<span style="font-size:.7rem;color:var(--muted);font-weight:400"> /${p.unidad||'unid'}</span></div>
        <div class="prod-card-footer">
          <button class="btn btn-outline" onclick="openProductModal(${p.id})">✏️ Editar</button>
          <button class="btn btn-red" onclick="deleteProduct(${p.id},'${p.nombre.replace(/'/g,'')}')">🗑</button>
        </div>
      </div>
    </div>`;
  }).join('');
}

async function openProductModal(id) {
  document.getElementById('prod-modal-title').textContent = id ? 'Editar producto' : 'Nuevo producto';
  document.getElementById('prod-id').value = id || '';
  ['prod-nombre','prod-cat','prod-desc','prod-precio','prod-unidad','prod-medidas','prod-badge'].forEach(fid=>{
    const el=document.getElementById(fid); if(el) el.value='';
  });
  document.getElementById('prod-emoji').value = '📦';
  document.getElementById('prod-photo-preview').style.display = 'none';
  document.getElementById('prod-photo-current').value = '';
  document.getElementById('btn-clear-photo').style.display = 'none';
  document.getElementById('prod-photo-input').value = '';

  if (id) {
    const res  = await fetch(`/api/products.php?action=get&id=${id}`);
    const data = await res.json();
    if (data.success) {
      const p = data.product;
      document.getElementById('prod-nombre').value  = p.nombre||'';
      document.getElementById('prod-cat').value     = p.categoria||'';
      document.getElementById('prod-desc').value    = p.descripcion||'';
      document.getElementById('prod-precio').value  = p.precio||'';
      document.getElementById('prod-unidad').value  = p.unidad||'';
      document.getElementById('prod-medidas').value = p.medidas||'';
      document.getElementById('prod-badge').value   = p.etiqueta||'';
      document.getElementById('prod-emoji').value   = p.emoji||'📦';
      document.getElementById('prod-photo-current').value = p.foto||'';
      if (p.foto) {
        const prev = document.getElementById('prod-photo-preview');
        prev.src = p.foto; prev.style.display = 'block';
        document.getElementById('btn-clear-photo').style.display = 'inline-flex';
      }
    }
  }
  document.getElementById('overlay-product').classList.add('open');
  setTimeout(()=>document.getElementById('prod-nombre').focus(), 300);
}

function previewPhoto(e) {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = ev => {
    const img = new Image();
    img.onload = () => {
      const MAX = 1200;
      let w = img.width, h = img.height;
      if (w > MAX || h > MAX) {
        if (w > h) { h = Math.round(h * MAX / w); w = MAX; }
        else       { w = Math.round(w * MAX / h); h = MAX; }
      }
      const canvas = document.createElement('canvas');
      canvas.width = w; canvas.height = h;
      canvas.getContext('2d').drawImage(img, 0, 0, w, h);
      canvas.toBlob(blob => {
        window._compressedPhoto = new File([blob], 'foto.jpg', {type:'image/jpeg'});
      }, 'image/jpeg', 0.8);
      const prev = document.getElementById('prod-photo-preview');
      prev.src = canvas.toDataURL('image/jpeg', 0.8);
      prev.style.display = 'block';
      document.getElementById('btn-clear-photo').style.display = 'inline-flex';
    };
    img.src = ev.target.result;
  };
  reader.readAsDataURL(file);
}

function clearPhoto() {
  document.getElementById('prod-photo-preview').style.display = 'none';
  document.getElementById('prod-photo-input').value = '';
  document.getElementById('prod-photo-current').value = '';
  document.getElementById('btn-clear-photo').style.display = 'none';
  window._compressedPhoto = null;
}

async function saveProduct() {
  const nombre = document.getElementById('prod-nombre').value.trim();
  const cat    = document.getElementById('prod-cat').value;
  if (!nombre) { showToast('El nombre es obligatorio','error'); return; }
  if (!cat)    { showToast('Seleccioná una categoría','error'); return; }

  const id = document.getElementById('prod-id').value;
  const formData = new FormData();
  formData.append('action', id ? 'update' : 'create');
  formData.append('id', id);
  formData.append('nombre', nombre);
  formData.append('categoria', cat);
  formData.append('descripcion', document.getElementById('prod-desc').value.trim());
  formData.append('precio', document.getElementById('prod-precio').value||'0');
  formData.append('unidad', document.getElementById('prod-unidad').value.trim()||'unid');
  formData.append('medidas', document.getElementById('prod-medidas').value.trim());
  formData.append('etiqueta', document.getElementById('prod-badge').value);
  formData.append('emoji', document.getElementById('prod-emoji').value||'📦');
  formData.append('foto_actual', document.getElementById('prod-photo-current').value);

  const photoFile = window._compressedPhoto || document.getElementById('prod-photo-input').files[0];
  if (photoFile) formData.append('foto', photoFile);
  window._compressedPhoto = null;

  const btn = document.querySelector('#overlay-product .btn-accent');
  btn.textContent = 'Guardando...'; btn.disabled = true;

  try {
    const res  = await fetch('/api/products.php', {method:'POST', body:formData});
    const data = await res.json();
    if (data.success) {
      closeModal('product');
      showToast(id ? '✅ Producto actualizado' : '✅ Producto creado');
      loadProds();
    } else { showToast(data.error||'Error al guardar','error'); }
  } catch(e) { showToast('Error de conexión','error'); }
  finally { btn.textContent = '💾 Guardar producto'; btn.disabled = false; }
}

async function deleteProduct(id, nombre) {
  if (!confirm(`¿Eliminás "${nombre}"?`)) return;
  const res  = await fetch(`/api/products.php?action=delete&id=${id}`, {method:'DELETE'});
  const data = await res.json();
  if (data.success) { showToast('Producto eliminado'); loadProds(); }
  else showToast('Error al eliminar','error');
}

function closeModal(id) { document.getElementById('overlay-'+id).classList.remove('open'); }
document.querySelectorAll('.overlay').forEach(ov=>ov.addEventListener('click',e=>{if(e.target===ov)ov.classList.remove('open')}));
loadProds();
</script>
</body>
</html>
