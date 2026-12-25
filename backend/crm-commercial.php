<?php
declare(strict_types=1);
// Módulo comercial privado. No altera el estado de conservación ni almacena datos clínicos.
require_once __DIR__.'/crm-core.php';

function cc_stages(): array {
    return ['nuevo'=>'Nuevo','pendiente_contacto'=>'Pendiente de contacto','contactado'=>'Contactado',
        'pendiente_documentos'=>'Pendiente de documentos','evaluacion'=>'En evaluación jurídica','viable'=>'Viable',
        'propuesta_enviada'=>'Propuesta enviada','contratado'=>'Contratado','en_ejecucion'=>'En ejecución',
        'seguimiento'=>'Seguimiento','cerrado'=>'Cerrado','no_convertido'=>'No convertido'];
}
function cc_sources(): array {
    return ['desconocido'=>'Sin identificar','facebook_organico'=>'Facebook orgánico','facebook_pago'=>'Facebook pauta',
        'whatsapp_estado'=>'Estado de WhatsApp','google'=>'Google','referido'=>'Referido','directo'=>'Directo','otro'=>'Otro'];
}
function cc_reasons(): array {
    return ['sin_respuesta'=>'Sin respuesta','no_viable'=>'No viable','ruta_publica'=>'Ruta pública / gratuita',
        'no_acepta'=>'No acepta propuesta','desistio'=>'Desistió','otro'=>'Otro'];
}
function cc_input(array $in,string $key): string {
    if (!isset($in[$key])) return '';
    if (!is_string($in[$key])) throw new InvalidArgumentException('Formato no válido.');
    return trim($in[$key]);
}
function cc_cop(string $value): ?string {
    if ($value==='') return null;
    if (!preg_match('/^(0|[1-9][0-9]{0,11})$/D',$value)) throw new InvalidArgumentException('Honorarios y recaudo: pesos enteros de 0 a 999999999999.');
    return $value;
}
function cc_date(string $value): ?string {
    if ($value==='') return null;
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value,new DateTimeZone('America/Bogota'));
    if (!$d||$d->format('Y-m-d')!==$value) throw new InvalidArgumentException('Fecha de seguimiento inválida.');
    return $value;
}
function cc_local_to_utc(string $value): ?string {
    if ($value==='') return null;
    $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('America/Bogota'));
    if (!$d||$d->format('Y-m-d\TH:i')!==$value) throw new InvalidArgumentException('Fecha de primer contacto inválida.');
    return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}
