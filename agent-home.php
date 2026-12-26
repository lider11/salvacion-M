<?php
declare(strict_types=1);
// Only the public landing has a Markdown alternate. Do not read any user-selected file.
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD'); http_response_code(405); exit;
}
// Match explicit text/markdown only. Honor q=0, compare against explicitly requested text/html.
// A wildcard alone always preserves the normal HTML experience.
function quality(string $accept, string $type): ?float {
    $best = null;
    foreach (explode(',', $accept) as $range) {
        $parts = array_map('trim', explode(';', $range));
        if (strcasecmp(array_shift($parts), $type) !== 0) continue;
        $q = 1.0;
        foreach ($parts as $parameter) {
            if (preg_match('/^q\s*=\s*(.*)$/i', $parameter, $match)) {
                $q = preg_match('/^(?:0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/D', $match[1]) ? (float)$match[1] : 0.0;
                break;
            }
        }
        $best = max($best ?? 0.0, $q);
    }
    return $best;
}
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
$markdown = quality($accept, 'text/markdown') ?? 0.0;
$html = quality($accept, 'text/html') ?? 0.0;
$useMarkdown = $markdown > 0.0 && $markdown >= $html;
$file = __DIR__ . ($useMarkdown ? '/index.md' : '/index.html');
if (!is_readable($file)) { http_response_code(503); exit; }
header('Vary: Accept', false);
header('Content-Type: ' . ($useMarkdown ? 'text/markdown' : 'text/html') . '; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
if ($method === 'GET') readfile($file);
