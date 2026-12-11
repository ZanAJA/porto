<?php
declare(strict_types=1);

$file = __DIR__ . '/../data/certificates.json';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Method not allowed']);
    return;
}

if (!is_file($file)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Certificate data missing']);
    return;
}

$lastModified = filemtime($file) ?: time();
$etag = '"' . sha1_file($file) . '"';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');

$ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
$ifModifiedSince = strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '') ?: 0;
if ($ifNoneMatch === $etag || $ifModifiedSince >= $lastModified) {
    http_response_code(304);
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    return;
}

readfile($file);
