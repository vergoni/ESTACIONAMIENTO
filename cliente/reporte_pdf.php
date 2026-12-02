<?php
declare(strict_types=1);
define('CLIENTE_HISTORIAL_SOLO_DATOS', true);
require_once __DIR__.'/historial.php';
header('Cache-Control: no-store, private');
try {
    $f=[];
    foreach(['desde','hasta','placa','estado'] as $k){
        $v=$_GET[$k]??'';
        if(!is_string($v)) throw new InvalidArgumentException('Filtro invalido.');
        $f[$k]=trim($v);
    }
    $data=historialCliente($pdo,$f);
    require_once __DIR__.'/../vendor/autoload.php';
    $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $m=static fn($v)=>'$'.number_format((float)$v,2);
    $s=$data['stats']; $c=$data['cliente'];
    $html='<!doctype html><html lang="es"><head><meta charset="utf-8"><style>
@page {margin: 15pt 18pt 28pt;} body {font-family: DejaVu Sans,sans-serif; font-size:8.5pt; color:#111; line-height:1.15;} h1 {font-size:12pt; margin:0 0 3pt; color:#111;} h2 {font-size:10pt; margin:7pt 0 3pt; color:#111;} p {margin:3pt 0;} .marca,.brand {background:white; color:#111; padding:0 0 4pt; border-bottom:1pt solid #555; font-size:10pt; font-weight:bold;} .marca span {color:#111;} .meta {color:#333; margin:4pt 0; line-height:1.2;} table,.tabla,.detail,.stats {width:100%; border-collapse:collapse;} .tabla,.detail {table-layout:fixed;} td,th,.tabla td,.tabla th,.detail td,.detail th {padding:2pt 3pt; border-bottom:.5pt solid #bbb; vertical-align:top; word-wrap:break-word;} th,.tabla th,.detail th {background:#eee; color:#111; text-align:left; font-weight:bold;} .tabla tr:nth-child(even) td,.detail tr:nth-child(even) {background:white;} thead {display:table-header-group;} tr {page-break-inside:avoid;} .resumen td,.stats td {background:white; padding:4pt; border:.5pt solid #bbb; font-size:8pt;} .resumen strong,.stats strong {font-size:11pt; color:#111;} .stats {margin:4pt 0;} .note,.nota,.foot,.notice,.aviso {font-size:7.5pt; color:#333; background:white; padding:0;} .money {text-align:right;} .pie {position:fixed; bottom:-18pt; left:0; right:0; border-top:.5pt solid #aaa; padding-top:3pt; font-size:7pt; color:#333;}
</style></head><body><div class="brand"><h1>ONI ESTACIONAMIENTO</h1>ESTACIONAMIENTO | REPORTE PERSONAL</div><h2>Mi historial de estacionamiento</h2>';
    $html.='<p>Cliente: '.$h($c['nombre']??'Cliente'). ' | ID: '.$h($c['id_cliente']).'</p>';
    $html.='<p>Entrada desde: '.$h($f['desde']?:'Sin límite').' | Hasta: '.$h($f['hasta']?:'Sin límite').' | Placa: '.$h($f['placa']?:'Todas').' | Estado: '.$h($f['estado']?:'Todos').'</p>';
    $html.='<p>Generado: '.$h(date('Y-m-d H:i:s')).'</p><table class="stats"><tr>';
    foreach(['Estancias'=>$s['cantidad'],'Descuentos'=>$m($s['descuento']),'Excedentes'=>$m($s['excedente']),'Importe registrado'=>$m($s['total'])] as $label=>$value) $html.='<td>'.$h($label).'<br><strong>'.$h($value).'</strong></td>';
    $html.='</tr></table><p class="note">Importes registrados, no necesariamente pagados. Los totales monetarios excluyen cancelaciones. Pagos simulados; no es comprobante fiscal.</p>';
    if($s['cantidad']>5000) $html.='<p>Se incluyen los 5000 registros más recientes. Los totales incluyen todo el intervalo.</p>';
    $html.='<table class="detail"><thead><tr>';
    foreach(['Folio','Placa','Espacio','Entrada','Salida','H. contratadas','H. cobradas','Descuento','Excedente','Total','Pago','Estado'] as $label) $html.='<th>'.$h($label).'</th>';
    $html.='</tr></thead><tbody>';
    foreach($data['rows'] as $r){
        $html.='<tr>';
        foreach(['folio','placa','numero','entrada','salida','horas_contratadas','horas_cobradas'] as $k) $html.='<td>'.$h($r[$k]??'—').'</td>';
        foreach(['descuento','excedente','total'] as $k) $html.='<td>'.$h($m($r[$k])).'</td>';
        foreach(['estado_pago','estado_registro'] as $k) $html.='<td>'.$h($r[$k]).'</td>';
        $html.='</tr>';
    }
    if(!$data['rows']) $html.='<tr><td colspan="12">No hay estancias para estos filtros.</td></tr>';
    $html.='</tbody></table></body></html>';
    $options=new \Dompdf\Options();
    $options->set('isRemoteEnabled',false);
    $options->set('isPhpEnabled',false);
    $pdf=new \Dompdf\Dompdf($options);
    $pdf->loadHtml($html,'UTF-8');
    $pdf->setPaper('A4','landscape');
    $pdf->render();
    $canvas=$pdf->getCanvas();
    $font=$pdf->getFontMetrics()->getFont('DejaVu Sans','normal');
    $canvas->page_text(28,$canvas->get_height()-17,'ONI ESTACIONAMIENTO | Página {PAGE_NUM} de {PAGE_COUNT}',$font,8,[0.28,0.34,0.41]);
    $pdf->stream('ONI-PARK-historial-'.date('Ymd-His').'.pdf',['Attachment'=>true]);
    exit;
} catch(InvalidArgumentException $e){
    http_response_code(400); header('Content-Type: text/plain; charset=UTF-8'); echo 'Filtros inválidos.';
} catch(Throwable $e){
    error_log('ONI reporte cliente: '.$e->getMessage());
    http_response_code(500); header('Content-Type: text/plain; charset=UTF-8'); echo 'No fue posible generar el reporte.';
}
