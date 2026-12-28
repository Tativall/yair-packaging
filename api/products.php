<?php
require_once __DIR__ . '/../config/pg.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS'){http_response_code(200);exit;}

$pdo = getPgConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($pdo) {
    try {
        if ($action === 'list') {
            require_once __DIR__ . '/../config/r2.php';
            try { $pdo->exec("ALTER TABLE productos ADD COLUMN IF NOT EXISTS medidas TEXT"); } catch (Throwable $e) {}
            $active = ($_GET['active'] ?? '') === '1';
            $sql = "SELECT p.id, p.codigo, p.nombre, p.unidad, p.precio_venta AS precio, p.precio_mayorista, COALESCE(p.cant_mayorista, 3) AS cant_mayorista, p.activo, COALESCE(p.foto, '') AS foto, COALESCE(p.medidas, '') AS medidas, COALESCE(c.nombre, 'General') AS categoria, COALESCE(s.stock, 0) AS stock FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id LEFT JOIN stock_actual s ON p.id = s.producto_id WHERE p.eliminado_en IS NULL";
            if ($active) $sql .= " AND p.activo = true";
            $sql .= " ORDER BY c.nombre ASC, p.nombre ASC";
            $rows = $pdo->query($sql)->fetchAll();
            foreach ($rows as &$r) { $r['foto'] = r2Url($r['foto']); }
            echo json_encode(['success' => true, 'products' => $rows], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($action === 'get') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT p.id, p.codigo, p.nombre, p.unidad, p.precio_venta AS precio, p.precio_mayorista, COALESCE(p.cant_mayorista, 3) AS cant_mayorista, p.activo, COALESCE(c.nombre, 'General') AS categoria, COALESCE(s.stock, 0) AS stock FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id LEFT JOIN stock_actual s ON p.id = s.producto_id WHERE p.id = ? AND p.eliminado_en IS NULL LIMIT 1");
            $stmt->execute([$id]);
            $r = $stmt->fetch();
            if (!$r) { http_response_code(404); echo json_encode(['error' => 'No encontrado']); exit; }
            echo json_encode(['success' => true, 'product' => $r], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($action === 'save_medidas') {
            $id = (int)($_POST['id'] ?? 0);
            $medidas = trim($_POST['medidas'] ?? '');
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'Falta el ID del producto']); exit; }
            $pdo->exec("ALTER TABLE productos ADD COLUMN IF NOT EXISTS medidas TEXT");
            $stmt = $pdo->prepare("UPDATE productos SET medidas = ? WHERE id = ? AND eliminado_en IS NULL");
            $stmt->execute([$medidas ?: null, $id]);
            echo json_encode(['success' => true]);
            exit;
        }
        if ($action === 'upload_photo') {
            require_once __DIR__ . '/../config/r2.php';
            $id = (int)($_POST['id'] ?? 0);
            $fErr = $_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE;
            if (!$id) {
                http_response_code(400); echo json_encode(['error' => 'Falta el ID del producto']); exit;
            }
            if ($fErr !== UPLOAD_ERR_OK || empty($_FILES['foto']['tmp_name'])) {
                $errMsg = match ($fErr) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La foto supera el tamaño máximo permitido por el servidor',
                    UPLOAD_ERR_NO_FILE => 'No se recibió ninguna foto',
                    default => 'Error al recibir la foto (código ' . $fErr . ')',
                };
                http_response_code(400); echo json_encode(['error' => $errMsg]); exit;
            }
            $stmtOld = $pdo->prepare("SELECT foto FROM productos WHERE id = ? AND eliminado_en IS NULL LIMIT 1");
            $stmtOld->execute([$id]);
            $oldFoto = $stmtOld->fetchColumn() ?: null;

            $up = uploadToR2($_FILES['foto']['tmp_name'], $_FILES['foto']['type'] ?: 'image/jpeg', 'productos');
            if (empty($up['ok'])) {
                http_response_code(500); echo json_encode(['error' => $up['error'] ?? 'Error al subir a R2']); exit;
            }
            $stmt = $pdo->prepare("UPDATE productos SET foto = ? WHERE id = ? AND eliminado_en IS NULL");
            $stmt->execute([$up['key'], $id]);
            if ($oldFoto && $oldFoto !== $up['key']) {
                deleteFromR2($oldFoto);
            }
            echo json_encode(['success' => true, 'key' => $up['key'], 'foto' => $up['url']]);
            exit;
        }
        if ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $precio = (float)($_POST['precio'] ?? 0);
            $unidad = trim($_POST['unidad'] ?? 'unidad');
            $activo = ($_POST['activo'] ?? '1') === '1';
            if (!$id || !$nombre) { http_response_code(400); echo json_encode(['error' => 'ID y nombre obligatorios']); exit; }
            $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, precio_venta = ?, unidad = ?, activo = ? WHERE id = ? AND eliminado_en IS NULL");
            $stmt->execute([$nombre, $precio, $unidad, $activo, $id]);
            echo json_encode(['success' => true]);
            exit;
        }
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'ID obligatorio']); exit; }
            $stmt = $pdo->prepare("UPDATE productos SET eliminado_en = NOW() WHERE id = ? AND eliminado_en IS NULL");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

require_once '../config/supabase.php';

$readOnly = ['list','get','settings'];
$action   = $_GET['action'] ?? $_POST['action'] ?? 'list';
if (!in_array($action,$readOnly) && !isAdminLoggedIn()) jsonResponse(['error'=>'No autorizado'],401);

