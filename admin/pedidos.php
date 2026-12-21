<?php
require_once '../config/pg.php';
require_once '../config/supabase.php';
requireAdmin();
require_once '_layout.php';

renderAdminStart('Pedidos', 'pedidos');
?>
<div class="page-header" style="margin-bottom:1.25rem">
  <h1 style="font-size:1.4rem;font-weight:700;margin:0">Pedidos</h1>
</div>
<div class="card" style="padding:2rem;text-align:center;color:#475569">
  <i class="bi bi-whatsapp" style="font-size:2rem;color:#16a34a"></i>
  <p style="margin-top:.75rem">Los pedidos del catálogo se envían directamente por <strong>WhatsApp</strong> para registrarlos en <strong>Nueva Venta</strong> de Envayair.</p>
</div>
<?php renderAdminEnd(); ?>
