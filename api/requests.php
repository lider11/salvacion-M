<?php
declare(strict_types=1);

$bootstrapPath = getenv('SALVACION_BACKEND_BOOTSTRAP');
if ($bootstrapPath === false || $bootstrapPath === '') {
    $outsideDocumentRoot = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'bootstrap.php';
    $localDevelopment = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'bootstrap.php';
    $bootstrapPath = is_file($outsideDocumentRoot) ? $outsideDocumentRoot : $localDevelopment;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

try {
    if (!is_file($bootstrapPath)) { throw new RuntimeException('Bootstrap unavailable'); }
    require_once $bootstrapPath;
} catch (Throwable) {
    error_log('api_requests bootstrap unavailable');
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'service_unavailable']);
    exit;
}

$availability = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['availability'] ?? '') === '1';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' && !$availability) {
    header('Allow: POST');
    api_respond(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

try {
    $config = api_config();
} catch (Throwable) {
    error_log('api_requests configuration unavailable');
    api_respond(503, ['ok' => false, 'error' => 'service_unavailable']);
}
// Public contact-only mode: explicit private opt-in, exact approved version and HTTPS.
$public = ($config['public_intake_enabled'] ?? false) === true
    && $config['privacy_notice_version'] === 'salvacion-contacto-v1'
    && ($config['public_privacy_approved'] ?? false) === true;
// A draft policy must never be advertised as an approved public notice.
$policyPath = dirname(__DIR__) . '/privacidad.html';
$policy = $public && is_readable($policyPath) ? file_get_contents($policyPath) : false;
$public = $public && is_string($policy)
    && str_contains($policy, '<meta name="salvacion-approved-privacy" content="salvacion-contacto-v1">');
if ($availability) {
    api_respond(200, ['enabled' => $public, 'privacy_version' => $public ? 'salvacion-contacto-v1' : null]);
}
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$local = PHP_SAPI === 'cli-server'
    && in_array(parse_url($origin, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && in_array(parse_url($origin, PHP_URL_SCHEME), ['http', 'https'], true);
if ($origin === '' || !in_array($origin, $config['allowed_origins'], true)) {
    api_respond(403, ['ok' => false, 'error' => 'origin_not_allowed']);
}
if (!$local && (!$public || parse_url($origin, PHP_URL_SCHEME) !== 'https')) {
    api_respond(503, ['ok' => false, 'error' => 'intake_disabled']);
}

$fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'same-site'], true)) {
    api_respond(403, ['ok' => false, 'error' => 'origin_not_allowed']);
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    api_respond(415, ['ok' => false, 'error' => 'content_type_not_supported']);
}

$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 16_384) {
    api_respond(413, ['ok' => false, 'error' => 'request_too_large']);
}

$rawBody = file_get_contents('php://input', false, null, 0, 16_385);
if ($rawBody === false || strlen($rawBody) > 16_384) {
    api_respond(413, ['ok' => false, 'error' => 'request_too_large']);
}