switch ($action) {

    case 'list':
        $active = ($_GET['active']??'')==='1';
        $q = 'productos?select=*,categorias(nombre,icono,color,orden)&order=id.asc';
        if ($active) $q .= '&activo=eq.true';
        $rows = supabase('GET', $q);
        // Flatten categoria
        $out = array_map(function($r){
            $r['categoria']  = $r['categorias']['nombre'] ?? '';
            $r['cat_icono']  = $r['categorias']['icono']  ?? '';
            $r['cat_color']  = $r['categorias']['color']  ?? '';
            unset($r['categorias']);
            return $r;
        }, $rows);
        jsonResponse(['success'=>true,'products'=>$out]);
        break;

    case 'get':
        $id   = (int)($_GET['id']??0);
        $rows = supabase('GET', "productos?id=eq.$id&select=*,categorias(nombre)&limit=1");
        if (!$rows) jsonResponse(['error'=>'No encontrado'],404);
        $r = $rows[0]; $r['categoria']=$r['categorias']['nombre']??''; unset($r['categorias']);
        jsonResponse(['success'=>true,'product'=>$r]);
        break;

    case 'create':
        $nombre = trim($_POST['nombre']??'');
        $cat    = trim($_POST['categoria']??'');
        if (!$nombre||!$cat) jsonResponse(['error'=>'Nombre y categoría obligatorios'],400);
        $cats = supabase('GET',"categorias?nombre=eq.".urlencode($cat)."&limit=1");
        $catId = $cats[0]['id'] ?? null;
        $foto = '';
        if (!empty($_FILES['foto']['name'])&&$_FILES['foto']['error']===0) {
            try { $foto = uploadToSupabase($_FILES['foto']); }
            catch (Exception $e) { $foto = ''; } // Si falla la foto, continúa sin ella
        }
        $data = [
            'nombre'       => $nombre,
            'descripcion'  => trim($_POST['descripcion']??''),
            'categoria_id' => $catId,
            'precio'       => (float)($_POST['precio']??0),
            'unidad'       => trim($_POST['unidad']??'unid'),
            'medidas'      => trim($_POST['medidas']??''),
            'etiqueta'     => trim($_POST['etiqueta']??''),
            'emoji'        => trim($_POST['emoji']??'📦'),
            'foto'         => $foto,
            'activo'       => true,
        ];
        $res = supabase('POST','productos',$data);
        if (empty($res) || isset($res['code'])) jsonResponse(['error'=>'Error al guardar el producto en la base de datos'],500);
        jsonResponse(['success'=>true,'id'=>$res[0]['id']??0,'message'=>'Producto creado']);
        break;

    case 'update':
        $id     = (int)($_POST['id']??0);
        $nombre = trim($_POST['nombre']??'');
        if (!$id||!$nombre) jsonResponse(['error'=>'Datos inválidos'],400);
        $cats  = supabase('GET',"categorias?nombre=eq.".urlencode(trim($_POST['categoria']??''))."&limit=1");
        $catId = $cats[0]['id'] ?? null;
        $fotoActual = trim($_POST['foto_actual']??'');
        $foto = $fotoActual;
        if (!empty($_FILES['foto']['name'])&&$_FILES['foto']['error']===0){
            try {
                $foto = uploadToSupabase($_FILES['foto']);
                if ($fotoActual) deleteFromSupabase($fotoActual);
            } catch (Exception $e) { $foto = $fotoActual; } // Si falla, mantiene la foto anterior
        }
        $data = [
            'nombre'       => $nombre,
            'descripcion'  => trim($_POST['descripcion']??''),
            'categoria_id' => $catId,
            'precio'       => (float)($_POST['precio']??0),
            'unidad'       => trim($_POST['unidad']??'unid'),
            'medidas'      => trim($_POST['medidas']??''),
            'etiqueta'     => trim($_POST['etiqueta']??''),
            'emoji'        => trim($_POST['emoji']??'📦'),
            'foto'         => $foto,
        ];
        supabase('PATCH',"productos?id=eq.$id",$data);
        jsonResponse(['success'=>true,'message'=>'Producto actualizado']);
        break;

    case 'delete':
        $id = (int)($_GET['id']??0);
        $rows = supabase('GET',"productos?id=eq.$id&select=foto&limit=1");
        if (!empty($rows[0]['foto'])) deleteFromSupabase($rows[0]['foto']);
        supabase('DELETE',"productos?id=eq.$id");
        jsonResponse(['success'=>true]);
        break;

    case 'settings':
        $rows = supabase('GET','settings?select=clave,valor');
        $s=[]; foreach($rows as $r) $s[$r['clave']]=$r['valor'];
        jsonResponse(['success'=>true,'settings'=>$s]);
        break;

    case 'save_settings':
        $input   = json_decode(file_get_contents('php://input'),true)??[];
        $allowed = ['nombre_negocio','slogan','whatsapp','email_contacto','email_pedidos','direccion','horario'];
        foreach ($allowed as $k) {
            if (!isset($input[$k])) continue;
            supabase('POST','settings',['clave'=>$k,'valor'=>trim($input[$k])],['Prefer: resolution=merge-duplicates']);
        }
        jsonResponse(['success'=>true,'message'=>'Guardado']);
        break;

    case 'change_password':
        $input = json_decode(file_get_contents('php://input'),true)??[];
        $pass  = trim($input['password']??'');
        if (strlen($pass)<6) jsonResponse(['error'=>'Mínimo 6 caracteres'],400);
        supabase('POST','settings',['clave'=>'admin_password','valor'=>password_hash($pass,PASSWORD_DEFAULT)],['Prefer: resolution=merge-duplicates']);
        jsonResponse(['success'=>true]);
        break;

    default: jsonResponse(['error'=>'Acción no válida'],400);
}
