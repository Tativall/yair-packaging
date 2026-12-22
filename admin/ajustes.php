<?php
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

$pdo = getPgConnection();
$settings = [
    'nombre_negocio' => 'Envayair',
    'slogan'         => 'Embalajes profesionales para tu negocio',
    'whatsapp'       => '595986537162',
    'direccion'      => 'Asunción, Paraguay',
    'horario'        => 'Lun-Vie 8:00-18:00 // Sab 08:00-13:00',
];
if ($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS catalog_settings (clave VARCHAR(64) PRIMARY KEY, valor TEXT)");
        $rows = $pdo->query("SELECT clave, valor FROM catalog_settings")->fetchAll();
        foreach ($rows as $r) $settings[$r['clave']] = $r['valor'];
    } catch (Throwable $e) {}
}

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'nombre_negocio' => trim($_POST['nombre_negocio'] ?? 'Envayair'),
        'slogan'         => trim($_POST['slogan'] ?? ''),
        'whatsapp'       => trim($_POST['whatsapp'] ?? ''),
        'direccion'      => trim($_POST['direccion'] ?? ''),
        'horario'        => trim($_POST['horario'] ?? ''),
    ];
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("INSERT INTO catalog_settings (clave, valor) VALUES (?, ?) ON CONFLICT (clave) DO UPDATE SET valor = EXCLUDED.valor");
            foreach ($settings as $k => $v) $stmt->execute([$k, $v]);
            $msg = 'Datos del catálogo guardados correctamente en PostgreSQL.';
        } catch (Throwable $e) {
            $err = 'Error al guardar: ' . $e->getMessage();
        }
    } else {
        $err = 'No hay conexión a PostgreSQL.';
    }
}

renderAdminStart('Datos del catálogo', 'ajustes');
?>
<div class="page-header" style="margin-bottom:1.25rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Datos del catálogo</h1>
</div>
<?php if ($msg): ?><div style="background:#dcfce7;color:#166534;padding:10px 14px;border-radius:10px;margin-bottom:1rem;font-weight:600"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div style="background:#fee2e2;color:#991b1b;padding:10px 14px;border-radius:10px;margin-bottom:1rem;font-weight:600"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<form method="POST" class="card" style="padding:1.5rem;max-width:560px">
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Nombre del negocio</label>
    <input type="text" name="nombre_negocio" value="<?= htmlspecialchars($settings['nombre_negocio']) ?>" style="width:100%" required>
  </div>
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Eslogan</label>
    <input type="text" name="slogan" value="<?= htmlspecialchars($settings['slogan']) ?>" style="width:100%">
  </div>
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">WhatsApp</label>
    <input type="text" name="whatsapp" value="<?= htmlspecialchars($settings['whatsapp']) ?>" style="width:100%">
  </div>
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Dirección</label>
    <input type="text" name="direccion" value="<?= htmlspecialchars($settings['direccion']) ?>" style="width:100%">
  </div>
  <div style="margin-bottom:1.25rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Horario</label>
    <input type="text" name="horario" value="<?= htmlspecialchars($settings['horario']) ?>" style="width:100%">
  </div>
  <button type="submit" class="btn btn-accent" style="background:#0876A8;color:#fff;padding:10px 20px;border:none;border-radius:8px;font-weight:600;cursor:pointer"><i class="bi bi-check2"></i> Guardar</button>
</form>
<?php renderAdminEnd(); ?>
