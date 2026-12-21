<?php
require_once '../config/pg.php';
require_once '../config/r2.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

$pdo = getPgConnection();
$msg = '';
$err = '';

if ($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS ofertas (
            id SERIAL PRIMARY KEY,
            producto_id INTEGER NOT NULL REFERENCES productos(id),
            tipo VARCHAR(30) NOT NULL DEFAULT 'precio_rebajado',
            precio_oferta NUMERIC(12,2),
            texto_badge VARCHAR(100),
            imagen_url TEXT,
            fecha_inicio TIMESTAMP,
            fecha_fin TIMESTAMP,
            activo BOOLEAN NOT NULL DEFAULT true,
            creado_en TIMESTAMP NOT NULL DEFAULT NOW(),
            eliminado_en TIMESTAMP
        )");
    } catch (Throwable $e) {}
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $id  = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'save') {
            $prodId = (int)($_POST['producto_id'] ?? 0);
            $tipo   = $_POST['tipo'] ?? 'precio_rebajado';
            $precio = $_POST['precio_oferta'] !== '' ? (float)$_POST['precio_oferta'] : null;
            $badge  = trim($_POST['texto_badge'] ?? '');
            $inicio = $_POST['fecha_inicio'] !== '' ? $_POST['fecha_inicio'] : null;
            $fin    = $_POST['fecha_fin'] !== '' ? $_POST['fecha_fin'] : null;
            $activo = isset($_POST['activo']);
            $imgUrl = trim($_POST['imagen_actual'] ?? '');

            if (!empty($_FILES['imagen']['tmp_name']) && $_FILES['imagen']['error'] === 0) {
                $uploaded = uploadToR2($_FILES['imagen']['tmp_name'], $_FILES['imagen']['type'] ?: 'image/jpeg', 'ofertas');
                if ($uploaded) $imgUrl = $uploaded;
                else $err = 'No se pudo subir la imagen a R2 (verificá las variables R2_* en Render).';
            }

            if (!$prodId) {
                $err = 'Seleccioná un producto.';
            } elseif ($id > 0) {
                $stmt = $pdo->prepare("UPDATE ofertas SET producto_id=?, tipo=?, precio_oferta=?, texto_badge=?, imagen_url=?, fecha_inicio=?, fecha_fin=?, activo=? WHERE id=? AND eliminado_en IS NULL");
                $stmt->execute([$prodId, $tipo, $precio, $badge, $imgUrl ?: null, $inicio, $fin, $activo, $id]);
                $msg = 'Oferta actualizada.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO ofertas (producto_id, tipo, precio_oferta, texto_badge, imagen_url, fecha_inicio, fecha_fin, activo) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$prodId, $tipo, $precio, $badge, $imgUrl ?: null, $inicio, $fin, $activo]);
                $msg = 'Oferta creada.';
            }
        } elseif ($act === 'toggle' && $id > 0) {
            $pdo->prepare("UPDATE ofertas SET activo = NOT activo WHERE id = ?")->execute([$id]);
            $msg = 'Estado actualizado.';
        } elseif ($act === 'delete' && $id > 0) {
            $pdo->prepare("UPDATE ofertas SET eliminado_en = NOW() WHERE id = ?")->execute([$id]);
            $msg = 'Oferta eliminada.';
        }
    } catch (Throwable $e) {
        $err = 'Error: ' . $e->getMessage();
    }
}

$prods = $pdo ? $pdo->query("SELECT id, nombre, precio_venta FROM productos WHERE activo = true AND eliminado_en IS NULL ORDER BY nombre ASC")->fetchAll() : [];
$ofertas = $pdo ? $pdo->query("SELECT o.*, p.nombre AS producto_nombre, p.precio_venta FROM ofertas o JOIN productos p ON p.id = o.producto_id WHERE o.eliminado_en IS NULL ORDER BY o.id DESC")->fetchAll() : [];

renderAdminStart('Ofertas', 'ofertas');
?>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:1.25rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Ofertas (<?= count($ofertas) ?>)</h1>
  <button class="btn btn-accent" style="background:#0876A8;color:#fff;padding:8px 16px;border:none;border-radius:8px;font-weight:600;cursor:pointer" onclick="openOfferModal()"><i class="bi bi-plus-lg"></i> Nueva oferta</button>
