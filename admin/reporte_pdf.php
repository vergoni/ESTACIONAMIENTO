<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Administrador');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/reporte_service.php';
require_once __DIR__.'/../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function dinero($v): string { return '$'.number_format((float)$v,2); }
header('Cache-Control: no-store');
try {
    $individual=array_key_exists('id_registro',$_GET);
    if ($individual) {
        $id=filter_var($_GET['id_registro'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$id) throw new InvalidArgumentException('Registro incorrecto.');
        $filas=reporte_consulta($pdo,"SELECT r.*,v.placa,c.tipo_cliente,COALESCE(c.nombre,'Anónimo') cliente,c.rfc,tv.nombre tipo_vehiculo,e.numero espacio,u.nombre usuario_entrada FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN clientes c ON c.id_cliente=v.id_cliente JOIN tipos_vehiculo tv ON tv.id_tipo=v.id_tipo JOIN espacios e ON e.id_espacio=r.id_espacio JOIN usuarios u ON u.id_usuario=r.id_usuario_entrada WHERE r.id_registro=?",[$id]);
        if (!$filas) { http_response_code(404); exit('Registro no encontrado.'); }
        $r=$filas[0];
        $pagos=reporte_consulta($pdo,"SELECT concepto,monto,fecha_pago,estado FROM pagos WHERE id_registro=? ORDER BY fecha_pago",[$id]);
        $titulo='Reporte individual'; $nombre='ONI-PARK-'.$r['folio'].'.pdf';
    } else {
        $d=reporte_datos($pdo,$_GET); $filas=$d['registros']; $s=$d['resumen'];
        $titulo='Reporte general'; $nombre='ONI-PARK-Reporte-'.date('Ymd-His').'.pdf';
    }
    ob_start();
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
@page {margin: 15pt 18pt 28pt;} body {font-family: DejaVu Sans,sans-serif; font-size:8.5pt; color:#111; line-height:1.15;} h1 {font-size:12pt; margin:0 0 3pt; color:#111;} h2 {font-size:10pt; margin:7pt 0 3pt; color:#111;} p {margin:3pt 0;} .marca,.brand {background:white; color:#111; padding:0 0 4pt; border-bottom:1pt solid #555; font-size:10pt; font-weight:bold;} .marca span {color:#111;} .meta {color:#333; margin:4pt 0; line-height:1.2;} table,.tabla,.detail,.stats {width:100%; border-collapse:collapse;} .tabla,.detail {table-layout:fixed;} td,th,.tabla td,.tabla th,.detail td,.detail th {padding:2pt 3pt; border-bottom:.5pt solid #bbb; vertical-align:top; word-wrap:break-word;} th,.tabla th,.detail th {background:#eee; color:#111; text-align:left; font-weight:bold;} .tabla tr:nth-child(even) td,.detail tr:nth-child(even) {background:white;} thead {display:table-header-group;} tr {page-break-inside:avoid;} .resumen td,.stats td {background:white; padding:4pt; border:.5pt solid #bbb; font-size:8pt;} .resumen strong,.stats strong {font-size:11pt; color:#111;} .stats {margin:4pt 0;} .note,.nota,.foot,.notice,.aviso {font-size:7.5pt; color:#333; background:white; padding:0;} .money {text-align:right;} .pie {position:fixed; bottom:-18pt; left:0; right:0; border-top:.5pt solid #aaa; padding-top:3pt; font-size:7pt; color:#333;}
</style></head><body>
<div class="marca"><h1>ONI <span>ESTACIONAMIENTO</span></h1><?=h($titulo)?> | Administración del estacionamiento</div>
<p class="meta">Generado: <?=h(date('d/m/Y H:i:s'))?> | Responsable: <?=h($_SESSION['nombre']??'Administrador')?> | MXN</p>
<div class="pie">ONI ESTACIONAMIENTO | Pagos simulados. No es un comprobante fiscal.</div>
<?php if($individual): ?>
<h2>Registro <?=h($r['folio'])?></h2><table class="tabla"><tbody>
<?php foreach(['cliente'=>'Cliente','rfc'=>'RFC','tipo_cliente'=>'Tipo de cliente','placa'=>'Placa','tipo_vehiculo'=>'Vehículo','espacio'=>'Espacio','entrada'=>'Entrada','salida'=>'Salida','usuario_entrada'=>'Usuario de entrada','horas_contratadas'=>'Horas contratadas','horas_cobradas'=>'Horas cobradas','estado_pago'=>'Estado de pago','estado_registro'=>'Estado del registro'] as $k=>$label): ?>
<tr><td><?=h($label)?></td><td><?=h($r[$k]??'—')?></td></tr><?php endforeach; ?>
<?php foreach(['precio_hora'=>'Precio por hora','subtotal'=>'Subtotal','descuento'=>'Descuento','excedente'=>'Excedente','total'=>'Total registrado'] as $k=>$label): ?><tr><td><?=h($label)?></td><td><?=h(dinero($r[$k]))?></td></tr><?php endforeach; ?></tbody></table>
<h2>Historial de pagos</h2><table class="tabla"><thead><tr><th>Concepto</th><th>Fecha</th><th>Importe</th><th>Estado</th></tr></thead><tbody><?php foreach($pagos as $p): ?><tr><td><?=h($p['concepto'])?></td><td><?=h($p['fecha_pago'])?></td><td><?=h(dinero($p['monto']))?></td><td><?=h($p['estado'])?></td></tr><?php endforeach; ?><?php if(!$pagos): ?><tr><td colspan="4">Sin pagos registrados.</td></tr><?php endif; ?></tbody></table>
<?php else: ?>
<h2>Filtros aplicados</h2><p><?=h($d['f']['desde'])?> al <?=h($d['f']['hasta'])?><?php foreach(['nombre'=>'Nombre','rfc'=>'RFC','placa'=>'Placa','folio'=>'Folio','tipo_cliente'=>'Tipo de cliente','operador'=>'ID operador'] as $k=>$label): if($d['f'][$k]!==''): ?> | <?=h($label)?>: <?=h($d['f'][$k])?><?php endif; endforeach; ?></p>
<table class="tabla resumen"><tr><?php foreach(['Ingresos'=>dinero($s['ingresos']),'Registros'=>$s['registros'],'Clientes'=>$s['clientes'],'Descuentos'=>dinero($s['descuentos'])] as $label=>$val): ?><td><?=h($label)?><br><strong><?=h($val)?></strong></td><?php endforeach; ?></tr></table>
<p>Activos: <?=h($s['activos'])?> | Finalizados: <?=h($s['finalizados'])?> | Cancelados: <?=h($s['cancelados'])?></p><p class="nota">Registros por fecha de entrada; ingresos por fecha de pago. Solo pagos realizados.</p>
<?php if($d['truncado']): ?><p class="aviso">Listado limitado a 5,000 registros. Los totales incluyen todos los resultados. Acote el intervalo para consultar el resto.</p><?php endif; ?>
<h2>Estadísticas</h2><table class="tabla"><thead><tr><th>Indicador</th><th>Categoría</th><th>Cantidad</th></tr></thead><tbody><?php foreach(['clientes'=>'Clientes','vehiculos'=>'Vehículos','ocupacion'=>'Ocupación actual global'] as $k=>$label): foreach($d[$k] as $v): ?><tr><td><?=h($label)?></td><td><?=h($v['etiqueta'])?></td><td><?=h($v['cantidad'])?></td></tr><?php endforeach; endforeach; ?></tbody></table>
<h2>Historial de registros</h2><table class="tabla"><thead><tr><th style="width:15%">Folio</th><th style="width:15%">Cliente / RFC</th><th>Placa / espacio</th><th style="width:13%">Entrada</th><th style="width:13%">Salida</th><th>Horas</th><th>Descuento</th><th>Total</th><th>Pago / registro</th></tr></thead><tbody>
<?php foreach($filas as $r): ?><tr><td><?=h($r['folio'])?></td><td><?=h($r['cliente'])?><br><?=h($r['rfc']??'')?></td><td><?=h($r['placa'])?><br><?=h($r['espacio'])?></td><td><?=h($r['entrada'])?></td><td><?=h($r['salida']??'—')?></td><td><?=h($r['horas_cobradas'])?></td><td><?=h(dinero($r['descuento']))?></td><td><?=h(dinero($r['total']))?></td><td><?=h($r['estado_pago'])?><br><?=h($r['estado_registro'])?></td></tr><?php endforeach; ?><?php if(!$filas): ?><tr><td colspan="9">No hay registros para estos filtros.</td></tr><?php endif; ?></tbody></table>
<?php endif; ?></body></html>
<?php
    $html=ob_get_clean();
    $options=new Options(); $options->set('isRemoteEnabled',false); $options->set('isPhpEnabled',false); $options->set('isJavascriptEnabled',false);
    $pdf=new Dompdf($options); $pdf->loadHtml($html,'UTF-8'); $pdf->setPaper('A4',$individual?'portrait':'landscape'); $pdf->render();
    $canvas=$pdf->getCanvas(); $canvas->page_text($canvas->get_width()-110,$canvas->get_height()-17,'Página {PAGE_NUM} / {PAGE_COUNT}',$pdf->getFontMetrics()->getFont('DejaVu Sans'),8,[0.3,0.4,0.5]);
    $pdf->stream(preg_replace('/[^A-Za-z0-9._-]/','_',$nombre),['Attachment'=>true]);
} catch (InvalidArgumentException $e) { http_response_code(400); echo h($e->getMessage()); }
catch (Throwable $e) { error_log($e->getMessage()); http_response_code(500); echo 'No se pudo generar el reporte PDF.'; }
