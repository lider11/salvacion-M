<?php
declare(strict_types=1);
// Public HTML renderer: only canonical public routes, no CRM/API/private files.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$page = match ($path) {
    '/', '/index.html' => 'index.html',
    '/about.html' => 'about.html',
    '/contact.html' => 'contact.html',
    '/privacidad.html' => 'privacidad.html',
    default => null,
};
if ($page === null) { http_response_code(404); exit; }
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD'); http_response_code(405); exit;
}
try {
    $html = file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . $page);
    if ($html === false || stripos($html, 'data-hjs="ignore"') !== false ||
        stripos($html, 'hostinger-consents/consent-banner.js') !== false) {
        throw new RuntimeException('Untrusted HTML source');
    }
    $nonce = base64_encode(random_bytes(24));
    // Only our static source is transformed, before Hostinger can inject anything.
    $count = 0;
    $rendered = preg_replace('/<script(?=[\s>])/i', '<script nonce="' . $nonce . '"', $html, -1, $count);
    if ($rendered === null || $count < 1) throw new RuntimeException('Invalid HTML');
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: script-src 'nonce-$nonce' 'strict-dynamic'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; upgrade-insecure-requests");
    header('Cache-Control: no-store, max-age=0');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') echo $rendered;
} catch (Throwable) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Servicio temporalmente no disponible.\n";
}
