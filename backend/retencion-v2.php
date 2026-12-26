<?php
declare(strict_types=1);
// Salvación M V2 — CLI exclusivamente, fuera de public_html.
// Por defecto solo consulta conteos. No borra nada durante preparación.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$arg = $argv[1] ?? '--dry-run';
if (!in_array($arg, ['--dry-run', '--apply'], true) || count($argv) > 2) {
    fwrite(STDERR, "USO: php retencion-v2.php --dry-run\n"); exit(2);
}
$apply = $arg === '--apply';
try {
    $c = require __DIR__ . '/intake-v2-prod.php';
    if (!is_array($c) || !str_starts_with((string)($c['dsn'] ?? ''), 'mysql:') || ($c['environment'] ?? '') !== 'production') {
        throw new RuntimeException('db');
    }
    if ($apply && (($c['mode'] ?? '') !== 'production' || ($c['approved'] ?? false) !== true || ($c['retention_enabled'] ?? false) !== true || ($c['privacy_version'] ?? '') !== 'sm-intake-v2-1.0')) {
        fwrite(STDERR, "ELIMINACION_BLOQUEADA\n"); exit(3);
    }
    $pdo = new PDO($c['dsn'], $c['db_user'], $c['db_password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
    // Estados operativos: nueva, contactada, sin_contrato, contratada, preservar.
    // Si hay obligación legal o preservación requerida, marcar preservar antes de vencer el plazo.
    // Casos contratados y estados desconocidos quedan fuera del borrado.
    $age = gmdate('Y-m-d H:i:s', time() - 90*86400);
    $limitAge = gmdate('Y-m-d H:i:s', time() - 24*3600);
    $eligible = "created_at < ? AND status IN ('nueva','contactada','sin_contrato')";
    $count = function (string $sql, array $params = []) use ($pdo): int {
        $q = $pdo->prepare($sql); $q->execute($params); return (int)$q->fetchColumn();
    };
    $pdo->beginTransaction();
    $total = $count('SELECT COUNT(*) FROM requests_v2');
    $expired = $count('SELECT COUNT(*) FROM requests_v2 WHERE '.$eligible, [$age]);
    $held = $count("SELECT COUNT(*) FROM requests_v2 WHERE created_at < ? AND status NOT IN ('nueva','contactada','sin_contrato')", [$age]);
    $limits = $count('SELECT COUNT(*) FROM request_limits_v2 WHERE window_start < ?', [$limitAge]);
    $deleted = 0; $deletedLimits = 0; $deletedCrmLimits=0; $deletedAudit=0;
    $hasCrmAudit=$count("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='crm_audit_v3'")===1;
    $hasCrmLimits=$count("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='crm_login_limits_v3'")===1;
    if ($apply) {
        $q=$pdo->prepare('DELETE FROM requests_v2 WHERE '.$eligible); $q->execute([$age]); $deleted=$q->rowCount();
        $q=$pdo->prepare('DELETE FROM request_limits_v2 WHERE window_start < ?'); $q->execute([$limitAge]); $deletedLimits=$q->rowCount();
        if($hasCrmLimits){$q=$pdo->prepare('DELETE FROM crm_login_limits_v3 WHERE window_start < ?');$q->execute([$limitAge]);$deletedCrmLimits=$q->rowCount();}
        if($hasCrmAudit){$q=$pdo->prepare("DELETE a FROM crm_audit_v3 a LEFT JOIN requests_v2 r ON r.id=a.request_id WHERE a.created_at < ? AND (r.id IS NULL OR r.status NOT IN ('preservar','contratada'))");$q->execute([$age]);$deletedAudit=$q->rowCount();}
        $pdo->commit();
    } else { $pdo->rollBack(); }
    echo json_encode(['modo'=>$apply?'aplicar':'simulacion','fecha_utc'=>gmdate('c'),'total_solicitudes'=>$total,'vencidas_90_dias'=>$expired,'vencidas_preservadas_o_revision'=>$held,'contadores_vencidos'=>$limits,'solicitudes_eliminadas'=>$deleted,'contadores_eliminados'=>$deletedLimits,'crm_contadores_eliminados'=>$deletedCrmLimits,'crm_auditoria_eliminada'=>$deletedAudit], JSON_UNESCAPED_UNICODE).PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "RETENCION_ERROR\n"); exit(1);
}
