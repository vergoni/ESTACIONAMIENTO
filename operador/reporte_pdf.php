<?php
declare(strict_types=1);
define('ONI_REPORTE_SOLO_DATOS', true);
require_once __DIR__.'/reportes.php';
try {
    $d = opReporte($pdo, (int)$_SESSION['id_usuario'], $_GET);
} catch (InvalidArgumentException $ex) {
    http_response_code(400); exit('Intervalo de fechas incorrecto.');
} catch (Throwable $ex) {
    error_log($ex->getMessage()); http_response_code(500); exit('No se pudo consultar el reporte.');
}
$autoload = __DIR__.'/../vendor/autoload.php';
if (!is_file($autoload)) { http_response_code(503); exit('Dompdf no esta instalado.'); }
require_once $autoload;
$nombre = h($_SESSION['nombre'] ?? 'Operador');
$periodo = h($d['desde'].' al '.$d['hasta']);
$fecha = h($pdo->query('SELECT NOW()')->fetchColumn());
$filas = '';
foreach ($d['filas'] as $r) {
    $monto = $r['monto'] === null ? '—' : h(dinero($r['monto']));
    $filas .= '<tr><td>'.h($r['fecha']).'</td><td>'.h($r['folio']).'</td><td>'.h($r['placa']).'</td><td>'.h($r['concepto']).'</td><td class="money">'.$monto.'</td></tr>';
}
if ($filas === '') $filas = '<tr><td colspan="5">Sin movimientos en el periodo.</td></tr>';
$aviso = $d['truncado'] ? '<p class="notice">Se incluyen los 5,000 movimientos mas recientes. Los totales abarcan todos los resultados.</p>' : '';
$entradas = h($d['e']); $salidas = h($d['s']);
$total = h(dinero($d['p']['total'])); $extra = h(dinero($d['p']['excedente']));
$html = <<<HTML
<!doctype html><html lang="es"><head><meta charset="utf-8"><style>
@page {margin: 15pt 18pt 28pt;} body {font-family: DejaVu Sans,sans-serif; font-size:8.5pt; color:#111; line-height:1.15;} h1 {font-size:12pt; margin:0 0 3pt; color:#111;} h2 {font-size:10pt; margin:7pt 0 3pt; color:#111;} p {margin:3pt 0;} .marca,.brand {background:white; color:#111; padding:0 0 4pt; border-bottom:1pt solid #555; font-size:10pt; font-weight:bold;} .marca span {color:#111;} .meta {color:#333; margin:4pt 0; line-height:1.2;} table,.tabla,.detail,.stats {width:100%; border-collapse:collapse;} .tabla,.detail {table-layout:fixed;} td,th,.tabla td,.tabla th,.detail td,.detail th {padding:2pt 3pt; border-bottom:.5pt solid #bbb; vertical-align:top; word-wrap:break-word;} th,.tabla th,.detail th {background:#eee; color:#111; text-align:left; font-weight:bold;} .tabla tr:nth-child(even) td,.detail tr:nth-child(even) {background:white;} thead {display:table-header-group;} tr {page-break-inside:avoid;} .resumen td,.stats td {background:white; padding:4pt; border:.5pt solid #bbb; font-size:8pt;} .resumen strong,.stats strong {font-size:11pt; color:#111;} .stats {margin:4pt 0;} .note,.nota,.foot,.notice,.aviso {font-size:7.5pt; color:#333; background:white; padding:0;} .money {text-align:right;} .pie {position:fixed; bottom:-18pt; left:0; right:0; border-top:.5pt solid #aaa; padding-top:3pt; font-size:7pt; color:#333;}
</style></head><body><div class="brand">ONI ESTACIONAMIENTO | OPERACIONES</div><h1>Reporte individual del operador</h1><div class="meta">Operador: {$nombre}<br>Fechas de inicio de turnos: {$periodo}<br>Generado: {$fecha}</div><h2>Resumen del periodo</h2><table class="stats"><tr><td>Entradas<br><strong>{$entradas}</strong></td><td>Salidas<br><strong>{$salidas}</strong></td><td>Recaudación MXN<br><strong>{$total}</strong></td><td>Excedentes incluidos<br><strong>{$extra}</strong></td></tr></table><h2>Movimientos individuales</h2>{$aviso}<table><thead><tr><th>Fecha y hora</th><th>Folio</th><th>Placa</th><th>Movimiento</th><th>Cobro MXN</th></tr></thead><tbody>{$filas}</tbody></table><p class="foot">Pagos simulados. No es un comprobante fiscal. Solo operaciones de los turnos propios del operador.</p></body></html>
HTML;
try {
    $options = new \Dompdf\Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isPhpEnabled', false);
    $pdf = new \Dompdf\Dompdf($options);
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->setPaper('A4', 'portrait');
    $pdf->render();
    $canvas = $pdf->getCanvas();
    $canvas->page_text(36, $canvas->get_height()-17, 'ONI ESTACIONAMIENTO | Página {PAGE_NUM} de {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.3,0.35,0.4]);
    header('Cache-Control: private, no-store');
    $pdf->stream('ONI_PARK_operador_'.$d['desde'].'_'.$d['hasta'].'.pdf', ['Attachment'=>true]);
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    if (!headers_sent()) http_response_code(500);
    exit('No se pudo generar el PDF.');
}