try {
    $decoded = json_decode($rawBody, false, 32, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    api_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}

if (!$decoded instanceof stdClass) {
    api_respond(400, ['ok' => false, 'error' => 'invalid_payload']);
}

$data = get_object_vars($decoded);
// No convertir objetos/arrays a string ni descartar silenciosamente opcionales.
foreach (['nombre', 'email', 'telefono', 'ciudad', 'servicio', 'descripcion', 'privacy_version', 'website'] as $field) {
    if (array_key_exists($field, $data) && !is_string($data[$field])) {
        api_respond(422, ['ok' => false, 'error' => 'validation_failed', 'fields' => [$field => 'Se requiere texto.']]);
    }
}
if (trim($data['website'] ?? '') !== '') {
    api_respond(400, ['ok' => false, 'error' => 'invalid_payload']);
}

$errors = [];
$name = is_string($data['nombre'] ?? null) ? trim($data['nombre']) : '';
$email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
$phone = is_string($data['telefono'] ?? null) ? trim($data['telefono']) : '';
$city = is_string($data['ciudad'] ?? null) ? trim($data['ciudad']) : '';
$service = is_string($data['servicio'] ?? null) ? $data['servicio'] : '';
$description = is_string($data['descripcion'] ?? null) ? trim($data['descripcion']) : '';
$consent = ($data['consentimiento'] ?? null) === true;
$privacyVersion = is_string($data['privacy_version'] ?? null) ? trim($data['privacy_version']) : '';
$services = ['negacion', 'medicamentos', 'citas', 'incapacidades', 'eps-ips', 'reclamacion'];
$nameLength = mb_strlen($name, 'UTF-8');
$emailLength = strlen($email);
$descriptionLength = mb_strlen($description, 'UTF-8');

// Public collection excludes health categories and free-text descriptions.
if (!$local && ($service !== 'contacto-general' || $description !== '')) {
    api_respond(422, ['ok' => false, 'error' => 'contact_only']);
}

if ($nameLength < 3 || $nameLength > 100 || !preg_match('/[\p{L}]/u', $name) || !preg_match('/^[\p{L}\p{M} .’\'\-]+$/u', $name)) {
    $errors['nombre'] = 'Escribe un nombre válido de 3 a 100 caracteres.';
}
if ($emailLength > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors['email'] = 'Escribe un correo electrónico válido.';
}
if ($phone !== '') {
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    if (strlen($phone) > 25 || !preg_match('/^\+?[\d ()\-]+$/D', $phone) || strlen($digits) < 7 || strlen($digits) > 15) {
        $errors['telefono'] = 'El teléfono debe tener entre 7 y 15 dígitos.';
    }
}
if ($city !== '' && (mb_strlen($city, 'UTF-8') > 100 || mb_strlen($city, 'UTF-8') < 2 || !preg_match('/[\p{L}]/u', $city) || !preg_match('/^[\p{L}\p{M} .’\'\-]+$/u', $city))) {
    $errors['ciudad'] = 'Escribe una ciudad válida de hasta 100 caracteres.';
}
if ($local && !in_array($service, $services, true)) {
    $errors['servicio'] = 'Selecciona una categoría de orientación válida.';
}
if ($local && ($descriptionLength < 20 || $descriptionLength > 1000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $description))) {
    $errors['descripcion'] = 'La descripción debe tener entre 20 y 1000 caracteres.';
}
if (!$consent || $privacyVersion === '' || !hash_equals($config['privacy_notice_version'], $privacyVersion)) {
    $errors['consentimiento'] = 'Se requiere autorización bajo la versión vigente del aviso de privacidad.';
}

if ($errors !== []) {
    api_respond(422, ['ok' => false, 'error' => 'validation_failed', 'fields' => $errors]);
}

