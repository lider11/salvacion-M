<?php
declare(strict_types=1);
// CLI-only selective deploy. Run from a checkout under the domain's private directory.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$action = $argv[1] ?? '--check';
$domain = realpath($argv[2] ?? dirname(__DIR__, 3));
$repo = realpath(dirname(__DIR__));
$private = $domain ? realpath($domain . '/private') : false;
$public = $domain ? realpath($domain . '/public_html') : false;
if (!in_array($action, ['--check', '--apply'], true) || !$private || !$public || !$repo
    || !str_starts_with($repo, $private . DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "USO: php backend/deploy-agent-ready.php --check|--apply /ruta/dominio (checkout privado)\n");
    exit(1);
}
function readText(string $path): string {
    if (!is_file($path) || is_link($path) || ($s = file_get_contents($path)) === false) {
        throw new RuntimeException('Archivo no disponible: ' . basename($path));
    }
    return $s;
}
function ensurePath(string $root, string $relative): string {
    $cursor = $root;
    foreach (explode('/', $relative) as $part) {
        if ($part === '' || $part === '.' || $part === '..') throw new RuntimeException('Ruta invalida');
        $cursor .= '/' . $part;
        if (is_link($cursor)) throw new RuntimeException('Enlace simbolico no permitido: ' . $relative);
    }
    return $cursor;
}
function mkdirSafe(string $path): void {
    if (is_dir($path)) return;
    if (!mkdir($path, 0755, true) && !is_dir($path)) throw new RuntimeException('No se pudo crear directorio');
}
function atomicWrite(string $path, string $data, int $mode): void {
    $temporary = tempnam(dirname($path), '.sm-agent-');
    if ($temporary === false) throw new RuntimeException('Temporal no disponible');
    try {
        if (!chmod($temporary, 0600) || file_put_contents($temporary, $data) !== strlen($data)
            || !chmod($temporary, $mode) || !rename($temporary, $path)) throw new RuntimeException('Escritura fallida');
    } finally { if (is_file($temporary)) @unlink($temporary); }
}
function exactReplace(string $source, string $from, string $to): string {
    if (substr_count($source, $from) === 1 && !str_contains($source, $to)) return str_replace($from, $to, $source);
    if (!str_contains($source, $from) && substr_count($source, $to) === 1) return $source;
    throw new RuntimeException('Enlace de pie distinto del esperado');
}
$changes = [];
$written = [];
try {
    // Preserve exact live activation flags and all unrelated markup.
    $index = ensurePath($public, 'index.html');
    $home = readText($index);
    if (!str_contains($home, 'data-intake-version="v3"') || !str_contains($home, 'formulario-v3.js')
        || !str_contains($home, '<link rel="canonical" href="https://salvacionm.site/">')) {
        throw new RuntimeException('La portada V3 canonica no coincide');
    }
    $managedSource = readText($repo . '/index.html');
    $start = '    <!-- BEGIN SALVACION M AGENT READY HEAD -->';
    $end = "    <!-- END SALVACION M AGENT READY HEAD -->\n";
    $begin = strpos($managedSource, $start);
    $finish = strpos($managedSource, $end);
    if ($begin === false || $finish === false || $finish <= $begin) throw new RuntimeException('Bloque fuente invalido');
    $head = substr($managedSource, $begin, $finish + strlen($end) - $begin);
    $next = $home;
    if (str_contains($home, $start) || str_contains($home, trim($end))) {
        if (substr_count($home, $head) !== 1) throw new RuntimeException('Bloque de portada previo distinto');
    } else {
        if (substr_count($home, '</head>') !== 1 || preg_match('/application\/ld\+json/i', $home)) {
            throw new RuntimeException('Portada ya contiene schema o head no coincide; conciliacion manual necesaria');
        }
        $next = str_replace('</head>', $head . '</head>', $home);
    }
    $next = exactReplace($next, '                        <li><a href="#nosotros">Nosotros</a></li>', '                        <li><a href="./about.html">Nosotros</a></li>');
    $next = exactReplace($next, '                        <li><a href="#contacto">Contacto</a></li>', '                        <li><a href="./contact.html">Contacto</a></li>');

    $add = function (string $relative, string $content, ?string $expected = null, bool $newOnly = false) use ($public, &$changes): void {
        $path = ensurePath($public, $relative);
        $old = file_exists($path) ? readText($path) : null;
        if ($old === $content) return;
        if (($newOnly && $old !== null) || ($expected !== null && $old !== $expected)) {
            throw new RuntimeException('Contenido previo distinto; revisar: ' . $relative);
        }
        $changes[$relative] = ['path' => $path, 'old' => $old, 'new' => $content,
            'mode' => $old === null ? 0644 : fileperms($path) & 0777];
    };

    // New public files first. Do not overwrite other content encountered at their paths.
    foreach (['about.html', 'contact.html', 'agent-info.json', 'index.md', 'llms.txt', 'js/webmcp.js',
        '.well-known/mcp/server-card.json', 'agent-home.php', 'mcp.php'] as $file) {
        $add($file, readText($repo . '/' . $file), null, true);
    }
    $oldRobots = "User-agent: *\nAllow: /\n\nSitemap: https://salvacionm.site/sitemap.xml\n";
    $oldSitemap = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n  <url>\n    <loc>https://salvacionm.site/</loc>\n  </url>\n  <url>\n    <loc>https://salvacionm.site/privacidad.html</loc>\n  </url>\n</urlset>\n";
    $add('robots.txt', readText($repo . '/robots.txt'), $oldRobots);
    $add('sitemap.xml', readText($repo . '/sitemap.xml'), $oldSitemap);
    $add('index.html', $next, $home);

    $htPath = ensurePath($public, '.htaccess');
    $oldHt = file_exists($htPath) ? readText($htPath) : null;
    $ht = $oldHt ?? '';
    $fragment = readText($repo . '/backend/agent-ready.htaccess');
    if (str_contains($ht, 'SALVACION M AGENT READY')) {
        if (substr_count($ht, $fragment) !== 1) throw new RuntimeException('Bloque .htaccess previo distinto');
    } else {
        // Keep existing security rules and canonical redirect; append a scoped managed block.
        $add('.htaccess', ($ht === '' ? '' : rtrim($ht, "\r\n") . "\n\n") . $fragment, $oldHt);
    }
    if (!$changes) { echo "AGENT_READY_YA_ACTUALIZADO\n"; exit; }
    echo "Archivos a actualizar:\n" . implode("\n", array_keys($changes)) . "\n";
    if ($action === '--check') { echo "PLAN_VALIDADO_SIN_CAMBIOS\n"; exit; }

    $backup = $private . '/respaldo-agent-ready-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
    if (!mkdir($backup, 0700)) throw new RuntimeException('No se pudo crear respaldo');
    $manifest = [];
    foreach ($changes as $relative => $entry) {
        $manifest[$relative] = ['existed' => $entry['old'] !== null, 'mode' => $entry['mode']];
        if ($entry['old'] !== null) {
            $saved = $backup . '/' . $relative;
            mkdirSafe(dirname($saved));
            atomicWrite($saved, $entry['old'], 0600);
        }
    }
    atomicWrite($backup . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), 0600);
    foreach ($changes as $relative => $entry) {
        $path = ensurePath($public, $relative);
        $current = file_exists($path) ? readText($path) : null;
        if ($current !== $entry['old']) throw new RuntimeException('Cambio concurrente: ' . $relative);
        mkdirSafe(dirname($path));
        atomicWrite($path, $entry['new'], $entry['mode']);
        $written[] = $relative;
        if (readText($path) !== $entry['new']) throw new RuntimeException('Verificacion de escritura fallida');
    }
    echo "AGENT_READY_ARCHIVOS_ACTUALIZADOS\nRESPALDO=$backup\nVerifica HTTP y MCP antes de dar por cerrado.\n";
} catch (Throwable $e) {
    try {
        foreach (array_reverse($written) as $relative) {
            $entry = $changes[$relative];
            if (readText($entry['path']) !== $entry['new']) throw new RuntimeException('Cambio concurrente en rollback');
            if ($entry['old'] !== null) atomicWrite($entry['path'], $entry['old'], $entry['mode']);
            elseif (!unlink($entry['path'])) throw new RuntimeException('Rollback fallido');
        }
    } catch (Throwable) {
        fwrite(STDERR, "STOP: rollback manual requerido; consulta respaldo.\n"); exit(2);
    }
    fwrite(STDERR, 'STOP: ' . ($e instanceof RuntimeException ? $e->getMessage() : 'error de despliegue') . "\n"); exit(1);
}
