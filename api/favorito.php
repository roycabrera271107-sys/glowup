<?php
// api/favorito.php — Marca o desmarca un favorito. Responde JSON (HU6).
// Petición: POST JSON {"id_producto": 3}  con encabezado X-CSRF-Token
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST')       responder(405, ['error' => 'Método no permitido']);
if (!es_rol(ROL_CLIENTE))                         responder(401, ['error' => 'Inicia sesión como clienta']);
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) responder(400, ['error' => 'Token inválido']);

$entrada     = json_decode(file_get_contents('php://input'), true) ?? [];
$id_producto = (int) ($entrada['id_producto'] ?? 0);
$id_usuario  = usuario_actual()['id_usuario'];

$stmt = $pdo->prepare('SELECT 1 FROM producto WHERE id_producto = ?');
$stmt->execute([$id_producto]);
if (!$stmt->fetch()) responder(404, ['error' => 'Producto no encontrado']);

// Si ya es favorito lo quitamos; si no, lo agregamos
$del = $pdo->prepare('DELETE FROM favorito WHERE id_usuario = ? AND id_producto = ?');
$del->execute([$id_usuario, $id_producto]);

if ($del->rowCount() > 0) {
    responder(200, ['favorito' => false]);
}
$pdo->prepare('INSERT INTO favorito (id_usuario, id_producto) VALUES (?, ?)')->execute([$id_usuario, $id_producto]);
responder(200, ['favorito' => true]);