</div>
<?php if ($msg): ?><div style="background:#dcfce7;color:#166534;padding:10px 14px;border-radius:10px;margin-bottom:1rem;font-weight:600"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div style="background:#fee2e2;color:#991b1b;padding:10px 14px;border-radius:10px;margin-bottom:1rem;font-weight:600"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Producto</th>
        <th>Tipo</th>
        <th>Detalle</th>
        <th>Vigencia</th>
        <th>Estado</th>
        <th style="text-align:right">Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($ofertas)): ?>
        <tr><td colspan="6" style="text-align:center;color:#64748b">No hay ofertas cargadas.</td></tr>
      <?php else: foreach ($ofertas as $o): ?>
        <tr>
          <td><strong><?= htmlspecialchars($o['producto_nombre']) ?></strong></td>
          <td><?= htmlspecialchars($o['tipo']) ?></td>
          <td>
            <?php if ($o['tipo'] === 'precio_rebajado'): ?>
              ₲ <?= number_format((float)$o['precio_oferta'], 0, ',', '.') ?>
            <?php elseif ($o['tipo'] === '2x1'): ?>
              2x1
            <?php else: ?>
              <?= htmlspecialchars($o['texto_badge'] ?? '') ?>
            <?php endif; ?>
          </td>
          <td style="font-size:.82rem;color:#475569">
            <?= $o['fecha_inicio'] ? date('d/m H:i', strtotime($o['fecha_inicio'])) : 'Siempre' ?> → <?= $o['fecha_fin'] ? date('d/m H:i', strtotime($o['fecha_fin'])) : 'Sin fin' ?>
          </td>
          <td>
            <form method="POST" style="display:inline">
              <input type="hidden" name="act" value="toggle">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <button type="submit" style="border:none;border-radius:20px;padding:4px 10px;font-size:.78rem;font-weight:600;cursor:pointer;background:<?= $o['activo']?'#dcfce7':'#f1f5f9' ?>;color:<?= $o['activo']?'#166534':'#64748b' ?>">
                <?= $o['activo'] ? 'Activa' : 'Pausada' ?>
              </button>
            </form>
          </td>
          <td style="text-align:right;white-space:nowrap">
            <button class="btn btn-outline btn-sm" onclick='openOfferModal(<?= json_encode($o) ?>)'><i class="bi bi-pencil"></i></button>
            <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar esta oferta?')">
              <input type="hidden" name="act" value="delete">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <button type="submit" class="btn btn-outline btn-sm" style="color:#dc2626"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="overlay" id="overlay-offer" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:100;align-items:center;justify-content:center;padding:1rem">
  <form method="POST" enctype="multipart/form-data" class="modal" style="width:100%;max-width:480px;padding:1.5rem;max-height:90dvh;overflow-y:auto">
    <h3 id="offer-title" style="margin:0 0 1rem">Nueva oferta</h3>
    <input type="hidden" name="act" value="save">
    <input type="hidden" name="id" id="of-id" value="0">
    <input type="hidden" name="imagen_actual" id="of-img-actual" value="">
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Producto *</label>
      <select name="producto_id" id="of-prod" style="width:100%" required>
        <option value="">Seleccionar...</option>
        <?php foreach ($prods as $p): ?>
          <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?> (₲ <?= number_format((float)$p['precio_venta'],0,',','.') ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Tipo</label>
      <select name="tipo" id="of-tipo" style="width:100%">
        <option value="precio_rebajado">Precio rebajado</option>
        <option value="2x1">2x1</option>
        <option value="texto_libre">Texto libre</option>
      </select>
    </div>
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Precio oferta (si aplica)</label>
      <input type="number" name="precio_oferta" id="of-precio" style="width:100%">
    </div>
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Texto / Etiqueta (ej: 20% OFF)</label>
      <input type="text" name="texto_badge" id="of-badge" style="width:100%">
    </div>
    <div style="display:flex;gap:8px;margin-bottom:1rem">
      <div style="flex:1">
        <label style="display:block;font-weight:600;margin-bottom:4px">Inicio</label>
        <input type="datetime-local" name="fecha_inicio" id="of-inicio" style="width:100%">
      </div>
      <div style="flex:1">
        <label style="display:block;font-weight:600;margin-bottom:4px">Fin</label>
        <input type="datetime-local" name="fecha_fin" id="of-fin" style="width:100%">
      </div>
    </div>
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Imagen opcional (Cloudflare R2)</label>
      <input type="file" name="imagen" accept="image/*" style="width:100%">
    </div>
    <div style="margin-bottom:1.25rem">
      <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer">
        <input type="checkbox" name="activo" id="of-activo" checked style="width:auto"> Activa
      </label>
    </div>
    <div style="display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn btn-outline" onclick="document.getElementById('overlay-offer').style.display='none'">Cancelar</button>
      <button type="submit" class="btn btn-accent" style="background:#0876A8;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-weight:600;cursor:pointer">Guardar</button>
    </div>
  </form>
</div>
<script>
function openOfferModal(o) {
  o = o || {};
  document.getElementById('offer-title').textContent = o.id ? 'Editar oferta' : 'Nueva oferta';
  document.getElementById('of-id').value = o.id || 0;
  document.getElementById('of-prod').value = o.producto_id || '';
  document.getElementById('of-tipo').value = o.tipo || 'precio_rebajado';
  document.getElementById('of-precio').value = o.precio_oferta || '';
  document.getElementById('of-badge').value = o.texto_badge || '';
  document.getElementById('of-img-actual').value = o.imagen_url || '';
  document.getElementById('of-inicio').value = o.fecha_inicio ? o.fecha_inicio.slice(0,16) : '';
  document.getElementById('of-fin').value = o.fecha_fin ? o.fecha_fin.slice(0,16) : '';
  document.getElementById('of-activo').checked = o.activo !== false && o.activo !== 'f';
  document.getElementById('overlay-offer').style.display = 'flex';
}
</script>
<?php renderAdminEnd(); ?>
