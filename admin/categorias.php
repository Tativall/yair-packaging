<?php
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

$pdo = getPgConnection();
$cats = [];
if ($pdo) {
    try {
        $cats = $pdo->query("SELECT c.id, c.nombre, COUNT(p.id) AS total FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id AND p.eliminado_en IS NULL GROUP BY c.id, c.nombre ORDER BY c.nombre ASC")->fetchAll();
    } catch (Throwable $e) {}
}

renderAdminStart('Categorías', 'categorias');
?>
<div class="page-header" style="margin-bottom:1.25rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Categorías (<?= count($cats) ?>)</h1>
</div>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Categoría</th>
        <th>Productos activos</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($cats)): ?>
        <tr><td colspan="2" style="text-align:center;color:#64748b">No se encontraron categorías.</td></tr>
      <?php else: foreach ($cats as $c): ?>
        <tr>
          <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
          <td><?= (int)$c['total'] ?> productos</td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php renderAdminEnd(); ?>
