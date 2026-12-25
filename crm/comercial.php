<?php
declare(strict_types=1);
$backend=dirname(__DIR__,2).'/backend';
$preview=basename(__FILE__)==='comercial-qa.php';
$route=$preview?'/crm/comercial-qa.php':'/crm/comercial.php';
require_once $backend.'/crm-core.php';
require_once $backend.'/crm-passkey.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
try {
    $config=crm_config();crm_session_start();$user=crm_current_user($config);
    if(!$user||!crm_pk_session_valid()||($user['role']??'')!=='admin'){
        if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'){header('Location: /crm/index.php',true,303);exit;}
        http_response_code(403);exit('Acceso denegado.');
    }
    $qa=$preview||$config['mode']==='qa';
    if($preview){
        $qaCfg=crm_private_file('crm-qa-db.php');$prodCfg=crm_private_file('intake-v3.php');
        if(($qaCfg['mode']??'')!=='qa'||($qaCfg['dsn']??null)===($prodCfg['dsn']??null))throw new RuntimeException('qa');
    }
    // Cierre por defecto en producción hasta aprobación expresa de la finalidad y despliegue.
    if(!$qa){$gate=crm_private_file('crm-commercial-config.php');if(($gate['enabled']??false)!==true||($gate['approval_version']??'')!=='crm-commercial-v1'){http_response_code(503);exit('Módulo comercial aún no habilitado.');}}
    require_once $backend.'/crm-commercial.php';
    $db=crm_db($preview?array_replace($config,['mode'=>'qa']):$config);
    if($preview){$name=(string)$db->query('SELECT DATABASE()')->fetchColumn();if(!preg_match('/(?:qa|staging)/i',$name)||str_contains((string)$prodCfg['dsn'],'dbname='.$name.';'))throw new RuntimeException('qa');}
}catch(Throwable $e){http_response_code(503);exit('Módulo comercial no disponible.');}
$method=$_SERVER['REQUEST_METHOD']??'GET';$error='';$detail=null;$rows=[];$more=false;$page=1;$stage='';$totals=[];$breakdown=[];
if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
if($method==='POST'){
    if(($_SERVER['HTTP_ORIGIN']??'')!=='https://salvacionm.site'||!crm_token_valid($_POST['csrf']??null)){http_response_code(403);exit('Petición no autorizada.');}
    $id=is_string($_POST['id']??null)?$_POST['id']:'';
    if(!crm_uuid($id)){http_response_code(422);exit('Identificador inválido.');}
    try{
        if(!cc_save($db,$id,$_POST,$user,$qa)){http_response_code(404);exit('Solicitud no encontrada.');}
        header('Location: '.$route.'?id='.rawurlencode($id).'&guardado=1',true,303);exit;
    }catch(InvalidArgumentException $e){$error=$e->getMessage();http_response_code(422);}
    catch(Throwable $e){http_response_code(503);exit('No se pudo guardar.');}
} else $id=is_string($_GET['id']??null)?$_GET['id']:'';
try{
    if($id!==''){
        $detail=cc_get($db,$id,$qa);if(!$detail){http_response_code(404);exit('Solicitud no encontrada.');}
        crm_audit($db,$user['username'],'detail_view',$id);
    }else{
        $stage=is_string($_GET['stage']??null)?$_GET['stage']:'';
        if($stage!==''&&$stage!=='sin_clasificar'&&!isset(cc_stages()[$stage]))$stage='';
        $page=max(1,min(10000,filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT)?:1));
        $totals=cc_totals($db,$qa);$breakdown=cc_breakdown($db,$qa);$list=cc_list($db,$qa,$stage,$page);$rows=$list['rows'];$more=$list['more'];
        crm_audit($db,$user['username'],'list_view');
    }
}catch(Throwable $e){http_response_code(503);exit('Módulo comercial no disponible.');}
function cc_h(mixed $v):string{return crm_e((string)($v??''));}
function cc_money(mixed $v):string{$digits=(string)($v??'0');return '$ '.preg_replace('/\B(?=(\d{3})+(?!\d))/','.',explode('.',$digits,2)[0]);}
function cc_select(string $name,array $options,string $current):void{
    echo '<select name="'.cc_h($name).'">';
    foreach($options as $key=>$label)echo '<option value="'.cc_h($key).'"'.($key===$current?' selected':'').'>'.cc_h($label).'</option>';
    echo '</select>';
}
?><!doctype html><html lang="es-CO"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>CRM comercial privado | Salvación M</title><link rel="stylesheet" href="/crm/style.css"></head>
<body><main class="container"><header><h1>Salvación M <small>Gestión comercial</small></h1><nav><a href="/crm/index.php">CRM principal</a> · <a href="<?=cc_h($route)?>">Seguimiento comercial</a></nav></header>
<?php if($qa):?><p role="status">Entorno QA: exclusivamente datos sintéticos.</p><?php endif;?>
<?php if($detail):?>
<section class="panel"><h2>Seguimiento de <?=cc_h($detail['nombre'])?></h2>
<p>Responsable: Daniel Vergel · Canal de contacto: formulario web · Estado legal: <?=cc_h(crm_states($qa)[$detail['status']]??$detail['status'])?>.</p>
<p>Fecha de ingreso UTC: <?=cc_h($detail['created_at'])?> · Ciudad: <?=cc_h($detail['ciudad']??'No indicada')?> · Servicio: <?=cc_h($detail['servicio']??'No indicado')?></p>
<?php if(!$qa):?><p><a href="/crm/index.php?id=<?=cc_h($detail['id'])?>">Abrir solicitud original o actualizar conservación legal</a></p><?php else:?><p>Registro de prueba aislado del CRM de producción.</p><?php endif;?>
<?php if($error!==''):?><p class="error" role="alert"><?=cc_h($error)?></p><?php elseif(($_GET['guardado']??'')==='1'):?><p role="status">Seguimiento guardado.</p><?php endif;?>
<p>Registra únicamente datos operativos; no incluyas nombres, información clínica ni datos de terceros en códigos de campaña. Fechas en hora de Colombia y valores en COP.</p>
<form method="post" action="<?=cc_h($route)?>" autocomplete="off">
<input type="hidden" name="csrf" value="<?=cc_h($_SESSION['csrf'])?>"><input type="hidden" name="id" value="<?=cc_h($detail['id'])?>">
<label>Etapa comercial <?php cc_select('stage',cc_stages(),(string)($detail['stage']??'nuevo'));?></label>
<label>Procedencia <?php cc_select('source',cc_sources(),(string)($detail['source']??'desconocido'));?></label>
<label>Código de campaña (opcional, sin datos personales)<input name="campaign_code" maxlength="48" pattern="[A-Za-z0-9_-]+" value="<?=cc_h($detail['campaign_code'])?>"></label>
<label>Fecha y hora de primer contacto (Bogotá)<input type="datetime-local" name="first_contact_at" value="<?=cc_h(cc_utc_to_local($detail['first_contact_at']))?>"></label>
<label>Próximo seguimiento<input type="date" name="next_followup" value="<?=cc_h($detail['next_followup'])?>"></label>
<label>Honorarios propuestos (COP)<input type="text" inputmode="numeric" pattern="[0-9]{1,12}" maxlength="12" name="fee_proposed" value="<?=cc_h($detail['fee_proposed'])?>"></label>
<label>Honorarios contratados (COP)<input type="text" inputmode="numeric" pattern="[0-9]{1,12}" maxlength="12" name="fee_contracted" value="<?=cc_h($detail['fee_contracted'])?>"></label>
<label>Recaudo efectivo acumulado (COP)<input type="text" inputmode="numeric" pattern="[0-9]{1,12}" maxlength="12" name="collected" value="<?=cc_h($detail['collected'])?>"></label>
<label>Motivo de no conversión (solo si aplica) <?php cc_select('loss_reason',[''=>'No aplica']+cc_reasons(),(string)($detail['loss_reason']??''));?></label>
<button>Guardar seguimiento</button></form></section>
<?php else:?>
<section class="panel"><h2>Indicadores comerciales</h2><div class="cards">
<?php foreach(['Solicitudes'=>(int)($totals['total']??0),'Clasificadas'=>(int)($totals['classified']??0),'Honorarios propuestos'=>cc_money($totals['proposed']??0),'Honorarios contratados'=>cc_money($totals['contracted']??0),'Recaudo confirmado'=>cc_money($totals['collected']??0),'Respuesta promedio'=>isset($totals['avg_response'])?round((float)$totals['avg_response']).' min':'Sin datos','Seguimientos vencidos/hoy'=>(int)($totals['due']??0)] as $label=>$value):?><div class="card"><strong><?=cc_h($value)?></strong><span><?=cc_h($label)?></span></div><?php endforeach;?>
</div><p>Totales sobre registros conservados, no equivalen a contabilidad. Los valores se registran manualmente.</p>
<h3>Distribución por etapa</h3><div class="cards"><?php foreach($breakdown['stage']??[] as $m):?><div class="card"><strong><?=cc_h($m['total'])?></strong><span><?=cc_h(cc_stages()[$m['metric']]??'Sin clasificar')?></span></div><?php endforeach;?></div>
<h3>Procedencia de solicitudes</h3><div class="cards"><?php foreach($breakdown['source']??[] as $m):?><div class="card"><strong><?=cc_h($m['total'])?></strong><span><?=cc_h(cc_sources()[$m['metric']]??'Sin identificar')?></span></div><?php endforeach;?></div>
<form method="get" action="<?=cc_h($route)?>" class="filters"><label>Etapa <?php cc_select('stage',[''=>'Todas','sin_clasificar'=>'Sin clasificar']+cc_stages(),$stage);?></label><button>Filtrar</button></form><div class="table-wrap"><table><caption>Solicitudes ingresadas por formulario web</caption><thead><tr><th>Ingreso (UTC)</th><th>Nombre</th><th>Etapa</th><th>Procedencia</th><th>Seguimiento</th><th>Detalle</th></tr></thead><tbody>
<?php foreach($rows as $row):?><tr><td><?=cc_h($row['created_at'])?></td><td><?=cc_h($row['nombre'])?></td><td><?=cc_h(cc_stages()[$row['stage']??'']??'Sin clasificar')?></td><td><?=cc_h(cc_sources()[$row['source']??'']??'Sin identificar')?></td><td><?=cc_h($row['next_followup']??'—')?></td><td><a href="<?=cc_h($route)?>?id=<?=cc_h($row['id'])?>">Gestionar</a></td></tr><?php endforeach;?>
</tbody></table></div><nav><?php if($page>1):?><a href="?stage=<?=rawurlencode($stage)?>&amp;pagina=<?=$page-1?>">Anterior</a> <?php endif;?>Página <?=$page?> <?php if($more):?><a href="?stage=<?=rawurlencode($stage)?>&amp;pagina=<?=$page+1?>">Siguiente</a><?php endif;?></nav></section>
<?php endif;?></main></body></html>
