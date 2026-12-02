<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Cliente');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/cliente_service.php';
header('Cache-Control: no-store, private');
$h=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$base=rtrim(BASE_URL,'/').'/';
$money=static fn($v):string=>'$'.number_format((float)$v,2);
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        $accion=(string)($_POST['accion']??'');
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $horas=filter_var($_POST['horas']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>8760]]);
        if(!$id||!$horas||!in_array($accion,['entrada','pagar','salida'],true))throw new RuntimeException('Solicitud no válida.');
        cliOperacion($pdo,$accion,$id,(string)($_POST['csrf']??''),$horas,strtolower(trim((string)($_POST['codigo']??''))));
        $_SESSION['flash_estancia']=['success',match($accion){'entrada'=>'Espacio asignado. Puedes realizar el pago simulado.','pagar'=>'Pago simulado registrado.',default=>'Salida registrada y saldo liquidado mediante pago simulado.'}];
    }catch(Throwable $e){
        error_log('ONI ESTACIONAMIENTO estancia: '.$e->getMessage());
        $_SESSION['flash_estancia']=['danger',($e instanceof RuntimeException && !($e instanceof PDOException))?$e->getMessage():'No fue posible completar la operación. Intenta nuevamente.'];
    }
    header('Location: '.$base.'cliente/estacionamiento.php',true,303);exit;
}
$flash=$_SESSION['flash_estancia']??null;unset($_SESSION['flash_estancia']);
$error='';$libres=[];$activos=[];$tarifa=null;$csrf='';
try{
    $c=cliIdentidad($pdo);$csrf=cliCsrf();
    foreach(cliRegistros($pdo) as $r)if($r['estado_registro']==='Activo')$activos[(int)$r['id_vehiculo']]=$r;
    foreach(cliVehiculos($pdo) as $v)if(!isset($activos[(int)$v['id_vehiculo']]))$libres[]=$v;
    $tarifa=cliQuery($pdo,"SELECT e.numero,t.precio_hora,t.horas_minimas FROM espacios e JOIN tarifas t ON t.id_espacio=e.id_espacio AND t.estado='Activa' WHERE e.estado='Disponible' ORDER BY e.id_espacio,t.id_tarifa LIMIT 1")->fetch();
}catch(Throwable $e){error_log('ONI ESTACIONAMIENTO estancia: '.$e->getMessage());$error='No fue posible consultar tu estacionamiento. Comprueba que tu cuenta esté activa.';}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Estacionarme | ONI ESTACIONAMIENTO</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/dashboard.css" rel="stylesheet"><link href="<?= $h($base) ?>assets/css/cliente.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body class="cliente-body">
<?php require __DIR__.'/../includes/sidebar_cliente.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header_cliente.php'; ?><div class="dashboard-content cliente-content">
<section class="welcome-section mb-4"><span class="section-tag">MI ESTACIONAMIENTO</span><h1>Estacionarme</h1><p>Solicita un espacio y administra tus estancias.</p></section>
<?php if($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>" role="status"><?= $h($flash[1]) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-warning"><?= $h($error) ?></div><?php else: ?>
<section class="panel p-3 mb-4"><div class="panel-heading"><h2>Nueva estancia</h2></div>
<?php if(!$libres): ?><p>No tienes vehículos disponibles para una nueva estancia.</p><?php elseif(!$tarifa): ?><p>No hay espacios disponibles con tarifa activa.</p><?php else: ?>
<p>Tarifa orientativa del siguiente espacio: <?= $money($tarifa['precio_hora']) ?> por hora. Mínimo: <?= $h($tarifa['horas_minimas']) ?> h. La asignación y el descuento definitivos se calculan al confirmar.</p>
<form method="post" id="formEstacionamiento" class="row g-3"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="accion" value="entrada">
<div class="col-md-6"><label class="form-label" for="vehiculoEstancia">Vehículo</label><select class="form-select" name="id" id="vehiculoEstancia" required><?php foreach($libres as $v): ?><option value="<?= $h($v['id_vehiculo']) ?>"><?= $h($v['placa'].' · '.$v['tipo']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="horasEstancia">Horas solicitadas</label><input class="form-control" type="number" name="horas" id="horasEstancia" min="1" max="8760" value="<?= $h($tarifa['horas_minimas']) ?>" required></div>
<div class="col-12"><label class="form-label" for="codigoCliente">Código de credencial personal</label><input class="form-control" id="codigoCliente" name="codigo" minlength="48" maxlength="48" pattern="[a-fA-F0-9]{48}" autocomplete="off" required><small>Escanea tu credencial o copia su código desde Mi credencial.</small></div>
<div class="col-12"><div id="lectorCliente" style="max-width:420px"></div><p id="estadoLectorCliente" role="status" class="small"></p><button type="button" class="btn btn-outline-info" id="activarQrCliente">Activar cámara</button> <button type="button" class="btn btn-outline-secondary" id="detenerQrCliente">Detener</button><label class="form-label mt-2 d-block" for="imagenQrCliente">O cargar imagen QR</label><input type="file" class="form-control" id="imagenQrCliente" accept="image/*"></div>
<div class="col-12"><button class="btn btn-info" type="submit"><i class="bi bi-p-square"></i> Asignar espacio</button></div></form><?php endif; ?></section>
<section class="panel p-3 mb-4"><div class="panel-heading"><h2>Mis estancias activas</h2></div><?php if(!$activos): ?><p>No tienes estancias activas.</p><?php endif; ?><div class="row g-3">
<?php foreach($activos as $r): $extra=max(0,(int)ceil($r['segundos']/3600)-(int)$r['horas_contratadas'])*(float)$r['precio_hora']; ?>
<div class="col-md-6"><article class="border rounded p-3 h-100"><h3 class="h4"><?= $h($r['placa']) ?> · <?= $h($r['numero']) ?></h3><p>Folio: <?= $h($r['folio']) ?><br>Entrada: <?= $h($r['entrada']) ?><br>Horas contratadas: <?= $h($r['horas_contratadas']) ?><br>Importe contratado: <?= $money($r['total']) ?><br>Excedente estimado: <?= $money($extra) ?><br>Pago: <?= $h($r['estado_pago']) ?></p>
<?php if($r['estado_pago']==='Pendiente'): ?><form method="post" class="mb-2"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= $h($r['id_registro']) ?>"><input type="hidden" name="accion" value="pagar"><button class="btn btn-success" type="submit">Realizar pago</button></form><?php endif; ?>
<form method="post" data-confirmar-salida><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= $h($r['id_registro']) ?>"><input type="hidden" name="accion" value="salida"><button class="btn btn-outline-info" type="submit">Liquidar saldo y registrar salida</button></form><small>El saldo final se calcula al confirmar. Todos los pagos son simulados.</small></article></div><?php endforeach; ?></div></section>
<?php endif; ?><footer class="dashboard-footer">ONI ESTACIONAMIENTO · Pagos simulados</footer></div></main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= $h($base) ?>assets/js/dashboard.js"></script><script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(()=>{const campo=document.getElementById('codigoCliente'),estado=document.getElementById('estadoLectorCliente');let lector=null,ocupado=false;
const mensaje=t=>{if(estado)estado.textContent=t;};
async function detener(){if(lector?.isScanning)await lector.stop();if(lector)await lector.clear();}
function aceptar(t){t=t.trim().toLowerCase();if(!/^[a-f0-9]{48}$/.test(t)){mensaje('El QR no contiene una credencial válida.');return false;}campo.value=t;mensaje('Código leído. Confirma la solicitud.');return true;}
async function ejecutar(fn){if(ocupado)return;ocupado=true;try{if(!window.Html5Qrcode)throw Error('Lector no disponible. Usa el código manual.');lector??=new Html5Qrcode('lectorCliente');await fn();}catch(e){mensaje('No se pudo utilizar el lector. Puedes introducir el código manualmente.');}finally{ocupado=false;}}
if(campo){document.getElementById('activarQrCliente').onclick=()=>ejecutar(async()=>{await detener();await lector.start({facingMode:'environment'},{fps:10,qrbox:220},t=>{if(aceptar(t))ejecutar(detener);},()=>{});});document.getElementById('detenerQrCliente').onclick=()=>ejecutar(detener);document.getElementById('imagenQrCliente').onchange=e=>{const f=e.target.files[0];if(f&&f.size<=10485760)ejecutar(async()=>{await detener();aceptar(await lector.scanFile(f,true));});else if(f)mensaje('Imagen demasiado grande (máximo 10 MB).');};}
document.querySelectorAll('[data-confirmar-salida]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm('¿Confirmas la salida y el pago simulado del saldo final?'))e.preventDefault();}));})();
</script><script src="<?= $h($base) ?>assets/js/cliente.js"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
