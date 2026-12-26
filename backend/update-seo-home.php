<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = realpath(dirname(__DIR__, 3));
$private = $root ? realpath($root . '/private') : false;
$pub = $root ? realpath($root . '/public_html') : false;
if (!$private || !$pub || !str_starts_with(__DIR__, $private . DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "STOP: checkout privado requerido\n"); exit(1);
}
$path = $pub . '/index.html';
$old = '<meta name="robots" content="noindex, nofollow">';
$new = '<meta name="robots" content="index, follow, max-image-preview:large">' . "\n" .
    '    <link rel="canonical" href="https://salvacionm.site/">';
$tmp = null;
try {
    if (is_link($path) || !is_file($path)) throw new RuntimeException('portada no disponible');
    $current = file_get_contents($path);
    if ($current === false || !str_contains($current, 'data-intake-enabled="true"') ||
        !str_contains($current, 'formulario-v3.js')) throw new RuntimeException('formulario V3 activo no identificado');
    $headEnd = stripos($current, '</head>');
    if ($headEnd === false) throw new RuntimeException('head no identificado');
    $head = substr($current, 0, $headEnd);
    if (substr_count($head, $new) === 1 && substr_count($head, $old) === 0) {
        echo "SEO_SM001_YA_ACTUALIZADO\n"; exit;
    }
    if (substr_count($current, $old) !== 1 || substr_count($head, $old) !== 1 ||
        preg_match("~rel\\s*=\\s*[\"']canonical[\"']~i", $head)) {
        throw new RuntimeException('metadatos distintos de lo esperado');
    }
    $next = str_replace($old, $new, $current);
    $backupDir = $private . '/respaldo-seo-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($backupDir, 0700)) throw new RuntimeException('respaldo');
    $backup = $backupDir . '/index.html';
    if (file_put_contents($backup, $current) !== strlen($current) || !chmod($backup, 0600)) throw new RuntimeException('respaldo');
    $tmp = tempnam($pub, '.seo-');
    if (!$tmp || !chmod($tmp, fileperms($path) & 0777) || file_put_contents($tmp, $next) !== strlen($next) ||
        file_get_contents($tmp) !== $next || file_get_contents($path) !== $current ||
        !rename($tmp, $path)) throw new RuntimeException('escritura');
    $tmp = null;
    echo "SEO_SM001_ACTUALIZADO\n";
} catch (Throwable $e) {
    if (is_string($tmp) && is_file($tmp)) @unlink($tmp);
    fwrite(STDERR, 'STOP: ' . ($e instanceof RuntimeException ? $e->getMessage() : 'error de actualizacion') . PHP_EOL);
    exit(1);
}
