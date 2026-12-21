<?php
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

$settings = [
    'nombre_negocio' => 'Envayair',
    'slogan'         => 'Embalajes profesionales para tu negocio',
    'whatsapp'       => '595986537162',
    'direccion'      => 'Asunción, Paraguay',
    'horario'        => 'Lun-Vie 8:00-18:00 // Sab 08:00-13:00',
];

renderAdminStart('Datos del catálogo', 'ajustes');
?>
<div class="page-header" style="margin-bottom:1.25rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Datos del catálogo</h1>
</div>
<div class="card" style="padding:1.5rem;max-width:560px">
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Nombre del negocio</label>
    <input type="text" value="<?= htmlspecialchars($settings['nombre_negocio']) ?>" style="width:100%" readonly>
  </div>
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Eslogan</label>
    <input type="text" value="<?= htmlspecialchars($settings['slogan']) ?>" style="width:100%" readonly>
  </div>
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">WhatsApp</label>
    <input type="text" value="<?= htmlspecialchars($settings['whatsapp']) ?>" style="width:100%" readonly>
  </div>
  <div style="margin-bottom:1rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Dirección</label>
    <input type="text" value="<?= htmlspecialchars($settings['direccion']) ?>" style="width:100%" readonly>
  </div>
  <div style="margin-bottom:.5rem">
    <label style="display:block;font-weight:600;margin-bottom:4px">Horario</label>
    <input type="text" value="<?= htmlspecialchars($settings['horario']) ?>" style="width:100%" readonly>
  </div>
</div>
<?php renderAdminEnd(); ?>
