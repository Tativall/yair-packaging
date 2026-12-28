<?php
require_once __DIR__ . '/config/pg.php';
require_once __DIR__ . '/config/r2.php';
$pdo = getPgConnection();
$ofertas = [];
if ($pdo) {
    try {
        $ofertas = $pdo->query("SELECT o.*, p.nombre AS producto_nombre, p.precio_venta, p.unidad, COALESCE(NULLIF(o.imagen_url,''), p.foto, '') AS foto_final, COALESCE(s.stock, 0) AS stock FROM ofertas o JOIN productos p ON p.id = o.producto_id LEFT JOIN stock_actual s ON p.id = s.producto_id WHERE o.activo = true AND o.eliminado_en IS NULL AND p.activo = true AND p.eliminado_en IS NULL ORDER BY o.id DESC")->fetchAll();
    } catch (Throwable $e) {}
}
?><!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ofertas — Envayair</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=10">
</head>
<body style="background:#EAF5FC;color:#0f172a;font-family:'Inter',sans-serif;margin:0;padding:1.5rem">
<div style="max-width:1100px;margin:0 auto">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:1.5rem">
    <h1 style="margin:0;font-size:1.5rem;color:#101C32">🔥 Todas las ofertas vigentes (<?= count($ofertas) ?>)</h1>
    <a href="index.php" class="btn btn-accent" style="background:#0876A8;color:#fff;text-decoration:none;padding:8px 16px;border-radius:10px;font-weight:600">← Volver al catálogo</a>
  </div>
  <?php if (empty($ofertas)): ?>
    <div style="background:#fff;padding:3rem;border-radius:14px;text-align:center;color:#475569">No hay ofertas activas en este momento.</div>
  <?php else: ?>
    <div class="product-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px">
      <?php foreach ($ofertas as $of):
        $img = !empty($of['foto_final']) ? r2Url($of['foto_final']) : '';
        $base = (float)$of['precio_venta'];
        $final = $base;
        $badge = 'OFERTA';
        if ($of['tipo'] === 'porcentaje' && $of['porcentaje_descuento'] !== null) {
            $final = round($base * (1 - ((float)$of['porcentaje_descuento'] / 100)));
            $badge = (float)$of['porcentaje_descuento'] . '% OFF';
        } elseif ($of['tipo'] === 'precio_fijo' && $of['precio_oferta'] !== null) {
            $final = (float)$of['precio_oferta'];
        } elseif ($of['tipo'] === '2x1') {
            $badge = '2x1';
        }
        $min = max(1, (int)($of['cantidad_minima'] ?? 1));
      ?>
      <div class="product-card" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden">
        <div class="product-img" style="height:180px;background:#f8fafc;position:relative">
          <?php if ($img): ?><img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($of['producto_nombre']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover"><?php endif; ?>
          <span class="prod-badge" style="background:#16a34a;color:#fff"><?= htmlspecialchars($badge) ?></span>
        </div>
        <div class="product-body" style="padding:1rem">
          <div class="product-name" style="font-weight:700;color:#0f172a;margin-bottom:4px"><?= htmlspecialchars($of['producto_nombre']) ?></div>
          <div style="font-size:.78rem;color:#0876A8;font-weight:600;margin-bottom:6px"><?= $min > 1 ? "Desde {$min} " . htmlspecialchars($of['unidad'] ?: 'un.') : 'Desde la 1ra unidad' ?></div>
          <?php if ($final < $base): ?>
            <div style="font-size:.75rem;text-decoration:line-through;color:#64748b">₲ <?= number_format($base,0,',','.') ?></div>
          <?php endif; ?>
          <div class="price" style="font-size:1.1rem;font-weight:700;color:#0876A8">₲ <?= number_format($final,0,',','.') ?> <small style="color:#475569;font-size:.82rem">/<?= htmlspecialchars($of['unidad'] ?: 'unidad') ?></small></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