function cc_utc_to_local(?string $value): string {
    if (!$value) return '';
    return (new DateTimeImmutable($value,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Bogota'))->format('Y-m-d\TH:i');
}
function cc_validate(array $in,array $request,bool $qa=false): array {
    $stage=cc_input($in,'stage');$source=cc_input($in,'source');
    if (!isset(cc_stages()[$stage])||!isset(cc_sources()[$source])) throw new InvalidArgumentException('Etapa o procedencia inválidas.');
    $campaign=cc_input($in,'campaign_code');
    if ($campaign!==''&&!preg_match('/^[A-Za-z0-9_-]{1,48}$/D',$campaign)) throw new InvalidArgumentException('Usa un código de campaña, sin datos personales.');
    $first=cc_local_to_utc(cc_input($in,'first_contact_at'));
    if ($first!==null&&($first<substr((string)$request['created_at'],0,16).':00'||$first>gmdate('Y-m-d H:i:s'))) throw new InvalidArgumentException('El primer contacto debe ser posterior al ingreso y no estar en el futuro.');
    $next=cc_date(cc_input($in,'next_followup'));
    $proposed=cc_cop(cc_input($in,'fee_proposed'));
    $contracted=cc_cop(cc_input($in,'fee_contracted'));
    $collected=cc_cop(cc_input($in,'collected'));
    $reason=cc_input($in,'loss_reason');
    if ($stage==='no_convertido') {
        if (!isset(cc_reasons()[$reason])) throw new InvalidArgumentException('Selecciona el motivo de no conversión.');
    } elseif ($reason!=='') {throw new InvalidArgumentException('El motivo solo corresponde a no convertido.');}
    $isContracted=($request['status']??'')==='contratada'||($qa&&($request['status']??'')==='qa_sintetica');
    if ((in_array($stage,['contratado','en_ejecucion'],true)||$contracted!==null||$collected!==null)&&!$isContracted) {
        throw new InvalidArgumentException('Primero confirma la contratación en el estado legal del CRM.');
    }
    if ($collected!==null&&($contracted===null||(int)$collected>(int)$contracted)) throw new InvalidArgumentException('El recaudo no puede superar los honorarios contratados.');
    if ($stage==='no_convertido'&&$isContracted&&!$qa) throw new InvalidArgumentException('El estado legal contratado no corresponde a no convertido.');
    return ['stage'=>$stage,'source'=>$source,'campaign_code'=>$campaign===''?null:$campaign,
        'first_contact_at'=>$first,'next_followup'=>$next,'fee_proposed'=>$proposed,
        'fee_contracted'=>$contracted,'collected'=>$collected,'loss_reason'=>$reason===''?null:$reason];
}
function cc_scope(bool $qa): string {
    return $qa?"(r.privacy_version='sm-intake-v3-1.1' AND r.email LIKE '%@example.invalid' AND r.nombre LIKE 'Prueba Sintetica%')":"r.status <> 'qa_sintetica'";
}
function cc_get(PDO $db,string $id,bool $qa): ?array {
    if(!crm_uuid($id))return null;
    $q=$db->prepare('SELECT r.id,r.created_at,r.nombre,r.ciudad,r.servicio,r.status,c.stage,c.source,c.campaign_code,c.first_contact_at,c.next_followup,c.fee_proposed,c.fee_contracted,c.collected,c.loss_reason FROM requests_v2 r LEFT JOIN crm_commercial_v1 c ON c.request_id=r.id WHERE r.id=? AND '.cc_scope($qa));
    $q->execute([$id]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
}
function cc_save(PDO $db,string $id,array $input,array $actor,bool $qa): bool {
    if(!crm_uuid($id)||($actor['role']??'')!=='admin')return false;
    $own=!$db->inTransaction();if($own)$db->beginTransaction();
    try {
        $q=$db->prepare('SELECT r.id,r.created_at,r.status FROM requests_v2 r WHERE r.id=? AND '.cc_scope($qa).' FOR UPDATE');
        $q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
        if(!$r){if($own)$db->rollBack();return false;}
        $values=cc_validate($input,$r,$qa);
        $q=$db->prepare('SELECT stage FROM crm_commercial_v1 WHERE request_id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetchColumn();
        $q=$db->prepare('INSERT INTO crm_commercial_v1 (request_id,stage,source,campaign_code,first_contact_at,next_followup,fee_proposed,fee_contracted,collected,loss_reason,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE stage=VALUES(stage),source=VALUES(source),campaign_code=VALUES(campaign_code),first_contact_at=VALUES(first_contact_at),next_followup=VALUES(next_followup),fee_proposed=VALUES(fee_proposed),fee_contracted=VALUES(fee_contracted),collected=VALUES(collected),loss_reason=VALUES(loss_reason),updated_at=VALUES(updated_at)');
        $q->execute(array_merge([$id],array_values($values),[gmdate('Y-m-d H:i:s')]));
        crm_audit($db,$actor['username'],'status_changed',$id,$old===false?null:'comercial:'.$old,'comercial:'.$values['stage']);
        if($own)$db->commit();return true;
    }catch(Throwable $e){if($own&&$db->inTransaction())$db->rollBack();throw $e;}
}
function cc_totals(PDO $db,bool $qa): array {
    $q=$db->query('SELECT COUNT(*) total,COUNT(c.request_id) classified,COALESCE(SUM(CASE WHEN r.status='.($qa?"'qa_sintetica'":"'contratada'").' THEN c.fee_contracted ELSE 0 END),0) contracted,COALESCE(SUM(CASE WHEN r.status='.($qa?"'qa_sintetica'":"'contratada'").' THEN c.collected ELSE 0 END),0) collected,COALESCE(SUM(c.fee_proposed),0) proposed,AVG(TIMESTAMPDIFF(MINUTE,r.created_at,c.first_contact_at)) avg_response,SUM(CASE WHEN c.next_followup <= DATE(UTC_TIMESTAMP() - INTERVAL 5 HOUR) AND c.stage NOT IN (\'cerrado\',\'no_convertido\') THEN 1 ELSE 0 END) due FROM requests_v2 r LEFT JOIN crm_commercial_v1 c ON c.request_id=r.id WHERE '.cc_scope($qa));
    return $q->fetch(PDO::FETCH_ASSOC)?:[];
}
function cc_list(PDO $db,bool $qa,string $stage,int $page): array {
    $valid=$stage==='sin_clasificar'||isset(cc_stages()[$stage]);$page=max(1,min(10000,$page));$off=($page-1)*20;
    $where=cc_scope($qa).($valid?" AND COALESCE(c.stage,'sin_clasificar')=?":'');
    $q=$db->prepare('SELECT r.id,r.created_at,r.nombre,r.ciudad,r.servicio,c.stage,c.source,c.next_followup FROM requests_v2 r LEFT JOIN crm_commercial_v1 c ON c.request_id=r.id WHERE '.$where.' ORDER BY (c.next_followup IS NULL),c.next_followup,r.created_at DESC,r.id DESC LIMIT 21 OFFSET '.$off);
    $q->execute($valid?[$stage]:[]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);return ['rows'=>array_slice($rows,0,20),'more'=>count($rows)>20,'page'=>$page];
}

function cc_breakdown(PDO $db,bool $qa): array {
    $out=[];
    foreach(['stage'=>"COALESCE(c.stage,'sin_clasificar')",'source'=>"COALESCE(c.source,'desconocido')"] as $kind=>$expr){
        $q=$db->query('SELECT '.$expr.' AS metric, COUNT(*) AS total FROM requests_v2 r LEFT JOIN crm_commercial_v1 c ON c.request_id=r.id WHERE '.cc_scope($qa).' GROUP BY metric ORDER BY total DESC,metric');
        $out[$kind]=$q->fetchAll(PDO::FETCH_ASSOC);
    }
    return $out;
}
