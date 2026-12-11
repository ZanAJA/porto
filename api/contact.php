<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true) ?? [];
$name    = trim($input['name'] ?? '');
$email   = filter_var(trim($input['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$message = trim($input['message'] ?? '');

if (!$name || !$email || strlen($message) < 5) {
    http_response_code(400);
    echo json_encode(['error' => 'Name, valid email, and message are required']);
    exit;
}

require_once __DIR__ . '/db.php';
$db   = getDB();
$stmt = $db->prepare('INSERT INTO contacts (name, email, message) VALUES (?, ?, ?)');
$stmt->execute([$name, $email, $message]);

echo json_encode(['success' => true]);
