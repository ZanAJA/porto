<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$email = filter_var(trim($input['email'] ?? ''), FILTER_VALIDATE_EMAIL);

if (!$email) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid email required']);
    exit;
}

require_once __DIR__ . '/db.php';
$db = getDB();
try {
    $stmt = $db->prepare('INSERT INTO subscribers (email) VALUES (?)');
    $stmt->execute([$email]);
    echo json_encode(['success' => true, 'message' => 'Subscribed!']);
} catch (PDOException $e) {
    if (str_contains($e->getMessage(), 'UNIQUE')) {
        echo json_encode(['success' => true, 'message' => 'Already subscribed']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Database error']);
    }
}
