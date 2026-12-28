<?php
function renderAdminStart(string $title, string $active) {
    $envayairUrl = 'https://envayair-1.onrender.com';
?><!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?> — Envayair</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  :root{color-scheme:light}
  body.admin-body{background:#f8fafc !important;color:#101C32 !important;font-family:'Inter',sans-serif !important;margin:0}
  .topbar{background:#ffffff !important;color:#0f172a !important;border-bottom:1px solid #e2e8f0 !important;position:fixed;top:0;left:0;right:0;height:56px;display:flex;align-items:center;justify-content:space-between;padding:0 1rem;z-index:50}
  .topbar-logo{color:#0f172a !important;font-weight:800;text-decoration:none;font-size:1.1rem}
  .topbar-logo span{color:#0ea5e9}
  .admin-layout{display:flex;padding-top:56px;min-height:100vh}
  .sidebar{width:240px;background:#0f172a !important;color:#f8fafc !important;padding:1rem .75rem;flex-shrink:0;display:flex;flex-direction:column;gap:4px}
  .sidebar-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#cbd5e1 !important;text-decoration:none;font-size:.9rem;font-weight:500;transition:all .15s}
  .sidebar-item:hover,.sidebar-item.active{background:#0ea5e9 !important;color:#ffffff !important}
  .admin-content{flex:1;padding:1.5rem;min-width:0;background:#f8fafc !important;color:#101C32 !important}
  .card,.stat-card,.prod-card,.modal{background:#ffffff !important;border:1px solid #e2e8f0 !important;color:#101C32 !important;border-radius:12px}
  .page-header h1,.page-header h2,h1,h2,h3,label,td,th{color:#101C32 !important}
  .table-wrap{background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow-x:auto}
  table{width:100%;border-collapse:collapse}
  th,td{padding:12px 14px;text-align:left;border-bottom:1px solid #e2e8f0;font-size:.9rem}
  th{background:#f8fafc;font-weight:600;color:#475569 !important;font-size:.8rem;text-transform:uppercase}
  input,select,textarea{background:#ffffff !important;color:#0f172a !important;border:1px solid #cbd5e1 !important;border-radius:8px;padding:8px 12px}
  @media (max-width: 768px) {
    .hamburger-btn{display:flex !important;flex-direction:column !important;gap:4px !important;background:none !important;border:none !important;padding:6px !important;cursor:pointer !important}
    .hamburger-btn span{display:block !important;width:20px !important;height:2px !important;background:#0f172a !important;border-radius:2px}
    .topbar-actions .btn{padding:4px 8px !important;font-size:.76rem !important;white-space:nowrap}
    .sidebar{position:fixed !important;left:-260px !important;top:56px !important;bottom:0 !important;z-index:60 !important;transition:left .25s ease !important}
    .sidebar.open{left:0 !important}
    .admin-content{padding:1rem}
  }
</style>
</head>
<body class="admin-body">
<div class="topbar">
  <div style="display:flex;align-items:center;gap:10px">
    <button class="hamburger-btn" onclick="document.querySelector('.sidebar').classList.toggle('open')" aria-label="Menú" style="color:#0f172a"><span></span><span></span><span></span></button>
    <a href="productos.php" class="topbar-logo">ENVA<span>YAIR</span></a>
  </div>
  <div class="topbar-actions" style="display:flex;gap:8px">
    <a href="../index.php" class="btn btn-outline btn-sm" target="_blank"><i class="bi bi-shop"></i> Ver catálogo</a>
    <a href="<?= $envayairUrl ?>" class="btn btn-outline btn-sm"><i class="bi bi-arrow-left"></i> Volver al sistema</a>
    <a href="logout.php" class="btn btn-outline btn-sm"><i class="bi bi-box-arrow-right"></i> Salir</a>
  </div>
</div>
<div class="admin-layout">
  <nav class="sidebar" onclick="if(event.target.closest('a')) this.classList.remove('open')">
    <a href="productos.php" class="sidebar-item <?= $active==='productos'?'active':'' ?>"><i class="bi bi-boxes"></i> Productos</a>
    <a href="ofertas.php" class="sidebar-item <?= $active==='ofertas'?'active':'' ?>"><i class="bi bi-tag"></i> Ofertas</a>
    <a href="categorias.php" class="sidebar-item <?= $active==='categorias'?'active':'' ?>"><i class="bi bi-tags"></i> Categorías</a>
    <a href="ajustes.php" class="sidebar-item <?= $active==='ajustes'?'active':'' ?>"><i class="bi bi-sliders"></i> Datos del catálogo</a>
    <a href="../index.php" target="_blank" class="sidebar-item"><i class="bi bi-shop"></i> Ver catálogo</a>
    <a href="<?= $envayairUrl ?>" class="sidebar-item"><i class="bi bi-arrow-left-circle"></i> Volver al sistema</a>
    <a href="logout.php" class="sidebar-item"><i class="bi bi-box-arrow-right"></i> Salir</a>
  </nav>
  <main class="admin-content">
<?php }
function renderAdminEnd() {
?>  </main>
</div>
</body>
</html>
<?php }

