<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = realpath(dirname(__DIR__, 3));
$private = $root ? realpath($root . '/private') : false;
$public = $root ? realpath($root . '/public_html') : false;
if (!$private || !$public || !str_starts_with(__DIR__, $private . DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "STOP: checkout privado requerido\n"); exit(1);
}
function blob_id(string $s): string { return sha1('blob ' . strlen($s) . "\0" . $s); }
function atomic_write(string $p, string $s, int $mode): void {
    $tmp = tempnam(dirname($p), '.sm002-');
    if ($tmp === false) throw new RuntimeException('temporal no disponible');
    try {
        if (!chmod($tmp, 0600) || file_put_contents($tmp, $s) !== strlen($s) ||
            file_get_contents($tmp) !== $s || !chmod($tmp, $mode) || !rename($tmp, $p)) {
            throw new RuntimeException('escritura atomica fallida');
        }
    } finally { if (is_file($tmp)) @unlink($tmp); }
}
$ht = $public . '/.htaccess';
$js = $public . '/js/formulario-v3.js';
$block = <<<'APACHE'
# BEGIN SALVACION M SM-002
RewriteEngine On
RewriteCond %{HTTP_HOST} ^www\.salvacionm\.site(?::[0-9]+)?$ [NC]
RewriteRule ^ https://salvacionm.site%{REQUEST_URI} [R=301,L,NE]
# END SALVACION M SM-002
APACHE;
$block .= "\n";
$changedHt = false; $changedJs = false;
try {
    if (is_link($ht) || is_link($js) || !is_file($js) ||
        realpath(dirname($js)) !== $public . '/js') throw new RuntimeException('rutas no esperadas');
    $home = file_get_contents($public . '/index.html');
    if ($home === false || !str_contains($home, 'data-intake-enabled="true"') ||
        !str_contains($home, '<link rel="canonical" href="https://salvacionm.site/">')) {
        throw new RuntimeException('portada activa SM-001 no identificada');
    }
    $hasHt = is_file($ht);
    if (file_exists($ht) && !$hasHt) throw new RuntimeException('htaccess no es archivo');
    $oldHt = $hasHt ? file_get_contents($ht) : '';
    $oldJs = file_get_contents($js);
    $newJs = file_get_contents(dirname(__DIR__) . '/js/formulario-v3.js');
    if ($oldHt === false || $oldJs === false || $newJs === false ||
        blob_id($newJs) !== 'f699730b7a08144dae114558811f04eb8ce5f5e2' ||
        !in_array(blob_id($oldJs), ['7ca4d47c0b48612d859738862b33b044aa80db04',
            'f699730b7a08144dae114558811f04eb8ce5f5e2'], true)) {
        throw new RuntimeException('version JS distinta de la validada');
    }
    if (str_starts_with($oldHt, $block)) $newHt = $oldHt;
    elseif (str_contains($oldHt, 'SALVACION M SM-002')) throw new RuntimeException('regla SM-002 distinta');
    else $newHt = $block . "\n" . $oldHt;
    if ($newHt === $oldHt && $newJs === $oldJs) { echo "SM002_YA_ACTUALIZADO\n"; exit; }
    $htMode = $hasHt ? fileperms($ht) & 0777 : 0644;
    $jsMode = fileperms($js) & 0777;
    $backup = $private . '/respaldo-sm002-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($backup, 0700)) throw new RuntimeException('respaldo no disponible');
    atomic_write($backup . '/formulario-v3.js', $oldJs, 0600);
    if ($hasHt) atomic_write($backup . '/.htaccess', $oldHt, 0600);
    else atomic_write($backup . '/htaccess-ausente', '', 0600);
    if (file_get_contents($js) !== $oldJs || ($hasHt ? file_get_contents($ht) !== $oldHt : file_exists($ht))) {
        throw new RuntimeException('archivos modificados durante la preparacion');
    }
    // Redirigir primero: la API conserva sus controles de origen.
    if ($oldHt !== $newHt) { atomic_write($ht, $newHt, $htMode); $changedHt = true; }
    if ($oldJs !== $newJs) { atomic_write($js, $newJs, $jsMode); $changedJs = true; }
    echo "SM002_ACTUALIZADO\nRESPALDO=" . $backup . PHP_EOL;
} catch (Throwable $e) {
    try {
        if ($changedJs) atomic_write($js, $oldJs, $jsMode);
        if ($changedHt) {
            if ($hasHt) atomic_write($ht, $oldHt, $htMode);
            elseif (!unlink($ht)) throw new RuntimeException('no se pudo restaurar htaccess ausente');
        }
    } catch (Throwable $rollback) {
        fwrite(STDERR, "STOP: restauracion manual requerida\n"); exit(2);
    }
    fwrite(STDERR, 'STOP: ' . ($e instanceof RuntimeException ? $e->getMessage() : 'error de actualizacion') . PHP_EOL);
    exit(1);
}
