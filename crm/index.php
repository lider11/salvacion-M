<?php
declare(strict_types=1);
// Ubicar en public_html/crm/index.php; backend y private son carpetas hermanas de public_html.
$backend = dirname(__DIR__,2).'/backend';
if (!is_file($backend.'/crm-core.php')) {http_response_code(503);exit('CRM no configurado.');}
require_once $backend.'/crm-core.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
// same-origin preserves the browser's Origin header on same-site POSTs; no referrer crosses origins.
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
try { $config=crm_config();crm_session_start();$qa=$config['mode']==='qa'; }
catch(Throwable $e){error_log('crm initialization failed');http_response_code(503);exit('CRM no disponible.');}
$method=$_SERVER['REQUEST_METHOD']??'GET';
$user=crm_current_user($config);$flash='';
if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
if ($method==='POST') {
    if(isset($_SERVER['HTTP_ORIGIN'])&&$_SERVER['HTTP_ORIGIN']!=='https://salvacionm.site'){http_response_code(403);exit('Petición no autorizada (origen).');}
    if (!crm_token_valid($_POST['csrf']??null)) {http_response_code(403);exit('Sesión vencida o petición no autorizada. Abre el panel de nuevo.');}
    $action=is_string($_POST['action']??null)?$_POST['action']:'';
    if ($action==='login' && !$user) {
        $username=is_string($_POST['username']??null)?trim($_POST['username']):'';$password=is_string($_POST['password']??null)?$_POST['password']:'';
        if(!preg_match('/^[a-z][a-z0-9_]{2,31}$/D',$username))$username='invalid';
        try{
            $db=crm_db($config);
            if(!crm_attempt($db,$username,$config['throttle_key'],$_SERVER['REMOTE_ADDR']??'')){http_response_code(429);$flash='Demasiados intentos. Espera 15 minutos.';}
            else{$match=crm_authorize_user($config,$username,$password);if($match){crm_audit($db,$match['username'],'login');session_regenerate_id(true);$_SESSION['crm_user']=$match;$_SESSION['crm_start']=time();$_SESSION['crm_last']=time();$_SESSION['crm_auth_version']=$config['auth_version'];$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: /crm/index.php',true,303);exit;}$flash='Credenciales incorrectas.';http_response_code(401);}
        }catch(Throwable $e){error_log('crm login failed');$flash='Acceso temporalmente no disponible.';http_response_code(503);}
    } elseif ($action==='logout' && $user) {
        $_SESSION=[];setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/crm','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);session_destroy();
        header('Location: /crm/index.php',true,303);exit;
    } elseif ($action==='status' && $user) {
        $id=(string)($_POST['id']??'');$next=(string)($_POST['status']??'');
        if ($user['role']!=='admin') {http_response_code(403);exit('Acceso denegado.');}
        if (!crm_uuid($id)||!crm_status($next,$qa)) {http_response_code(422);exit('Datos inválidos.');}
        try {$db=crm_db($config);if(!crm_update_status($db,$id,$next,$user,$qa)) {http_response_code(404);exit('Registro no encontrado.');}}
        catch(Throwable $e){error_log('crm status update failed');http_response_code(503);exit('No se pudo actualizar.');}
        header('Location: /crm/index.php?id='.rawurlencode($id),true,303);exit;
    } else {http_response_code(403);exit('Operación no autorizada.');}
}
$detail=null;$pageRows=[];$filter='';$page=1;$more=false;$counts=[];
if($user){try { $db=crm_db($config);
    $id=is_string($_GET['id']??null)?$_GET['id']:'';
    if($id!==''){
        if(!crm_uuid($id)){http_response_code(400);exit('Identificador inválido.');}
        $detail=crm_detail($db,$id,$qa);
        if(!$detail){http_response_code(404);exit('Solicitud inexistente.');}crm_audit($db,$user['username'],'detail_view',$id);
    } else {
        $filter=is_string($_GET['estado']??null)?$_GET['estado']:'';
        if($filter!==''&&!crm_status($filter,$qa))$filter='';
        $page=max(1,min(10000,filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT)?:1));
        $counts=crm_counts($db,$qa);crm_audit($db,$user['username'],'list_view');$list=crm_list($db,$filter,$page,$qa);$pageRows=$list['rows'];$more=$list['more'];
    }
}catch(Throwable $e){error_log('crm view failed');http_response_code(503);exit('CRM no disponible.');}}
?><!doctype html>
<html lang="es-CO"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="same-origin"><title>CRM privado | Salvación M</title><link rel="stylesheet" href="/crm/style.css"></head>
<body><main class="container"><header><h1>Salvación M <small>CRM privado</small></h1><?php if($user):?><form method="post" action="/crm/index.php"><input type="hidden" name="csrf" value="<?=crm_e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button>Salir</button></form><?php endif;?></header>
<?php if(!$user): ?>
<section class="panel narrow" aria-labelledby="login-title"><h2 id="login-title">Acceso administrativo</h2><p>No ingreses credenciales en sitios distintos de la dirección oficial.</p><?php if($flash):?><p role="alert" class="error"><?=crm_e($flash)?></p><?php endif;?><form method="post" action="/crm/index.php"><input type="hidden" name="csrf" value="<?=crm_e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="login"><label>Usuario<input name="username" required autocomplete="username" maxlength="32"></label><label>Contraseña<input name="password" type="password" required maxlength="64" autocomplete="current-password"></label><button>Ingresar</button></form></section>
<?php elseif($detail): ?>
<nav><a href="/crm/index.php">Volver a solicitudes</a></nav><section class="panel"><h2>Solicitud <?=crm_e($detail['id'])?></h2><dl><?php foreach(['created_at'=>'Fecha (UTC)','nombre'=>'Nombre','email'=>'Correo','telefono'=>'Teléfono','ciudad'=>'Ciudad','servicio'=>'Categoría','descripcion'=>'Descripción','privacy_version'=>'Versión de privacidad','consented_at'=>'Consentimiento de contacto (UTC)','detalle_consented_at'=>'Autorización de detalle (UTC)','status'=>'Estado'] as $k=>$label):?><dt><?=crm_e($label)?></dt><dd class="wrap"><?=nl2br(crm_e((string)($detail[$k]??'—')))?></dd><?php endforeach;?></dl>
<?php if($user['role']==='admin'):?><h3>Actualizar estado</h3><form method="post" action="/crm/index.php"><input type="hidden" name="csrf" value="<?=crm_e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=crm_e($detail['id'])?>"><label>Estado<select name="status" required><?php foreach(crm_states($qa) as $value=>$label):?><option value="<?=crm_e($value)?>" <?=$detail['status']===$value?'selected':''?>><?=crm_e($label)?></option><?php endforeach;?></select></label><button>Guardar estado</button></form><?php endif;?></section>
<?php else: ?>
<section class="panel"><h2>Solicitudes recibidas</h2><?php if($qa):?><p role="status">Modo QA: solo datos sintéticos.</p><?php endif;?><div class="cards" aria-label="Indicadores"><div class="card"><strong><?=array_sum($counts)?></strong><span>Total</span></div><?php foreach(crm_states($qa) as $st=>$label):?><div class="card"><strong><?=intval($counts[$st]??0)?></strong><span><?=crm_e($label)?></span></div><?php endforeach;?></div><p>Usuario: <?=crm_e($user['username'])?> · Rol: <?=crm_e($user['role'])?></p><form method="get" action="/crm/index.php" class="filters"><label>Estado<select name="estado"><option value="">Todos</option><?php foreach(crm_states($qa) as $v=>$label):?><option value="<?=crm_e($v)?>" <?=$filter===$v?'selected':''?>><?=crm_e($label)?></option><?php endforeach;?></select></label><button>Filtrar</button></form>
<div class="table-wrap"><table><caption>Últimas solicitudes, página <?=crm_e((string)$page)?></caption><thead><tr><th scope="col">Fecha UTC</th><th scope="col">Nombre</th><th scope="col">Servicio</th><th scope="col">Estado</th><th scope="col">Detalle</th></tr></thead><tbody><?php foreach($pageRows as $row):?><tr><td><?=crm_e($row['created_at'])?></td><td><?=crm_e($row['nombre'])?></td><td><?=crm_e((string)($row['servicio']??'—'))?></td><td><?=crm_e($row['status'])?></td><td><a href="/crm/index.php?id=<?=rawurlencode($row['id'])?>">Abrir</a></td></tr><?php endforeach;?><?php if(!$pageRows):?><tr><td colspan="5">No hay solicitudes.</td></tr><?php endif;?></tbody></table></div><nav aria-label="Paginación"><?php if($page>1):?><a href="?estado=<?=urlencode($filter)?>&amp;pagina=<?=$page-1?>">Anterior</a><?php endif;?><?php if($more):?><a href="?estado=<?=urlencode($filter)?>&amp;pagina=<?=$page+1?>">Siguiente</a><?php endif;?></nav></section>
<?php endif;?></main></body></html>
