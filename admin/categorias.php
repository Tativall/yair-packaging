<?php
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

$pdo = getPgConnection();
$msg = '';
$err = '';

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if (!$nombre) {
        $err = 'El nombre de la categoría es obligatorio.';
    } else {
        try {
            if ($act === 'create') {
                $stmt = $pdo->prepare("INSERT INTO categorias (nombre) VALUES (?)");
                $stmt->execute([$nombre]);
                $msg = 'Categoría creada correctamente.';
            } elseif ($act === 'update' && $id > 0) {
                $stmt = $pdo->prepare("UPDATE categorias SET nombre = ? WHERE id = ?");
                $stmt->execute([$nombre, $id]);
                $msg = 'Categoría actualizada correctamente.';
            }
        } catch (Throwable $e) {
            $err = 'Error al guardar la categoría: ' . $e->getMessage();
        }
    }
}

$cats = [];
if ($pdo) {
    try {
        $cats = $pdo->query("SELECT c.id, c.nombre, COUNT(p.id) AS total FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id AND p.eliminado_en IS NULL GROUP BY c.id, c.nombre ORDER BY c.nombre ASC")->fetchAll();
    } catch (Throwable $e) {}
}

renderAdminStart('Categorías', 'categorias');
?>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:1.25rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Categorías (<?= count($cats) ?>)</h1>
  <button class="btn btn-accent" style="background:#0876A8;color:#fff;padding:8px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer" onclick="openCatModal(0,'')"><i class="bi bi-plus-lg"></i> Nueva categoría</button>
</div>
<?php if ($msg): ?><div style="background:#dcfce7;color:#166534;padding:10px 14px;border-radius:10px;margin-bottom:1rem;font-weight:600"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div style="background:#fee2e2;color:#991b1b;padding:10px 14px;border-radius:10px;margin-bottom:1rem;font-weight:600"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Categoría</th>
        <th>Productos activos</th>
        <th style="text-align:right">Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($cats)): ?>
        <tr><td colspan="3" style="text-align:center;color:#64748b">No se encontraron categorías.</td></tr>
      <?php else: foreach ($cats as $c): ?>
        <tr>
          <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
          <td><?= (int)$c['total'] ?> productos</td>
          <td style="text-align:right">
            <button class="btn btn-outline btn-sm" onclick="openCatModal(<?= (int)$c['id'] ?>, '<?= htmlspecialchars(addslashes($c['nombre'])) ?>')"><i class="bi bi-pencil"></i> Editar</button>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="overlay" id="overlay-cat" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:100;align-items:center;justify-content:center;padding:1rem">
  <form method="POST" class="modal" style="width:100%;max-width:400px;padding:1.5rem">
    <h3 id="cat-modal-title" style="margin:0 0 1rem">Nueva categoría</h3>
    <input type="hidden" name="act" id="cat-act" value="create">
    <input type="hidden" name="id" id="cat-id" value="0">
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Nombre</label>
      <input type="text" name="nombre" id="cat-nombre" style="width:100%" required>
    </div>
    <div style="display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-outline" onclick="document.getElementById('overlay-cat').style.display='none'">Cancelar</button>
      <button type="submit" class="btn btn-accent" style="background:#0876A8;color:#fff;border:none;padding:8px 16px;border-radius:8px;font-weight:600;cursor:pointer">Guardar</button>
    </div>
  </form>
</div>
<script>
function openCatModal(id, nombre) {
  document.getElementById('cat-modal-title').textContent = id ? 'Editar categoría' : 'Nueva categoría';
  document.getElementById('cat-act').value = id ? 'update' : 'create';
  document.getElementById('cat-id').value = id;
  document.getElementById('cat-nombre').value = nombre;
  document.getElementById('overlay-cat').style.display = 'flex';
}
</script>
<?php renderAdminEnd(); ?>
