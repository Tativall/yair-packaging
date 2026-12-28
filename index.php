<?php
require_once __DIR__ . '/config/pg.php';
$settings = [];
$settingsFile = __DIR__ . '/config/catalog_settings.json';
if (file_exists($settingsFile)) {
    $savedSettings = json_decode(file_get_contents($settingsFile), true);
    if (is_array($savedSettings)) $settings = $savedSettings;
}
$totalProds = 0;
$pdo = getPgConnection();
$ofertasActivas = [];
if ($pdo) {
    try {
        $rowsSet = $pdo->query("SELECT clave, valor FROM catalog_settings")->fetchAll();
        foreach ($rowsSet as $r) $settings[$r['clave']] = $r['valor'];
    } catch (Throwable $e) {}
    try {
        $totalProds = (int)$pdo->query("SELECT COUNT(*) FROM productos WHERE activo = true AND eliminado_en IS NULL")->fetchColumn();
        require_once __DIR__ . '/config/r2.php';
        $stmtOf = $pdo->prepare("SELECT o.*, p.nombre AS producto_nombre, p.precio_venta, p.unidad, COALESCE(NULLIF(o.imagen_url,''), p.foto, '') AS foto_final, COALESCE(s.stock, 0) AS stock FROM ofertas o JOIN productos p ON p.id = o.producto_id LEFT JOIN stock_actual s ON p.id = s.producto_id WHERE o.activo = true AND o.eliminado_en IS NULL AND p.activo = true AND p.eliminado_en IS NULL ORDER BY o.id DESC");
        $stmtOf->execute();
        $ofertasActivas = $stmtOf->fetchAll();
    } catch (Throwable $e) {}
}
$bizName   = $settings['nombre_negocio'] ?? 'Envayair';
$slogan    = $settings['slogan']         ?? 'Embalajes profesionales para tu negocio';
$whatsapp  = $settings['whatsapp']       ?? '595986537162'; 
$direccion = $settings['direccion']      ?? 'Asunción, Paraguay';
$horario   = $settings['horario']        ?? 'Lun-Vie 8:00-18:00 // Sab 08:00-13:00';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0f172a">
<link rel="manifest" href="manifest.json">
<title><?= htmlspecialchars($bizName) ?> — Catálogo</title>
<meta name="description" content="<?= htmlspecialchars($slogan) ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=10">
<link rel="stylesheet" href="assets/css/chat.css">
<style>
/* Extra catalog styles */
.filter-chips{display:flex;flex-wrap:wrap;gap:8px;padding:.85rem 1.25rem;justify-content:center;border-bottom:1px solid var(--border);background:var(--bg-card)}
.chip{display:inline-flex;align-items:center;gap:5px;padding:7px 14px;border-radius:20px;font-size:.8rem;font-weight:600;white-space:nowrap;cursor:pointer;border:1.5px solid var(--border);background:var(--bg-card);color:var(--text);transition:all .15s;flex-shrink:0}
.chip.active{background:var(--accent);border-color:var(--accent);color:#fff}
.hero-search{margin-top:1.25rem;max-width:460px;position:relative}
.hero-search input{width:100%;padding:12px 16px 12px 42px;border-radius:12px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.95);color:#0f172a;font-size:.95rem;outline:none;box-shadow:0 4px 16px rgba(0,0,0,.15)}
.hero-search::before{content:'🔍';position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:1rem}
:root{color-scheme:light}
html[data-theme="light"],:root{
  --bg-main:#EAF5FC;--bg-card:#ffffff;--border:#e2e8f0;--text:#0f172a;--muted:#5b6b7f;
  --topbar-bg:#ffffff;--topbar-text:#0f172a;
  --hero-bg:linear-gradient(120deg,#ffffff 0%,#e0f2fe 65%,#bae6fd 100%);--hero-text:#0f172a;--hero-sub:#334155;
  --price-color:#20AFA3;--cat-color:#0876A8;--btn-primary:#0876A8;
}
.catalog-bg{background:var(--bg-main) !important}
.topbar{background:var(--topbar-bg) !important;color:var(--topbar-text) !important;border-bottom:1px solid var(--border) !important}
.hero{background:var(--hero-bg) !important;color:var(--hero-text) !important;border-bottom:1px solid var(--border) !important}
.hero h1,.hero p,.hero .stat-val,.hero .hero-stats .stat-val{color:var(--hero-text) !important;text-shadow:none !important;filter:none !important;font-family:'Inter',sans-serif !important}
.hero .stat-val,.hero .hero-stats .stat-val{font-weight:600 !important;letter-spacing:-0.02em !important}
.hero .hero-badge{background:var(--btn-primary) !important;color:#fff !important}
.hero-stats .stat-lbl,.hero-stat span{color:var(--hero-sub) !important;opacity:0.85 !important;font-size:0.9rem !important;font-weight:600 !important;margin-top:4px !important;text-shadow:none !important}
.filter-chips{background:var(--bg-card) !important;border-bottom:1px solid var(--border) !important}
.product-card,.modal,.contact-strip{background:var(--bg-card) !important;border:1px solid var(--border) !important;color:var(--text) !important}
.product-name,.section-title{color:var(--text) !important}
.product-card,.product-card *{text-shadow:none !important;filter:none !important}
.product-card .product-name{color:#0f172a !important}
.product-card .price,.product-card .product-price{color:#0876A8 !important;font-weight:700 !important}
.product-card .price small,.product-card .product-unit,.product-card .product-foot span,.product-card .product-price span,.section-sub{color:#475569 !important;opacity:1 !important;font-size:0.85rem !important;font-weight:600 !important}
.hamburger-btn span{background:#0f172a !important}
.hero-actions{margin-top:12px !important}
.btn-whatsapp{background:#20AFA3 !important;border-color:#20AFA3 !important;color:#ffffff !important}
.btn-whatsapp:hover{background:#178f85 !important;border-color:#178f85 !important}
.product-card .product-cat{color:var(--cat-color) !important}
.product-card .btn-sm{background:var(--btn-primary) !important;color:#fff !important}
.side-menu{background:#14243A !important;color:#f8fafc !important;box-shadow:none !important}
.side-menu-header{padding:1.25rem 1.25rem .9rem !important;border-bottom:1px solid rgba(255,255,255,.06) !important}
.side-logo-icon{width:52px !important;height:52px !important;border-radius:14px !important;border:2px solid rgba(32,175,163,.45) !important;background:#ffffff !important;padding:3px !important}
.side-menu-body{padding:1.25rem !important;display:flex;flex-direction:column;gap:1.25rem}
.side-section{margin-bottom:0 !important;padding-bottom:0 !important;border-bottom:none !important}
.side-section-title{display:flex;align-items:center;gap:7px;font-size:.72rem !important;letter-spacing:.07em !important;text-transform:uppercase !important;color:#20AFA3 !important;font-weight:700 !important;margin-bottom:.5rem !important}
.side-text{color:#cbd5e1 !important;font-size:.86rem !important;line-height:1.55 !important}
.side-info-row{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);border-radius:10px;padding:.65rem .85rem}
.side-contact-btn.side-wa{background:rgba(32,175,163,.12) !important;border:1px solid rgba(32,175,163,.35) !important;border-radius:12px !important;padding:.75rem .9rem !important;box-shadow:none !important}
.side-share-btn{background:#0876A8 !important;color:#ffffff !important;border:none !important;border-radius:10px !important;padding:.7rem 1rem !important;font-weight:600 !important;box-shadow:none !important}
.side-share-url{display:none;gap:6px;width:100%;margin-top:.6rem}
.side-share-url.open{display:flex}
.side-share-url input{min-width:0 !important;flex:1 !important;color:#f8fafc !important}
.side-share-url button{flex-shrink:0 !important;white-space:nowrap !important}
@media (min-width: 769px) { #theme-btn { display: none !important; } }
[data-theme="light"] .filter-chips{background:#ffffff !important;border-bottom:1px solid #e2e8f0 !important}
.hero-inner-flex{display:flex;align-items:center;justify-content:space-between;gap:2rem;flex-wrap:wrap}
.hero-mascot img{width:210px;max-width:100%;filter:drop-shadow(0 12px 24px rgba(3,105,161,.25))}
@media (max-width: 768px) {
  .hero{padding:2rem 1rem !important}
  .hero-inner-flex{flex-direction:column !important;align-items:center !important;text-align:center !important;gap:1.25rem !important}
  .hero-search{margin-left:auto !important;margin-right:auto !important;width:100% !important}
  .hero-search #search-input{font-size:0.9rem !important;padding:10px 12px 10px 38px !important}
  .hero-actions{justify-content:center !important;margin-top:12px !important}
  .hero-mascot{order:2 !important}
  .hero-mascot img{max-width:95px !important;margin:0 auto !important}
  .hero-stats{justify-content:center !important;gap:24px !important;margin-top:1rem !important}
  #filter-chips{flex-wrap:nowrap !important;overflow-x:auto !important;justify-content:flex-start !important;scrollbar-width:none !important;-webkit-overflow-scrolling:touch !important;position:sticky !important;top:56px !important;z-index:30 !important;height:56px !important;align-items:center !important}
  #filter-chips::-webkit-scrollbar{display:none !important}
  #filter-chips .chip{flex-shrink:0 !important;white-space:nowrap !important}
  #chat-window.open{position:fixed !important;inset:0 !important;width:100% !important;max-width:100% !important;height:100dvh !important;max-height:100dvh !important;border-radius:0 !important;z-index:9999 !important;display:flex !important;flex-direction:column !important}
  #chat-window.open .chat-messages{flex:1 !important;overflow-y:auto !important}
  #chat-window.open .chat-input-area{margin-top:auto !important}
  #chat-fab{width:56px !important;height:56px !important}
  body:has(#chat-window.open) #chat-fab,body:has(#side-menu.open) #chat-fab,body:has(.overlay.open) #chat-fab{display:none !important}
  .overlay .modal,.modal{max-height:90dvh !important;overflow-y:auto !important}
  #overlay-order .modal .form-row{margin-bottom:0 !important;gap:0 !important}
  #overlay-order .modal .form-group{margin-bottom:16px !important}
  #overlay-order .modal .modal-footer{position:sticky !important;bottom:0 !important;background:var(--bg-card, #ffffff) !important;padding-top:12px !important;padding-bottom:4px !important;margin-top:8px !important;z-index:5 !important}
  .product-card .product-cat{display:none !important}
  .product-card .product-img{height:150px !important}
  .product-grid{display:grid !important;grid-template-columns:repeat(2,1fr) !important;gap:10px !important}
  .product-card .product-img img{object-fit:cover !important}
  .product-card .product-name{display:-webkit-box !important;-webkit-line-clamp:2 !important;-webkit-box-orient:vertical !important;overflow:hidden !important;min-height:2.6em !important}
  .product-card .product-foot{gap:8px !important;align-items:center !important}
  .product-card .product-price-wrap{display:flex !important;flex-direction:column !important}
  .product-card .product-price-label{font-size:0.65rem !important}
  .product-card .product-price{font-size:0.95rem !important;white-space:nowrap !important}
  .product-card .product-unit{font-size:0.72rem !important;white-space:nowrap !important}
  .product-card .btn-sm{min-height:44px !important;padding:0 16px !important;display:inline-flex !important;align-items:center !important;justify-content:center !important}
}
@media (min-width: 900px) {
  .hamburger-btn, .side-close, .sidebar-overlay { display: none !important; }
  .side-menu { position: fixed !important; left: 0 !important; top: 0 !important; bottom: 0 !important; width: 270px !important; transform: none !important; visibility: visible !important; opacity: 1 !important; z-index: 40 !important; background: #14243A !important; color: #f8fafc !important; border-right: 1px solid rgba(255,255,255,.06); }
  .side-menu .side-text, .side-menu .side-info-label { color: #cbd5e1 !important; }
  .side-menu .side-section-title, .side-menu .side-info-val, .side-menu .side-logo-name { color: #ffffff !important; }
  .catalog-bg { padding-left: 270px; }
  .topbar { left: 270px !important; right: 0 !important; width: auto !important; max-width: none !important; }
  .hero{padding:1.5rem 2rem !important}
  .hero-mascot img{width:135px !important}
  .catalog-wrap{max-width:100% !important;padding:1.5rem 2rem !important}
  .product-grid{display:grid !important;grid-template-columns:repeat(auto-fill,minmax(210px,1fr)) !important;gap:16px !important}
  .product-card .product-img{height:185px !important}
}
.empty-state{text-align:center;padding:4rem 1rem;color:#5b6b7f}
.empty-state .big{font-size:3.5rem;margin-bottom:.75rem}
</style>
  <script>document.documentElement.setAttribute("data-theme", "light");</script>
</head>
<body>
<div class="catalog-bg">

<!-- TOPBAR -->
<div class="topbar">
  <button class="hamburger-btn" onclick="openSidebar()" aria-label="Menú">
    <span></span><span></span><span></span>
  </button>
  <div class="topbar-logo"><?= htmlspecialchars($bizName) ?></div>
  <div class="topbar-actions">
    <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" target="_blank" class="btn btn-whatsapp btn-sm" aria-label="WhatsApp"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.125 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.266-.297.594-.375.797-.375.203 0 .391.016.563.016.188 0 .438-.078.672.5.25.609.859 2.094.938 2.25.078.156.125.328.016.531-.109.203-.156.328-.313.516-.156.188-.328.406-.469.547-.156.156-.328.328-.141.641.188.313.828 1.375 1.781 2.219 1.219 1.094 2.25 1.438 2.563 1.594.313.156.5.125.688-.078.188-.219.797-.922 1.016-1.234.203-.313.422-.266.703-.156.297.109 1.844.875 2.156 1.031.313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg></a>
    <button class="btn btn-ghost btn-sm" onclick="shareCatalog()">📤</button>
  </div>
</div>
<!-- ===== MENÚ LATERAL ===== -->
<div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>
<div class="side-menu" id="side-menu">
  <div class="side-menu-header">
    <div class="side-menu-logo">
      <div class="side-logo-icon" style="padding:0;overflow:hidden;background:#fff"><img src="assets/img/envy-color.png" alt="Envy" style="width:100%;height:100%;object-fit:contain"></div>
      <div>
        <div class="side-logo-name"><?= htmlspecialchars($bizName) ?></div>
        <div class="side-logo-sub">Embalajes profesionales</div>
      </div>
    </div>
    <button class="side-close" onclick="closeSidebar()">✕</button>
  </div>

  <div class="side-menu-body">

    <!-- Quiénes somos -->
    <div class="side-section">
      <div class="side-section-title"><i class="bi bi-building"></i> Quiénes somos</div>
      <p class="side-text">Somos una empresa especializada en embalajes y packaging profesional. Proveemos cartones, plásticos e isopor de calidad industrial para empresas y emprendedores.</p>
    </div>

    <!-- Horario -->
    <div class="side-section">
      <div class="side-section-title"><i class="bi bi-clock"></i> Horario de atención</div>
      <div class="side-info-row">
        <span class="side-info-val"><?= htmlspecialchars($horario) ?></span>
      </div>
    </div>

    <!-- Contacto -->
    <div class="side-section">
      <div class="side-section-title"><i class="bi bi-telephone"></i> Contacto</div>
      <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" target="_blank" class="side-contact-btn side-wa">
        <i class="bi bi-whatsapp" style="font-size:1.25rem;color:#20AFA3"></i>
        <div>
          <div class="side-contact-label">WhatsApp</div>
          <div class="side-contact-val">+<?= htmlspecialchars($whatsapp) ?></div>
        </div>
      </a>
      <?php if (false && !empty($settings['email_contacto'])): ?>
      <a href="mailto:<?= htmlspecialchars($settings['email_contacto']) ?>" class="side-contact-btn side-email">
        <span>📧</span>
        <div>
          <div class="side-contact-label">Email</div>
          <div class="side-contact-val"><?= htmlspecialchars($settings['email_contacto']) ?></div>
        </div>
      </a>
      <?php endif; ?>
    </div>

    <!-- Ubicación -->
    <div class="side-section">
      <div class="side-section-title"><i class="bi bi-geo-alt"></i> Ubicación</div>
      <div class="side-text"><?= htmlspecialchars($direccion) ?></div>
    </div>

    <!-- Compartir -->
    <div class="side-section">
      <div class="side-section-title"><i class="bi bi-share"></i> Compartir catálogo</div>
      <p class="side-text" style="margin-bottom:.75rem">Compartí este catálogo con tus clientes y proveedores.</p>
      <button class="side-share-btn" onclick="shareCatalog()">
        <i class="bi bi-box-arrow-up"></i> Compartir catálogo
      </button>
      <div class="side-share-url" id="share-url-box" style="display:none">
        <input type="text" id="share-url-input" readonly />
        <button onclick="copyUrl()">Copiar</button>
      </div>
    </div>

  </div>

  <div class="side-menu-footer">
    <div style="font-size:.75rem;color:rgba(178,165,159,.5);text-align:center">© <?= date('Y') ?> <?= htmlspecialchars($bizName) ?></div>
  </div>
</div>


<!-- HERO -->
<div class="hero">
  <div class="hero-inner hero-inner-flex">
    <div style="flex:1;min-width:260px">
    <div class="hero-badge">✨ Catálogo Oficial</div>
    <h1><span><?= htmlspecialchars($bizName) ?></span><br>Productos &amp; Embalajes</h1>
    <p><?= htmlspecialchars($slogan) ?></p>
    <div class="hero-search" style="display:flex;gap:8px;align-items:center">
      <input type="text" id="search-input" placeholder="Buscar producto (ej: bandeja, bolsa, film...)" oninput="updateLiveSearch()" onkeydown="if(event.key==='Enter') executeSearch()">
      <button type="button" class="btn btn-accent" style="background:#0876A8;color:#fff;padding:10px 16px;border-radius:10px;white-space:nowrap" onclick="executeSearch()">Buscar</button>
    </div>
    <div id="search-live-count" style="min-height:20px;font-size:.82rem;color:#475569;margin-top:6px;font-weight:600"></div>
    <div class="hero-actions">
      <button class="btn btn-accent btn-lg" onclick="openOrderModal(null,'')">📋 Hacer pedido</button>
      <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=Hola!%20Vi%20su%20cat%C3%A1logo%20y%20quiero%20m%C3%A1s%20informaci%C3%B3n." target="_blank" class="btn btn-whatsapp btn-lg"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.125 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.266-.297.594-.375.797-.375.203 0 .391.016.563.016.188 0 .438-.078.672.5.25.609.859 2.094.938 2.25.078.156.125.328.016.531-.109.203-.156.328-.313.516-.156.188-.328.406-.469.547-.156.156-.328.328-.141.641.188.313.828 1.375 1.781 2.219 1.219 1.094 2.25 1.438 2.563 1.594.313.156.5.125.688-.078.188-.219.797-.922 1.016-1.234.203-.313.422-.266.703-.156.297.109 1.844.875 2.156 1.031.313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg> WhatsApp</a>
    </div>
    </div>
    <div class="hero-mascot" style="flex-shrink:0;text-align:center">
      <img src="assets/img/envy-color.png" alt="Envy Envayair">
    </div>
    <div class="hero-stats">
      <div class="hero-stat"><strong id="stat-total"><?= $totalProds ?></strong><span>Productos</span></div>
      <div class="hero-stat"><strong>24h</strong><span>Entrega</span></div>
      <div class="hero-stat"><strong>15+</strong><span>Años</span></div>
    </div>
  </div>
</div>

<!-- FILTER CHIPS -->
<div style="background:linear-gradient(90deg,#0369a1,#0284c7);color:#fff;padding:.65rem 1.25rem;display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;font-size:.88rem;font-weight:600">
  <span>🔥 ¡Precios mayoristas disponibles a partir de 3 unidades!</span>
  <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=Hola!%20Quiero%20consultar%20por%20precios%20mayoristas%20y%20ofertas." target="_blank" style="background:#fff;color:#0369a1;padding:4px 12px;border-radius:20px;text-decoration:none;font-size:.8rem;font-weight:700">Consultar ofertas →</a>
</div>
<div class="filter-chips" id="filter-chips">
  <div class="chip active" onclick="filterCat('all',this)">🏪 Todos</div>
  <!-- Se cargan dinámicamente -->
</div>

<!-- CATÁLOGO -->
<div class="catalog-wrap">
  <?php if (!empty($ofertasActivas)):
    $dest = $ofertasActivas[0];
    $destImg = !empty($dest['foto_final']) ? r2Url($dest['foto_final']) : '';
    $destBase = (float)$dest['precio_venta'];
    $destFinal = $destBase;
    $destBadge = 'OFERTA';
    if ($dest['tipo'] === 'porcentaje' && $dest['porcentaje_descuento'] !== null) {
        $destFinal = round($destBase * (1 - ((float)$dest['porcentaje_descuento'] / 100)));
        $destBadge = (float)$dest['porcentaje_descuento'] . '% DE DESCUENTO';
    } elseif ($dest['tipo'] === 'precio_fijo' && $dest['precio_oferta'] !== null) {
        $destFinal = (float)$dest['precio_oferta'];
    } elseif ($dest['tipo'] === '2x1') {
        $destBadge = 'PROMOCIÓN 2x1';
    }
    $destMin = max(1, (int)($dest['cantidad_minima'] ?? 1));
  ?>
  <!-- 1. BANNER DESTACADO -->
  <div id="ofertas-destacadas" style="background:linear-gradient(120deg,#0876A8 0%,#0284c7 65%,#20AFA3 100%);border-radius:16px;padding:1.5rem 2rem;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap;margin-bottom:1.5rem;box-shadow:0 10px 25px rgba(8,118,168,.2)">
    <div style="flex:1;min-width:220px">
      <div style="display:inline-block;background:#dc2626;color:#fff;font-size:.75rem;font-weight:800;padding:4px 12px;border-radius:20px;margin-bottom:.6rem">🔥 ¡OFERTAS ACTIVAS!</div>
      <h2 style="margin:0 0 .35rem;font-size:1.5rem;color:#fff !important"><?= htmlspecialchars($dest['producto_nombre']) ?></h2>
      <div style="font-size:.9rem;color:#e0f2fe;margin-bottom:.75rem">
        <?= htmlspecialchars($destBadge) ?> · <?= $destMin > 1 ? "Desde {$destMin} " . htmlspecialchars($dest['unidad'] ?: 'un.') : 'Desde la 1ra unidad' ?>
      </div>
      <div style="display:flex;align-items:baseline;gap:10px;margin-bottom:1rem">
        <span style="font-size:1.75rem;font-weight:800;color:#fff">₲ <?= number_format($destFinal,0,',','.') ?></span>
        <?php if ($destFinal < $destBase): ?>
          <span style="font-size:1rem;text-decoration:line-through;color:#bae6fd">₲ <?= number_format($destBase,0,',','.') ?></span>
        <?php endif; ?>
      </div>
      <a href="#ofertas-activas" style="display:inline-block;background:#fff;color:#0876A8;padding:8px 16px;border-radius:20px;font-weight:700;font-size:.85rem;text-decoration:none">Ver todas las ofertas →</a>
    </div>
    <?php if ($destImg): ?>
      <div style="flex-shrink:0;background:#fff;padding:8px;border-radius:14px;box-shadow:0 8px 20px rgba(0,0,0,.15)">
        <img src="<?= htmlspecialchars($destImg) ?>" alt="<?= htmlspecialchars($dest['producto_nombre']) ?>" style="width:150px;height:150px;object-fit:cover;border-radius:10px;display:block">
      </div>
    <?php endif; ?>
  </div>

  <!-- 2. LISTADO DE OFERTAS ACTIVAS -->
  <div id="ofertas-activas" class="section-block" style="margin-bottom:2rem">
    <div class="section-header">
      <div class="section-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-fire"></i></div>
      <div>
        <div class="section-title">Ofertas activas</div>
        <div class="section-sub"><?= count($ofertasActivas) ?> promoción<?= count($ofertasActivas)>1?'es':'' ?> disponible<?= count($ofertasActivas)>1?'s':'' ?></div>
      </div>
    </div>
    <div class="product-grid">
      <?php foreach ($ofertasActivas as $of):
        $imgOf = !empty($of['foto_final']) ? r2Url($of['foto_final']) : '';
        $dispOf = (float)$of['stock'] > 0;
        $minOf = max(1, (int)($of['cantidad_minima'] ?? 1));
        $precioBase = (float)$of['precio_venta'];
        $precioFinal = $precioBase;
        if ($of['tipo'] === 'porcentaje' && $of['porcentaje_descuento'] !== null) {
            $precioFinal = round($precioBase * (1 - ((float)$of['porcentaje_descuento'] / 100)));
            $badgeOf = (float)$of['porcentaje_descuento'] . '% OFF';
        } elseif ($of['tipo'] === 'precio_fijo' && $of['precio_oferta'] !== null) {
            $precioFinal = (float)$of['precio_oferta'];
            $badgeOf = 'OFERTA';
        } elseif ($of['tipo'] === '2x1') {
            $badgeOf = '2x1';
        } else {
            $badgeOf = 'PROMO';
        }
      ?>
      <div class="product-card" onclick="openOrderModal(<?= (int)$of['producto_id'] ?>,'<?= htmlspecialchars(addslashes($of['producto_nombre'])) ?>')">
        <div class="product-img" style="background:#fff7ed">
          <?php if ($imgOf): ?><img src="<?= htmlspecialchars($imgOf) ?>" alt="<?= htmlspecialchars($of['producto_nombre']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0"><?php endif; ?>
          <span class="emoji-fallback" style="<?= $imgOf?'opacity:0':'' ?>">🔥</span>
          <span class="prod-badge" style="background:#16a34a;color:#fff"><?= htmlspecialchars($badgeOf) ?></span>
        </div>
        <div class="product-body">
          <div class="product-cat" style="color:#d97706">OFERTA</div>
          <div class="product-name"><?= htmlspecialchars($of['producto_nombre']) ?></div>
          <div style="font-size:.75rem;font-weight:600;margin-top:4px;color:<?= $dispOf?'#16a34a':'#dc2626' ?>">
            <i class="bi <?= $dispOf?'bi-check-circle-fill':'bi-x-circle-fill' ?>"></i> <?= $dispOf?'Disponible':'Agotado' ?>
          </div>
          <div style="font-size:.72rem;color:#0876A8;font-weight:600;margin-top:2px">
            <?= $minOf > 1 ? "Desde {$minOf} " . htmlspecialchars($of['unidad'] ?: 'un.') : 'Desde la 1ra unidad' ?>
          </div>
          <div class="product-foot">
            <div>
              <?php if ($precioFinal < $precioBase): ?>
                <div style="font-size:.72rem;text-decoration:line-through;color:#64748b">₲ <?= number_format($precioBase,0,',','.') ?></div>
                <div class="price">₲ <?= number_format($precioFinal,0,',','.') ?> <small>/<?= htmlspecialchars($of['unidad'] ?: 'unidad') ?></small></div>
              <?php else: ?>
                <div class="price">₲ <?= number_format($precioBase,0,',','.') ?> <small>/<?= htmlspecialchars($of['unidad'] ?: 'unidad') ?></small></div>
              <?php endif; ?>
            </div>
            <button class="btn btn-accent btn-sm" onclick="event.stopPropagation();openOrderModal(<?= (int)$of['producto_id'] ?>,'<?= htmlspecialchars(addslashes($of['producto_nombre'])) ?>')"><?= $dispOf?'Pedir':'Consultar' ?></button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <a href="#ofertas-destacadas" style="position:fixed;bottom:86px;right:20px;z-index:45;background:#0876A8;color:#fff;padding:8px 14px;border-radius:24px;font-size:.82rem;font-weight:700;text-decoration:none;box-shadow:0 6px 18px rgba(8,118,168,.35)">🔥 Ofertas →</a>
  <?php endif; ?>
  <div id="catalog-content" style="scroll-margin-top:125px">
    <div class="empty-state"><div class="big">⏳</div><p>Cargando productos...</p></div>
  </div>

  <!-- CONTACT STRIP -->
  <div class="contact-strip">
    <div>
      <h2 style="color:#0f172a !important">¿Necesitás envases para tu negocio?</h2>
      <p style="color:#475569 !important">Venta por mayor y menor. Escribinos y te pasamos precios y disponibilidad.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:.5rem">
      <button class="btn btn-accent" onclick="openOrderModal(null,'')">📋 Pedir ahora</button>
      <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" target="_blank" class="btn btn-whatsapp">💬 WhatsApp</a>
    </div>
  </div>

  <footer style="margin-top:2.5rem;padding:1.75rem 1.25rem;background:#14243A;border-radius:14px;text-align:center;color:#cbd5e1;font-size:.85rem">
    <div style="font-weight:700;color:#ffffff;margin-bottom:.35rem"><?= htmlspecialchars($bizName) ?> — <?= htmlspecialchars($slogan) ?></div>
    <div style="color:#cbd5e1">📍 <?= htmlspecialchars($direccion) ?> · 🕐 <?= htmlspecialchars($horario) ?> · 💬 <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" target="_blank" style="color:#20AFA3;text-decoration:none;font-weight:600">WhatsApp</a></div>
    <div style="margin-top:.5rem;font-size:.78rem;color:#cbd5e1">© <?= date('Y') ?> <?= htmlspecialchars($bizName) ?>. Todos los derechos reservados.</div>
  </footer>
</div>

<!-- MODAL PEDIDO -->
<div class="overlay" id="overlay-order">
  <div class="modal" style="max-width:480px">
    <div class="modal-handle"></div>
    <button class="modal-close" onclick="closeModal('order')">✕</button>
    <h3>Hacer un pedido</h3>
    <p class="modal-sub">Completá tus datos y te contactamos enseguida</p>
    <input type="hidden" id="order-product-id" />
    <div class="form-group">
      <label>Tu nombre *</label>
      <input type="text" id="order-name" placeholder="Ej: Juan García" autocomplete="name" />
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Teléfono *</label>
        <input type="tel" id="order-phone" placeholder="0981 000 000" autocomplete="tel" inputmode="tel" />
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" id="order-email" placeholder="tu@email.com" autocomplete="email" />
      </div>
    </div>
    <div class="form-group">
      <label>Empresa (opcional)</label>
      <input type="text" id="order-company" placeholder="Nombre de tu empresa" />
    </div>
    <div class="form-group">
      <label>Producto de interés</label>
      <input type="text" id="order-product-name" placeholder="¿Qué producto buscás?" />
      <div id="order-offer-box" style="display:none;margin-top:8px;padding:10px 12px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;font-size:.82rem;color:#166534"></div>
    </div>
    <div class="form-group">
      <label>Cantidad aprox.</label>
      <input type="text" id="order-qty" placeholder="Ej: 10" oninput="updateOrderCalc()" />
      <div id="order-calc-box" style="display:none;margin-top:6px;padding:8px 10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;font-size:.82rem;color:#0f172a"></div>
    </div>
    <div class="form-group">
      <label>Comentarios</label>
      <textarea id="order-notes" placeholder="Ej: Dirección de entrega, horario, consulta..."></textarea>
    </div>
    <div class="modal-footer">
      <button class="btn btn-whatsapp btn-block" style="flex:1" onclick="submitOrder('whatsapp')">💬 WhatsApp</button>
      <button class="btn btn-accent btn-block" style="flex:1" onclick="submitOrder('email')">📧 Email</button>
    </div>
  </div>
</div>

<script>
let allProducts = [];
let currentFilter = 'all';
const activeOfferIds = new Set(<?= json_encode(array_map(fn($o) => (int)$o['producto_id'], $ofertasActivas)) ?>);
const activeOffersMap = <?= json_encode(array_reduce($ofertasActivas, function($acc, $o) {
    $base = (float)$o['precio_venta'];
    $final = $base;
    $label = 'OFERTA';
    if ($o['tipo'] === 'porcentaje' && $o['porcentaje_descuento'] !== null) {
        $final = round($base * (1 - ((float)$o['porcentaje_descuento'] / 100)));
        $label = (float)$o['porcentaje_descuento'] . '% OFF';
    } elseif ($o['tipo'] === 'precio_fijo' && $o['precio_oferta'] !== null) {
        $final = (float)$o['precio_oferta'];
    } elseif ($o['tipo'] === '2x1') {
        $label = '2x1';
    }
    $acc[(int)$o['producto_id']] = [
        'tipo' => $o['tipo'],
        'label' => $label,
        'base' => $base,
        'final' => $final,
        'min' => max(1, (int)($o['cantidad_minima'] ?? 1)),
        'unidad' => $o['unidad'] ?: 'unidad',
    ];
    return $acc;
}, []), JSON_UNESCAPED_UNICODE) ?>;

async function loadProducts() {
  try {
    const [prodRes, catRes] = await Promise.all([
      fetch('/api/products.php?action=list&active=1'),
      fetch('/api/categorias.php?action=list')
    ]);
    const prodData = await prodRes.json();
    const catData  = await catRes.json();

    if (prodData.success) {
      allProducts = prodData.products;
      document.getElementById('stat-total').textContent = allProducts.length;
    }
    if (catData.success) buildChips(catData.categorias);
    renderCatalog();
  } catch(e) {
    document.getElementById('catalog-content').innerHTML = '<div class="empty-state"><div class="big">⚠️</div><p>Error cargando productos</p></div>';
  }
}

function buildChips(cats) {
  const wrap = document.getElementById('filter-chips');
  const used = [...new Set(allProducts.map(p=>p.categoria).filter(Boolean))];
  const filtered = cats.filter(c => used.includes(c.nombre));
  filtered.forEach(c => {
    const chip = document.createElement('div');
    chip.className = 'chip';
    chip.innerHTML = `${c.icono} ${c.nombre}`;
    chip.onclick = () => filterCat(c.nombre, chip);
    wrap.appendChild(chip);
  });
}

function filterCat(cat, btn) {
  currentFilter = cat;
  document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
  btn.classList.add('active');
  renderCatalog();
}

function updateLiveSearch() {
  const q = (document.getElementById('search-input')?.value || '').trim().toLowerCase();
  const el = document.getElementById('search-live-count');
  if (!el) return;
  if (!q) { el.textContent = ''; renderCatalog(); return; }
  const count = allProducts.filter(p => (p.nombre || '').toLowerCase().includes(q) || (p.codigo || '').toLowerCase().includes(q) || (p.categoria || '').toLowerCase().includes(q)).length;
  el.textContent = `${count} producto${count === 1 ? '' : 's'} coincide${count === 1 ? '' : 'n'}`;
  renderCatalog();
}
function executeSearch() {
  const inp = document.getElementById('search-input');
  if (inp) inp.blur();
  renderCatalog();
  const target = document.getElementById('catalog-content');
  if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
function clearSearch() {
  const inp = document.getElementById('search-input');
  if (inp) inp.value = '';
  const el = document.getElementById('search-live-count');
  if (el) el.textContent = '';
  renderCatalog();
}
function renderCatalog() {
  let filtered = allProducts;
  if (currentFilter !== 'all') filtered = allProducts.filter(p => p.categoria === currentFilter);
  const q = (document.getElementById('search-input')?.value || '').trim().toLowerCase();
  if (q) filtered = filtered.filter(p => (p.nombre || '').toLowerCase().includes(q) || (p.codigo || '').toLowerCase().includes(q) || (p.categoria || '').toLowerCase().includes(q));

  const catColors = {};
  const container = document.getElementById('catalog-content');

  if (!filtered.length) {
    if (q) {
      container.innerHTML = `<div class="empty-state"><div class="big">🔍</div><p>No encontramos «${esc(q)}».</p><a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=${encodeURIComponent('Hola! Estoy buscando: ' + q)}" target="_blank" class="btn btn-whatsapp" style="margin-top:10px">Consultanos por WhatsApp</a> <button class="btn btn-outline" style="margin-top:10px" onclick="clearSearch()">Limpiar búsqueda</button></div>`;
    } else {
      container.innerHTML = '<div class="empty-state"><div class="big">📭</div><p>No hay productos en esta categoría</p></div>';
    }
    return;
  }

  // Group by category
  const grouped = {};
  filtered.forEach(p => {
    if (!grouped[p.categoria]) grouped[p.categoria] = [];
    grouped[p.categoria].push(p);
  });

  let html = '';
  Object.entries(grouped).forEach(([cat, items]) => {
    html += `<div style="margin-bottom:2rem">
      <div class="section-header">
        <div class="section-icon" style="background:${items[0].cat_color||'#f1f5f9'}">${items[0].cat_icono||'📦'}</div>
        <div>
          <div class="section-title">${cat}</div>
          <div class="section-sub">${items.length} producto${items.length>1?'s':''}</div>
        </div>
      </div>
      <div class="product-grid">
        ${items.map(p => renderCard(p)).join('')}
      </div>
    </div>`;
  });
  container.innerHTML = html;
}

function renderCard(p) {
  const sizes = p.medidas ? p.medidas.split(',').slice(0,3).map(s=>`<span class="size-tag">${s.trim()}</span>`).join('') : '';
  const badgeMap = {popular:'Popular',new:'Nuevo',oferta:'Oferta'};
  const isOffer = activeOfferIds.has(Number(p.id));
  const badge = isOffer ? '<span class="prod-badge" style="background:#16a34a;color:#fff">EN OFERTA</span>' : (p.etiqueta ? `<span class="prod-badge badge-${p.etiqueta}-img">${badgeMap[p.etiqueta]}</span>` : '');
  const img   = p.foto ? `<img src="${p.foto}" alt="${esc(p.nombre)}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">` : '';
  const precio = Number(p.precio||0).toLocaleString('es-PY');
  return `<div class="product-card" onclick="openOrderModal(${p.id},'${esc(p.nombre)}')">
    <div class="product-img" style="background:${p.cat_color||'#f1f5f9'};position:relative;overflow:hidden">
      ${img}<span class="emoji-fallback" style="${p.foto?'opacity:0':''}">${p.emoji||'📦'}</span>${badge}
    </div>
    <div class="product-body">
      <div class="product-cat">${p.categoria}</div>
      <div class="product-name">${esc(p.nombre)}</div>
      <div class="product-desc">${esc(p.descripcion||'')}</div>
      ${sizes?`<div class="product-sizes">${sizes}</div>`:''}
      <div class="product-footer">
        <div><div class="price-label">Desde</div><div class="price">₲ ${precio} <small>/${esc(p.unidad||'unidad')}</small></div></div>
        <button class="btn btn-accent btn-sm" onclick="event.stopPropagation();openOrderModal(${p.id},'${esc(p.nombre)}')">Pedir</button>
      </div>
    </div>
  </div>`;
}

function updateOrderCalc() {
  const pid = Number(document.getElementById('order-product-id').value || 0);
  const of = activeOffersMap[pid];
  const calcBox = document.getElementById('order-calc-box');
  if (!of || !calcBox) { if (calcBox) calcBox.style.display = 'none'; return; }
  const qty = parseInt(document.getElementById('order-qty').value, 10) || 0;
  if (qty <= 0) { calcBox.style.display = 'none'; return; }
  calcBox.style.display = 'block';
  if (qty >= of.min) {
    const total = qty * of.final;
    const ahorro = Math.max(0, qty * (of.base - of.final));
    calcBox.innerHTML = `<div><strong>Total con oferta:</strong> ₲ ${total.toLocaleString('es-PY')} (₲ ${of.final.toLocaleString('es-PY')} c/u)</div>` +
      (ahorro > 0 ? `<div style="color:#16a34a;font-weight:700">¡Ahorrás ₲ ${ahorro.toLocaleString('es-PY')}!</div>` : '');
  } else {
    const total = qty * of.base;
    const faltan = of.min - qty;
    calcBox.innerHTML = `<div><strong>Total normal:</strong> ₲ ${total.toLocaleString('es-PY')} (₲ ${of.base.toLocaleString('es-PY')} c/u)</div>` +
      `<div style="color:#d97706;font-weight:600">Te faltan ${faltan} ${of.unidad}(s) para activar la oferta (${of.label}).</div>`;
  }
}
function openOrderModal(id, name) {
  document.getElementById('order-product-id').value   = id||'';
  document.getElementById('order-product-name').value = name||'';
  ['order-name','order-phone','order-email','order-company','order-qty'].forEach(i=>document.getElementById(i).value='');
  document.getElementById('order-notes').value='';
  const ofBox = document.getElementById('order-offer-box');
  const calcBox = document.getElementById('order-calc-box');
  if (calcBox) calcBox.style.display = 'none';
  const of = activeOffersMap[Number(id)];
  if (of && ofBox) {
    ofBox.style.display = 'block';
    ofBox.innerHTML = `<div><strong>🔥 ${of.label}</strong> — ${of.min > 1 ? `Desde ${of.min} ${of.unidad}(s)` : 'Desde la 1ra unidad'}</div>` +
      `<div>Normal: <span style="text-decoration:line-through">₲ ${of.base.toLocaleString('es-PY')}</span> · <strong>Oferta: ₲ ${of.final.toLocaleString('es-PY')}</strong></div>`;
  } else if (ofBox) {
    ofBox.style.display = 'none';
  }
  document.getElementById('overlay-order').classList.add('open');
  setTimeout(()=>document.getElementById('order-name').focus(),300);
}

function closeModal(id) { document.getElementById('overlay-'+id).classList.remove('open'); }

async function submitOrder(via) {
  const name  = document.getElementById('order-name').value.trim();
  const phone = document.getElementById('order-phone').value.trim();
  if (!name||!phone) { showToast('Nombre y teléfono son obligatorios','error'); return; }
  const payload = {
    nombre:name, telefono:phone,
    email:document.getElementById('order-email').value.trim(),
    empresa:document.getElementById('order-company').value.trim(),
    producto:document.getElementById('order-product-name').value.trim(),
    cantidad:document.getElementById('order-qty').value.trim(),
    medida:document.getElementById('order-size').value.trim(),
    notas:document.getElementById('order-notes').value.trim(), via
  };
  try {
    document.querySelectorAll('#overlay-order .btn').forEach(b=>b.disabled=true);
    const res  = await fetch('/api/orders.php?action=create',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
    const data = await res.json();
    if (data.success) {
      closeModal('order');
      showToast('✅ Pedido enviado. Te contactamos pronto!');
      if (via==='whatsapp'&&data.whatsapp_url) setTimeout(()=>window.open(data.whatsapp_url,'_blank'),600);
      if (via==='email'&&data.email_url)       setTimeout(()=>window.open(data.email_url,'_blank'),600);
    } else showToast(data.error||'Error','error');
  } catch(e){ showToast('Error de conexión','error'); }
  finally { document.querySelectorAll('#overlay-order .btn').forEach(b=>b.disabled=false); }
}

function esc(s){ return String(s||'').replace(/'/g,"&#39;").replace(/</g,'&lt;'); }

function showToast(msg,type='success'){
  let wrap=document.getElementById('toast-wrap');
  if(!wrap){wrap=document.createElement('div');wrap.id='toast-wrap';wrap.className='toast-wrap';document.body.appendChild(wrap);}
  const t=document.createElement('div');t.className=`toast ${type}`;t.textContent=msg;wrap.appendChild(t);
  setTimeout(()=>t.remove(),3500);
}

document.querySelectorAll('.overlay').forEach(ov=>ov.addEventListener('click',e=>{if(e.target===ov)ov.classList.remove('open')}));
loadProducts();
</script>
</div>

<script>
function openSidebar() {
  document.getElementById('side-menu').classList.add('open');
  document.getElementById('sidebar-overlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('side-menu').classList.remove('open');
  document.getElementById('sidebar-overlay').classList.remove('open');
  document.body.style.overflow = '';
}
function shareCatalog() {
  const url = window.location.origin + '/catalogo';
  const box = document.getElementById('share-url-box');
  const isOpen = box.classList.toggle('open');
  box.style.display = isOpen ? 'flex' : 'none';
  if (isOpen) {
    document.getElementById('share-url-input').value = url;
    if (navigator.share) {
      navigator.share({ title: '<?= htmlspecialchars($bizName) ?>', text: 'Mirá nuestro catálogo de embalajes', url }).catch(()=>{});
    }
  }
}
function copyUrl() {
  const input = document.getElementById('share-url-input');
  const btn = document.querySelector('#share-url-box button');
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(input.value).catch(()=>{});
  } else {
    input.select();
    document.execCommand('copy');
  }
  if (btn) {
    const orig = btn.textContent;
    btn.textContent = '¡Copiado!';
    setTimeout(() => { btn.textContent = orig; }, 2000);
  }
  showToast('✅ Enlace copiado!');
}
</script>

<!-- CHAT WIDGET -->
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/dist/umd/supabase.js"></script>
<script src="assets/js/chat-widget.js?v=9"></script>

</body>
</html>
