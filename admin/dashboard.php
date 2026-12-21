<?php
// =====================================================
// admin/dashboard.php — Panel principal
// =====================================================
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();

$pdo = getPgConnection();
$totalProds  = 0;
if ($pdo) {
    try {
        $totalProds = (int)$pdo->query("SELECT COUNT(*) FROM productos WHERE activo = true AND eliminado_en IS NULL")->fetchColumn();
    } catch (Throwable $e) {}
}
$totalOrders = 0;
$newOrders   = 0;
$todayOrders = 0;
$recientes   = [];
$bizName     = 'Envayair';

$estadoLabel = ['nuevo'=>'Nuevo','leido'=>'Leído','en_proceso'=>'En proceso','completado'=>'Completado','cancelado'=>'Cancelado'];
$estadoBadge = ['nuevo'=>'nuevo','leido'=>'leido','en_proceso'=>'proceso','completado'=>'hecho','cancelado'=>'cancelado'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — <?= htmlspecialchars($bizName) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  body.admin-body{background:#f1f5f9 !important;color:#0f172a !important;font-family:'Inter',sans-serif !important}
  .topbar{background:#ffffff !important;color:#0f172a !important;border-bottom:1px solid #e2e8f0 !important}
  .topbar-logo{color:#0f172a !important}
  .sidebar{background:#0f172a !important;color:#f8fafc !important}
  .sidebar-item{color:#cbd5e1 !important}
  .sidebar-item.active,.sidebar-item:hover{background:#0ea5e9 !important;color:#fff !important}
  .stat-card,.card{background:#ffffff !important;border:1px solid #e2e8f0 !important;color:#0f172a !important}
  .stat-card-val{color:#0f172a !important}
</style>

  <script>if(localStorage.getItem("theme")==="light") document.documentElement.setAttribute("data-theme","light");</script>
</head>
<body class="admin-body">
<div class="topbar">
  <button class="hamburger-btn" onclick="document.querySelector('.sidebar').classList.toggle('open')" aria-label="Menú"><span></span><span></span><span></span></button>
  <a href="../index.php" class="topbar-logo"><?= htmlspecialchars($bizName) ?></a>
  <div class="topbar-actions">
      <button class="btn btn-ghost btn-sm" onclick="toggleTheme()" title="Tema">🌓</button>
    <a href="../index.php" class="btn btn-ghost btn-sm" target="_blank">Ver catálogo</a>
    <a href="logout.php" class="btn btn-ghost btn-sm">Salir</a>
  </div>
</div>

<div class="admin-layout">
  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-section">Principal</div>
    <a href="dashboard.php" class="sidebar-item active"><span>📊</span> Dashboard</a>
    <a href="productos.php" class="sidebar-item"><span>📦</span> Productos</a>
    <a href="pedidos.php" class="sidebar-item">
      <span>🛒</span> Pedidos
      <?php if ($newOrders > 0): ?><span class="sidebar-badge"><?= $newOrders ?></span><?php endif; ?>
    </a>
    <div class="sidebar-section">Atención</div>
    <a href="soporte.php" class="sidebar-item"><span>💬</span> Soporte en vivo <span class="sidebar-badge" id="sb-chat-badge" style="display:none">!</span></a>
    <div class="sidebar-section">Configuración</div>
    <a href="ajustes.php" class="sidebar-item"><span>⚙️</span> Ajustes</a>
  </div>

  <!-- CONTENT -->
  <div class="admin-content">
    <div class="page-header">
      <div>
        <div class="page-title">Dashboard</div>
        <div class="page-sub">Bienvenido al panel de <?= htmlspecialchars($bizName) ?></div>
      </div>
      <a href="productos.php" class="btn btn-accent">+ Nuevo producto</a>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card stat-accent">
        <div class="stat-label">Productos activos</div>
        <div class="stat-value"><?= $totalProds ?></div>
        <div class="stat-desc">en el catálogo</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Pedidos nuevos</div>
        <div class="stat-value"><?= $newOrders ?></div>
        <div class="stat-desc">sin leer</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total pedidos</div>
        <div class="stat-value"><?= $totalOrders ?></div>
        <div class="stat-desc">recibidos</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Pedidos hoy</div>
        <div class="stat-value"><?= $todayOrders ?></div>
        <div class="stat-desc">en el día</div>
      </div>
    </div>

    <!-- ÚLTIMOS PEDIDOS -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Últimos pedidos</div>
        <a href="pedidos.php" class="btn btn-outline btn-sm">Ver todos →</a>
      </div>
      <?php if (!$recientes): ?>
        <p style="color:var(--muted);font-size:.88rem;text-align:center;padding:2rem">No hay pedidos aún. Aparecerán cuando los clientes hagan pedidos desde el catálogo.</p>
      <?php else: ?>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>Código</th><th>Cliente</th><th>Producto</th><th>Fecha</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody>
              <?php foreach ($recientes as $o): ?>
              <tr>
                <td><strong><?= htmlspecialchars($o['codigo']) ?></strong></td>
                <td><?= htmlspecialchars($o['nombre']) ?><br><span style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($o['telefono']) ?></span></td>
                <td><?= htmlspecialchars($o['producto_nombre'] ?? '—') ?></td>
                <td style="font-size:12px;color:var(--muted)"><?= $o['fecha'] ?? '' ?></td>
                <td><span class="badge badge-<?= $estadoBadge[$o['estado']] ?? 'nuevo' ?>"><?= $estadoLabel[$o['estado']] ?? $o['estado'] ?></span></td>
                <td><a href="pedidos.php" class="btn btn-outline btn-sm">Ver</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
