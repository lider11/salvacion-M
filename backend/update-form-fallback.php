<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = realpath(dirname(__DIR__, 3));
$private = $root ? realpath($root . '/private') : false;
$public = $root ? realpath($root . '/public_html') : false;
if (!$private || !$public || !str_starts_with(__DIR__, $private . DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "STOP: checkout privado requerido\n"); exit(1);
}
$path = $public . '/index.html';
$old = <<<'HTML'
<p class="contacto-bloqueo" id="contacto-disponibilidad">Versión ampliada en revisión. La recepción sigue deshabilitada hasta aprobar esta política.</p>
HTML;
$new = <<<'HTML'
<p class="contacto-bloqueo" id="contacto-disponibilidad">Estamos preparando el formulario de atención. Si tienes dificultades para enviar tu solicitud, puedes comunicarte directamente con nuestro equipo por WhatsApp.<br><a class="btn-primary" href="https://wa.me/573012370047">Solicitar orientación por WhatsApp</a></p>
HTML;
$tmp = null;
try {
    if (is_link($path) || !is_file($path)) throw new RuntimeException('portada no disponible');
    $current = file_get_contents($path);
    if ($current === false || !str_contains($current, 'data-intake-enabled="true"') ||
        !str_contains($current, '<link rel="canonical" href="https://salvacionm.site/">') ||
        !str_contains($current, 'formulario-v3.js')) throw new RuntimeException('portada V3 activa no identificada');
    if (substr_count($current, $new) === 1 && substr_count($current, $old) === 0) {
        echo "FORM34_YA_ACTUALIZADO\n"; exit;
    }
    if (substr_count($current, $old) !== 1 ||
        substr_count($current, $new) !== 0) throw new RuntimeException('aviso distinto del esperado');
    $next = str_replace($old, $new, $current);
    $backup = $private . '/respaldo-form34-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($backup, 0700)) throw new RuntimeException('respaldo');
    $saved = $backup . '/index.html';
    if (file_put_contents($saved, $current) !== strlen($current) || !chmod($saved, 0600)) throw new RuntimeException('respaldo');
    $tmp = tempnam($public, '.form34-');
    if (!$tmp || !chmod($tmp, 0600) || file_put_contents($tmp, $next) !== strlen($next) ||
        file_get_contents($tmp) !== $next || file_get_contents($path) !== $current ||
        !chmod($tmp, fileperms($path) & 0777) || !rename($tmp, $path)) throw new RuntimeException('escritura');
    $tmp = null;
    echo "FORM34_ACTUALIZADO\nRESPALDO=" . $backup . PHP_EOL;
} catch (Throwable $e) {
    if (is_string($tmp) && is_file($tmp)) @unlink($tmp);
    fwrite(STDERR, 'STOP: ' . ($e instanceof RuntimeException ? $e->getMessage() : 'error de actualizacion') . PHP_EOL);
    exit(1);
}
