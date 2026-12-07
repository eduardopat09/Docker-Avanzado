<?php
header('Content-Type: application/json; charset=utf-8');

$host = getenv('DB_HOST') ?: 'db';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('MYSQL_DATABASE') ?: 'app_db';
$user = getenv('MYSQL_USER') ?: 'app_user';
$pass = getenv('MYSQL_PASSWORD') ?: 'user_dev_123';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $autor = trim($input['autor'] ?? 'Anonimo');
        $contenido = trim($input['contenido'] ?? '');

        if ($contenido === '') {
            http_response_code(400);
            echo json_encode(['error' => 'El campo contenido es obligatorio']);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO mensajes (autor, contenido) VALUES (?, ?)');
        $stmt->execute([$autor, $contenido]);

        http_response_code(201);
        echo json_encode([
            'status' => 'created',
            'id' => $pdo->lastInsertId(),
            'autor' => $autor,
            'contenido' => $contenido,
        ]);
        exit;
    }

    $mensajes = $pdo->query('SELECT id, autor, contenido, creado_en FROM mensajes ORDER BY id DESC')->fetchAll();
    echo json_encode([
        'status' => 'ok',
        'servicio' => 'php-api',
        'db_host' => $host,
        'total' => count($mensajes),
        'mensajes' => $mensajes,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