$requestId = api_uuid();
$idempotencyKey = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
if (!$local && $idempotencyKey === '') {
    api_respond(400, ['ok' => false, 'error' => 'idempotency_key_required']);
}
if ($idempotencyKey !== '' && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', $idempotencyKey)) {
    api_respond(400, ['ok' => false, 'error' => 'invalid_idempotency_key']);
}
try {
    $pdo = api_database($config);
    $pdo->beginTransaction();

    // La reserva y el registro se confirman juntos. Un reintento concurrente
    // espera el bloqueo único y obtiene el mismo ID sin consumir otra cuota.
    if ($idempotencyKey !== '') {
        $keyHash = hash_hmac('sha256', 'idempotency:' . strtolower($idempotencyKey), $config['email_hash_key']);
        $payloadHash = hash_hmac('sha256', json_encode([$name, $email, $phone, $city, $service, $description, $privacyVersion], JSON_THROW_ON_ERROR), $config['email_hash_key']);
        $reserveSql = 'INSERT INTO request_idempotency (key_hash, payload_hash) VALUES (:key_hash, :payload_hash) ';
        $reserveSql .= $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'ON CONFLICT(key_hash) DO UPDATE SET key_hash = excluded.key_hash'
            : 'ON DUPLICATE KEY UPDATE key_hash = key_hash';
        $reserve = $pdo->prepare($reserveSql);
        $reserve->execute(['key_hash' => $keyHash, 'payload_hash' => $payloadHash]);
        $lookup = $pdo->prepare('SELECT payload_hash, request_id FROM request_idempotency WHERE key_hash = ?');
        $lookup->execute([$keyHash]);
        $previous = $lookup->fetch();
        if (!hash_equals($previous['payload_hash'], $payloadHash)) {
            $pdo->rollBack();
            api_respond(409, ['ok' => false, 'error' => 'idempotency_conflict']);
        }
        if ($previous['request_id'] !== null) {
            $pdo->commit();
            api_respond(201, ['ok' => true, 'id' => $previous['request_id'], 'message' => 'La solicitud ya se había guardado.']);
        }
    }

    $windowStart = gmdate('Y-m-d H:00:00');
    $emailHash = hash_hmac('sha256', $email, $config['email_hash_key']);
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $rateStatement = $pdo->prepare(
            'INSERT INTO request_rate_limits (email_hash, window_start, request_count) VALUES (:email_hash, :window_start, 1) '
            . 'ON CONFLICT(email_hash, window_start) DO UPDATE SET request_count = MIN(request_count + 1, 32767)'
        );
    } else {
        $rateStatement = $pdo->prepare(
            'INSERT INTO request_rate_limits (email_hash, window_start, request_count) VALUES (:email_hash, :window_start, 1) '
            . 'ON DUPLICATE KEY UPDATE request_count = LEAST(request_count + 1, 32767)'
        );
    }
    $rateStatement->execute(['email_hash' => $emailHash, 'window_start' => $windowStart]);

    $limitStatement = $pdo->prepare(
        'SELECT request_count FROM request_rate_limits WHERE email_hash = :email_hash AND window_start = :window_start'
    );
    $limitStatement->execute(['email_hash' => $emailHash, 'window_start' => $windowStart]);
    $requestCount = (int) $limitStatement->fetchColumn();
    if ($requestCount > $config['rate_limit_per_hour']) {
        if ($idempotencyKey !== '') {
            $release = $pdo->prepare('DELETE FROM request_idempotency WHERE key_hash = ? AND request_id IS NULL');
            $release->execute([$keyHash]);
        }
        $pdo->commit();
        header('Retry-After: 3600');
        api_respond(429, ['ok' => false, 'error' => 'rate_limit_exceeded']);
    }

    $cleanup = $pdo->prepare('DELETE FROM request_rate_limits WHERE window_start < :cutoff');
    $cleanup->execute(['cutoff' => gmdate('Y-m-d H:i:s', time() - 86_400)]);

    $insert = $pdo->prepare(
        'INSERT INTO requests '
        . '(id, created_at, nombre, email, telefono, ciudad, servicio, descripcion, privacy_version, consented_at, status) '
        . 'VALUES (:id, :created_at, :nombre, :email, :telefono, :ciudad, :servicio, :descripcion, :privacy_version, :consented_at, :status)'
    );
    $insert->execute([
        'id' => $requestId,
        'created_at' => gmdate('Y-m-d H:i:s'),
        'nombre' => $name,
        'email' => $email,
        'telefono' => $phone !== '' ? $phone : null,
        'ciudad' => $city !== '' ? $city : null,
        'servicio' => $service,
        'descripcion' => $description,
        'privacy_version' => $privacyVersion,
        'consented_at' => gmdate('Y-m-d H:i:s'),
        'status' => 'nueva',
    ]);
    if ($idempotencyKey !== '') {
        $complete = $pdo->prepare('UPDATE request_idempotency SET request_id = ? WHERE key_hash = ?');
        $complete->execute([$requestId, $keyHash]);
    }
    $pdo->commit();
} catch (Throwable) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('api_requests persistence failure; request_id=' . $requestId);
    api_respond(500, ['ok' => false, 'error' => 'persistence_unavailable']);
}

api_respond(201, [
    'ok' => true,
    'id' => $requestId,
    'message' => 'La solicitud se guardó. Esto no implica aceptación del caso ni garantiza un resultado.',
]);
