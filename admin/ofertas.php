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
            tipo VARCHAR(30) NOT NULL DEFAULT 'precio_fijo',
            precio_oferta NUMERIC(12,2),
            porcentaje_descuento NUMERIC(5,2),
            cantidad_minima INTEGER NOT NULL DEFAULT 1,
            texto_badge VARCHAR(100),
            imagen_url TEXT,
            fecha_inicio TIMESTAMP,
            fecha_fin TIMESTAMP,
            activo BOOLEAN NOT NULL DEFAULT true,
            creado_en TIMESTAMP NOT NULL DEFAULT NOW(),
            eliminado_en TIMESTAMP
        )");
        $pdo->exec("ALTER TABLE ofertas ADD COLUMN IF NOT EXISTS porcentaje_descuento NUMERIC(5,2)");
        $pdo->exec("ALTER TABLE ofertas ADD COLUMN IF NOT EXISTS cantidad_minima INTEGER NOT NULL DEFAULT 1");
    } catch (Throwable $e) {}
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $id  = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'save') {
            $prodId = (int)($_POST['producto_id'] ?? 0);
            $tipo   = $_POST['tipo'] ?? 'precio_fijo';
            $valor  = $_POST['valor'] !== '' ? (float)$_POST['valor'] : null;
            $minQty = max(1, (int)($_POST['cantidad_minima'] ?? 1));
            $activo = isset($_POST['activo']);
            $imgUrl = trim($_POST['imagen_actual'] ?? '');

            $precioOferta = ($tipo === 'precio_fijo') ? $valor : null;
            $porcentaje   = ($tipo === 'porcentaje')  ? $valor : null;

            if (!empty($_FILES['imagen']['tmp_name']) && $_FILES['imagen']['error'] === 0) {
                $up = uploadToR2($_FILES['imagen']['tmp_name'], $_FILES['imagen']['type'] ?: 'image/jpeg', 'ofertas');
                if (!empty($up['ok'])) $imgUrl = $up['key'];
                else $err = $up['error'] ?? 'No se pudo subir la imagen a R2.';
            }

            if (!$prodId) {
                $err = 'Seleccioná un producto.';
            } elseif ($id > 0) {
                $stmt = $pdo->prepare("UPDATE ofertas SET producto_id=?, tipo=?, precio_oferta=?, porcentaje_descuento=?, cantidad_minima=?, imagen_url=?, activo=? WHERE id=? AND eliminado_en IS NULL");
                $stmt->execute([$prodId, $tipo, $precioOferta, $porcentaje, $minQty, $imgUrl ?: null, $activo, $id]);
                $msg = 'Oferta actualizada.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO ofertas (producto_id, tipo, precio_oferta, porcentaje_descuento, cantidad_minima, imagen_url, activo) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$prodId, $tipo, $precioOferta, $porcentaje, $minQty, $imgUrl ?: null, $activo]);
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
        <th>Valor</th>
        <th>Mínimo</th>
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
            <?php if ($o['tipo'] === 'porcentaje'): ?>
              <?= (float)$o['porcentaje_descuento'] ?>% OFF
            <?php elseif ($o['tipo'] === '2x1'): ?>
              2x1
            <?php else: ?>
              ₲ <?= number_format((float)$o['precio_oferta'], 0, ',', '.') ?>
            <?php endif; ?>
          </td>
          <td><?= (int)($o['cantidad_minima'] ?? 1) ?> un.</td>
          <td>
            <form method="POST" style="display:inline">
              <input type="hidden" name="act" value="toggle">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <button type="submit" style="border:none;border-radius:20px;padding:4px 10px;font-size:.78rem;font-weight:600;cursor:pointer;background:<?= $o['activo']?'#dcfce7':'#f1f5f9' ?>;color:<?= $o['activo']?'#166534':'#64748b' ?>">
                <?= $o['activo'] ? 'Activa' : 'Inactiva' ?>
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
  <form method="POST" enctype="multipart/form-data" class="modal" style="width:100%;max-width:460px;padding:1.5rem;max-height:90dvh;overflow-y:auto">
    <h3 id="offer-title" style="margin:0 0 1rem">Nueva oferta</h3>
    <input type="hidden" name="act" value="save">
    <input type="hidden" name="id" id="of-id" value="0">
    <input type="hidden" name="imagen_actual" id="of-img-actual" value="">
    <div style="margin-bottom:1rem">
      <label style="display:block;font-weight:600;margin-bottom:4px">Producto *</label>
      <input type="text" id="of-prod-search" placeholder="Escribí para buscar producto..." oninput="filterOfferProds()" style="width:100%;margin-bottom:6px">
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
        <option value="porcentaje">Porcentaje (%)</option>
        <option value="precio_fijo">Precio fijo (₲)</option>
        <option value="2x1">Promoción 2x1</option>
      </select>
    </div>
    <div style="display:flex;gap:8px;margin-bottom:1rem">
      <div style="flex:1">
        <label style="display:block;font-weight:600;margin-bottom:4px">Valor (% o ₲)</label>
        <input type="number" step="0.01" name="valor" id="of-valor" style="width:100%">
      </div>
      <div style="flex:1">
        <label style="display:block;font-weight:600;margin-bottom:4px">Cantidad mínima</label>
        <input type="number" min="1" name="cantidad_minima" id="of-min" value="1" style="width:100%" required>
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
function filterOfferProds() {
  const q = (document.getElementById('of-prod-search').value || '').toLowerCase();
  const sel = document.getElementById('of-prod');
  Array.from(sel.options).forEach((opt, idx) => {
    if (idx === 0) return;
    opt.style.display = opt.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
function openOfferModal(o) {
  o = o || {};
  document.getElementById('offer-title').textContent = o.id ? 'Editar oferta' : 'Nueva oferta';
  document.getElementById('of-id').value = o.id || 0;
  const s = document.getElementById('of-prod-search');
  if (s) { s.value = ''; filterOfferProds(); }
  document.getElementById('of-prod').value = o.producto_id || '';
  document.getElementById('of-tipo').value = o.tipo || 'porcentaje';
  document.getElementById('of-valor').value = o.tipo === 'porcentaje' ? (o.porcentaje_descuento || '') : (o.precio_oferta || '');
  document.getElementById('of-min').value = o.cantidad_minima || 1;
  document.getElementById('of-img-actual').value = o.imagen_url || '';
  document.getElementById('of-activo').checked = o.activo !== false && o.activo !== 'f';
  document.getElementById('overlay-offer').style.display = 'flex';
}
<?php if (!empty($_GET['producto_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
document.addEventListener('DOMContentLoaded', () => openOfferModal({ producto_id: <?= (int)$_GET['producto_id'] ?> }));
<?php endif; ?>
</script>
<?php renderAdminEnd(); ?>
