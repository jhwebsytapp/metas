<?php
// api.php — backend mínimo para Bitácora de Metas.
// Guarda pares clave/valor (texto) en una base SQLite local: storage.db
// Uso desde el frontend:
//   GET  api.php?key=NOMBRE        -> {"key":"NOMBRE","value":"..."}  o 404 si no existe
//   POST api.php  { "key":"NOMBRE", "value":"..." } -> {"ok":true}

header('Content-Type: application/json; charset=utf-8');

$dbFile = __DIR__ . '/storage.db';

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS kv (
        k TEXT PRIMARY KEY,
        v TEXT
    )");
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'db_init_failed', 'detail' => $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $key = isset($_GET['key']) ? $_GET['key'] : '';
    if ($key === '') {
        http_response_code(400);
        echo json_encode(['error' => 'missing_key']);
        exit;
    }
    $stmt = $pdo->prepare('SELECT v FROM kv WHERE k = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        http_response_code(404);
        echo json_encode(['error' => 'not_found']);
    } else {
        echo json_encode(['key' => $key, 'value' => $row['v']]);
    }
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    $key = isset($body['key']) ? $body['key'] : '';
    $value = isset($body['value']) ? $body['value'] : '';
    if ($key === '') {
        http_response_code(400);
        echo json_encode(['error' => 'missing_key']);
        exit;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO kv (k, v) VALUES (:k, :v)
         ON CONFLICT(k) DO UPDATE SET v = excluded.v'
    );
    $stmt->execute([':k' => $key, ':v' => $value]);
    echo json_encode(['ok' => true]);
    exit;
}

if ($method === 'DELETE') {
    $key = isset($_GET['key']) ? $_GET['key'] : '';
    if ($key === '') {
        http_response_code(400);
        echo json_encode(['error' => 'missing_key']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM kv WHERE k = ?');
    $stmt->execute([$key]);
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method_not_allowed']);
