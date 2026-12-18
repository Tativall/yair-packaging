<?php
require_once __DIR__ . '/../config/pg.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$pdo = getPgConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($pdo && $action === 'list') {
    try {
        $rows = $pdo->query("SELECT id, nombre, '📦' AS icono, '#0ea5e9' AS color, id AS orden FROM categorias ORDER BY nombre ASC")->fetchAll();
        echo json_encode(['success' => true, 'categorias' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => true, 'categorias' => []]);
