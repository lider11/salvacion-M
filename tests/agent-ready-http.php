<?php
declare(strict_types=1);
// Read-only post-deploy verification. No contact-form submissions and no personal data.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$base = rtrim($argv[1] ?? 'https://salvacionm.site', '/');
if (!function_exists('curl_init')) { fwrite(STDERR, "Se requiere PHP curl\n"); exit(2); }
function request(string $route, array $headers = [], ?string $post = null): array {
    global $base;
    $head = '';
    $ch = curl_init($base . $route);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$head) { $head .= $line; return strlen($line); }]);
    if ($post !== null) curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    if (!is_string($body)) throw new RuntimeException('HTTP request failed: ' . $route);
    return [$status, $type, $head, $body];
}
function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    echo "PASS $label\n";
}
function rpc(string $method, array $params, array $extra = [], bool $notification = false): array {
    $body = ['jsonrpc' => '2.0', 'method' => $method, 'params' => (object)$params];
    if (!$notification) $body['id'] = 1;
    return request('/mcp', array_merge(['Content-Type: application/json', 'Accept: application/json, text/event-stream'], $extra), json_encode($body, JSON_THROW_ON_ERROR));
}
try {
    [$status, $type, $head, $body] = request('/', ['Accept: text/html']);
    check($status === 200 && str_contains($type ?? '', 'text/html') && str_contains($body, 'application/ld+json'), 'HTML y JSON-LD');
    check((bool)preg_match('/^Link:.*llms\.txt/im', $head) && (bool)preg_match('/^Link:.*index\.md/im', $head) && (bool)preg_match('/^Vary:[^\r\n]*(?:^|[ ,])Accept(?:[ ,\r\n]|$)/im', $head), 'Link y Vary');
    check(str_contains($body, 'href="./about.html"') && str_contains($body, 'href="./contact.html"'), 'enlaces de portada');
    [$status, $type, $head, $body] = request('/', ['Accept: text/markdown']);
    check($status === 200 && str_contains($type ?? '', 'text/markdown') && str_starts_with($body, '# Salvación M'), 'Markdown negociado');
    [$status, $type] = request('/', ['Accept: text/html, text/markdown;q=0']);
    check($status === 200 && str_contains($type ?? '', 'text/html'), 'q=0 mantiene HTML');
    [$status, $type] = request('/', ['Accept: text/html;q=1, text/markdown;q=0.5']);
    check($status === 200 && str_contains($type ?? '', 'text/html'), 'preferencia HTML respetada');
    [$status, $type] = request('/index.md');
    check($status === 200 && str_contains($type ?? '', 'text/markdown'), 'Markdown alternativo');
    foreach (['/about.html', '/contact.html', '/privacidad.html', '/js/webmcp.js', '/llms.txt', '/robots.txt', '/sitemap.xml', '/agent-info.json'] as $route) {
        check(request($route)[0] === 200, 'HTTP 200 ' . $route);
    }
    [$status, $type, $head, $body] = request('/.well-known/mcp/server-card.json');
    $card = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    check($status === 200 && str_contains($type ?? '', 'json') && isset($card['capabilities']['tools']), 'MCP Server Card');
    [$status, $type, $head, $body] = rpc('initialize', ['protocolVersion'=>'2025-11-25','capabilities'=>(object)[],'clientInfo'=>['name'=>'sm-public-smoke','version'=>'1.0']]);
    $result = json_decode($body, true, 32, JSON_THROW_ON_ERROR)['result'] ?? [];
    check($status === 200 && ($result['serverInfo']['name'] ?? '') === $card['serverInfo']['name'] && ($result['protocolVersion'] ?? '') === '2025-11-25', 'MCP initialize');
    check(rpc('notifications/initialized', [], [], true)[0] === 202, 'MCP notificacion');
    [$status, $type, $head, $body] = rpc('tools/list', []);
    $tools = json_decode($body, true, 32, JSON_THROW_ON_ERROR)['result']['tools'] ?? [];
    check($status === 200 && count($tools) === 3, 'MCP tools/list');
    foreach ($tools as $tool) {
        [$status, $type, $head, $body] = rpc('tools/call', ['name'=>$tool['name'],'arguments'=>(object)[]]);
        $result = json_decode($body, true, 32, JSON_THROW_ON_ERROR)['result'] ?? [];
        check($status === 200 && ($result['isError'] ?? true) === false && !empty($result['structuredContent']), 'MCP ' . $tool['name']);
    }
    [$status, $type, $head, $body] = rpc('tools/call', ['name'=>'list_services','arguments'=>['unexpected'=>'ficticio']]);
    check($status === 200 && (json_decode($body, true)['error']['code'] ?? 0) === -32602, 'MCP rechaza argumentos');
    check(rpc('tools/list', [], ['Origin: https://example.invalid'])[0] === 403, 'MCP rechaza origen externo');
    check(request('/mcp')[0] === 405, 'MCP GET no ofrece stream SSE');
    echo "AGENT_READY_HTTP_PASS\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n"); exit(1);
}
