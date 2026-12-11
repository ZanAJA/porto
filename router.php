<?php
declare(strict_types=1);

$root = __DIR__;
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = '/' . ltrim(rawurldecode(str_replace('\\', '/', $uri)), '/');

$routes = [
    '/' => '/index.html',
    '/home' => '/index.html',
    '/work' => '/pages/work-archive.html',
    '/projects' => '/pages/work-archive.html',
    '/about' => '/pages/about.html',
    '/now' => '/pages/now.html',
];

if ($uri === '/api/projects') {
    require $root . '/api/projects.php';
    return true;
}

if ($uri === '/api/certificates') {
    require $root . '/api/certificates.php';
    return true;
}

if (isset($routes[$uri])) {
    serve_file($root . $routes[$uri], false);
    return true;
}

$path = realpath($root . $uri);
$rootReal = realpath($root);

if ($path === false || $rootReal === false || !str_starts_with(strtolower($path), strtolower($rootReal))) {
    serve_404($root);
    return true;
}

if (is_dir($path)) {
    $index = $path . DIRECTORY_SEPARATOR . 'index.php';
    if (is_file($index)) {
        require $index;
        return true;
    }
    serve_404($root);
    return true;
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

if ($ext === 'php') {
    require $path;
    return true;
}

if (str_contains(strtolower($path), strtolower($rootReal . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR))) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

serve_file($path, true);
return true;

function serve_404(string $root): void
{
    $file = $root . '/pages/404.html';
    http_response_code(404);
    if (is_file($file)) {
        serve_file($file, false, 404);
        return;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
}

function serve_file(string $path, bool $cache, int $defaultStatus = 200): void
{
    if (!is_file($path) || !is_readable($path)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not found';
        return;
    }

    $size = filesize($path);
    if ($size === false) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Could not read file';
        return;
    }

    $mtime = filemtime($path) ?: time();
    $etag = '"' . dechex($mtime) . '-' . dechex($size) . '"';
    $mime = mime_type($path);
    $isMedia = preg_match('/\.(mp4|webm|mov)$/i', $path) === 1;

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('ETag: ' . $etag);
    $cacheHeader = 'no-cache';
    if ($cache) {
        $cacheHeader = $isMedia ? 'public, max-age=604800, immutable' : 'public, max-age=300, must-revalidate';
    }
    header('Cache-Control: ' . $cacheHeader);

    $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
    $ifModifiedSince = strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '') ?: 0;
    if (!$isMedia && ($ifNoneMatch === $etag || $ifModifiedSince >= $mtime)) {
        http_response_code(304);
        return;
    }

    $start = 0;
    $end = $size - 1;
    $status = $defaultStatus;

    if ($isMedia) {
        header('Accept-Ranges: bytes');
        $range = $_SERVER['HTTP_RANGE'] ?? '';
        if (preg_match('/bytes=(\d*)-(\d*)/', $range, $match)) {
            $status = 206;
            if ($match[1] === '' && $match[2] !== '') {
                $suffix = min((int) $match[2], $size);
                $start = $size - $suffix;
            } else {
                $start = (int) $match[1];
                if ($match[2] !== '') {
                    $end = min((int) $match[2], $end);
                }
            }

            if ($start < 0 || $start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                return;
            }
        }
    }

    $length = $end - $start + 1;
    http_response_code($status);
    if ($status === 206) {
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . $length);

    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
        return;
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        http_response_code(500);
        return;
    }

    fseek($handle, $start);
    $remaining = $length;
    while ($remaining > 0 && !feof($handle)) {
        $chunk = fread($handle, min(1024 * 256, $remaining));
        if ($chunk === false) {
            break;
        }
        echo $chunk;
        $remaining -= strlen($chunk);
        flush();
    }
    fclose($handle);
}

function mime_type(string $path): string
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'html' => 'text/html; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'js', 'jsx' => 'text/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'pdf' => 'application/pdf',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        default => 'application/octet-stream',
    };
}
