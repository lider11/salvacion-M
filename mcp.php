<?php
declare(strict_types=1);
// Public, stateless Streamable HTTP MCP (2025-11-25). No database, session, writes or PII.
ini_set('display_errors', '0');
const MCP_PROTOCOL = '2025-11-25';
const MCP_SERVER = ['name' => 'site.salvacionm/public-info', 'version' => '1.0.0', 'title' => 'Salvación M'];
const MCP_MAX_BYTES = 16384;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function httpError(int $status): never {
    http_response_code($status);
    exit;
}
function rpc(array $body, int $status = 200): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}
function rpcError(mixed $id, int $code, string $message, int $status = 200): never {
    rpc(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]], $status);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && $origin !== 'https://salvacionm.site') httpError(403);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    httpError(405);
}
$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') httpError(415);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > MCP_MAX_BYTES) httpError(413);
$stream = fopen('php://input', 'rb');
if ($stream === false) httpError(400);
$raw = stream_get_contents($stream, MCP_MAX_BYTES + 1);
fclose($stream);
if ($raw === false) httpError(400);
if (strlen($raw) > MCP_MAX_BYTES) httpError(413);
try {
    $msg = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    rpcError(null, -32700, 'Parse error', 400);
}
$id = is_object($msg) && property_exists($msg, 'id') ? $msg->id : null;
$hasId = is_object($msg) && property_exists($msg, 'id');
if (!is_object($msg) || ($msg->jsonrpc ?? '') !== '2.0' || !is_string($msg->method ?? null)
    || ($hasId && !(is_string($id) || is_int($id)))) {
    rpcError(null, -32600, 'Invalid Request', 400);
}
$method = $msg->method;
$params = $msg->params ?? (object)[];
if (!is_object($params)) rpcError($id, -32602, 'Invalid params', 400);
$versionHeader = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? '';
if ($versionHeader !== '' && $versionHeader !== MCP_PROTOCOL) {
    rpcError($id, -32600, 'Unsupported MCP protocol version', 400);
}
if (!$hasId) {
    // Notifications do not return JSON-RPC results or execute operations.
    http_response_code(202);
    exit;
}

$specs = [
    'get_organization' => ['Consulta qué es Salvación M, su cobertura y sus límites de orientación.', ['organization', 'limitations']],
    'list_services' => ['Consulta las áreas de orientación jurídica inicial en salud que ofrece Salvación M.', ['services', 'limitations']],
    'get_contact_and_process' => ['Consulta canales públicos de contacto, pasos de orientación y páginas de privacidad. No registra solicitudes.', ['contact', 'process', 'pages', 'limitations']],
];
switch ($method) {
    case 'initialize':
        if (!is_string($params->protocolVersion ?? null) || !is_object($params->capabilities ?? null)
            || !is_object($params->clientInfo ?? null)) {
            rpcError($id, -32602, 'Invalid initialize params');
        }
        $result = [
            'protocolVersion' => MCP_PROTOCOL,
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => MCP_SERVER,
            'instructions' => 'Solo información pública. No enviar datos personales ni clínicos; no registra solicitudes ni accede al CRM.',
        ];
        break;
    case 'ping':
        $result = (object)[];
        break;
    case 'tools/list':
        $definitions = [];
        foreach ($specs as $name => [$description, $keys]) {
            $definitions[] = [
                'name' => $name,
                'description' => $description,
                'inputSchema' => ['type' => 'object', 'properties' => (object)[], 'additionalProperties' => false],
                'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false],
            ];
        }
        $result = ['tools' => $definitions];
        break;
    case 'tools/call':
        $name = $params->name ?? null;
        $arguments = $params->arguments ?? (object)[];
        if (!is_string($name) || !isset($specs[$name])) rpcError($id, -32602, 'Unknown tool');
        if (!is_object($arguments) || count(get_object_vars($arguments)) !== 0) {
            rpcError($id, -32602, 'This tool accepts no arguments or personal information');
        }
        try {
            $data = json_decode((string)@file_get_contents(__DIR__ . '/agent-info.json'), true, 32, JSON_THROW_ON_ERROR);
            $output = [];
            foreach ($specs[$name][1] as $key) {
                if (!is_array($data) || !array_key_exists($key, $data)) throw new RuntimeException('Public information unavailable');
                $output[$key] = $data[$key];
            }
            $result = [
                'content' => [['type' => 'text', 'text' => json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]],
                'structuredContent' => $output,
                'isError' => false,
            ];
        } catch (Throwable) {
            $result = ['content' => [['type' => 'text', 'text' => 'Información pública no disponible. Visita https://salvacionm.site/']], 'isError' => true];
        }
        break;
    default:
        rpcError($id, -32601, 'Method not found');
}
rpc(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
