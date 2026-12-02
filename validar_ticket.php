<?php
declare(strict_types=1);
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/modules/ticket_service.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
function vtH($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$codigo = $_POST['codigo'] ?? $_GET['codigo'] ?? '';
$codigo = is_string($codigo) ? strtolower(trim($codigo)) : '';
$ticket = null; $mensaje = ''; $clase = 'error';
try {
    $ticket = oniConsultarTicket($pdo,$codigo);
    if (!$ticket && $codigo !== '') { http_response_code(404); $mensaje='No se encontro el comprobante.'; }
    if ($_SERVER['REQUEST_METHOD']==='POST' && $ticket) {
        $f=$_FILES['xml']??null;
        if (!is_array($f) || ($f['error']??null)!==UPLOAD_ERR_OK || !is_string($f['tmp_name']??null) || !is_uploaded_file($f['tmp_name']) || ($f['size']??0)>65536) {
            $mensaje='Selecciona un archivo XML de hasta 64 KB.';
        } else {
            $xml=file_get_contents($f['tmp_name'],false,null,0,65537);
            if ($ticket['estado']==='Cancelado') $mensaje='El comprobante esta cancelado.';
            elseif ($xml!==false && oniValidarXml($pdo,$codigo,$xml)) { $mensaje='El XML coincide exactamente con la version vigente en MySQL.'; $clase='ok'; }
            else $mensaje='El XML no coincide con la version vigente. Puede haber sido modificado o actualizado.';
        }
    }
} catch (Throwable $e) { error_log('ONI ESTACIONAMIENTO validar ticket: '.$e->getMessage()); http_response_code(500); $ticket=null; $mensaje='No se pudo consultar el comprobante. Intenta nuevamente.'; }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ONI ESTACIONAMIENTO | Validar ticket</title><style>
*{box-sizing:border-box}body{margin:0;background:#080d17;color:#e2e8f0;font:16px system-ui,sans-serif;min-height:100vh;padding:28px 16px}main{max-width:560px;margin:auto}header{text-align:center;margin-bottom:24px}h1{font-size:32px;margin:0}h1 span{color:#38bdf8}h2{font-size:20px;margin:0 0 16px}p,small{color:#94a3b8;line-height:1.5}.panel{background:#101827;border:1px solid #233149;border-radius:16px;padding:22px;margin-bottom:16px}label{display:block;margin:12px 0 8px}input{width:100%;background:#080d17;color:#e2e8f0;border:1px solid #334155;border-radius:8px;padding:12px;font:inherit}button{width:100%;margin-top:14px;background:#38bdf8;color:#082032;border:0;border-radius:8px;padding:12px;font:inherit;font-weight:700;cursor:pointer}button:focus-visible,input:focus-visible{outline:2px solid #7dd3fc;outline-offset:3px}dl{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:20px 0}dt{color:#94a3b8}dd{margin:0;text-align:right;overflow-wrap:anywhere}.estado{display:inline-block;padding:7px 12px;border-radius:8px;background:#17334a;color:#7dd3fc;font-weight:700}.ok{color:#86efac;background:#123326}.error{color:#fca5a5;background:#391e29}.aviso{padding:14px;border-radius:8px;margin:16px 0;line-height:1.5}footer{text-align:center;font-size:13px;color:#94a3b8}
</style></head><body><main><header><h1>ONI <span>ESTACIONAMIENTO</span></h1><p>Validaci&oacute;n de comprobantes digitales</p></header>
<?php if ($mensaje!==''): ?><div class="aviso <?=vtH($clase)?>" role="status"><?=vtH($mensaje)?></div><?php endif; ?>
<?php if ($ticket): ?>
<section class="panel"><h2>Comprobante registrado</h2><span class="estado <?= $ticket['estado']==='Cancelado'?'error':($ticket['estado']==='Valido'?'ok':'') ?>"><?=vtH($ticket['estado']==='Valido'?'Válido':$ticket['estado'])?></span>
<dl><dt>Folio</dt><dd><?=vtH($ticket['folio'])?></dd><dt>Entrada</dt><dd><?=vtH($ticket['entrada'])?></dd><dt>Salida</dt><dd><?=vtH($ticket['salida']??'Sin salida')?></dd><dt>Estado del pago</dt><dd><?=vtH($ticket['estado_pago'])?></dd><dt>Total registrado</dt><dd><strong>$<?=vtH(number_format((float)$ticket['total'],2))?> MXN</strong></dd></dl><small>Pago simulado. La consulta no autoriza por si sola la salida del vehiculo.</small></section>
<?php if ($ticket['estado']!=='Cancelado'): ?><section class="panel"><h2>Verificar archivo XML</h2><p>Selecciona el XML original descargado de ONI ESTACIONAMIENTO. Se comparara con la version vigente.</p><form method="post" enctype="multipart/form-data" action="validar_ticket.php"><input type="hidden" name="codigo" value="<?=vtH($codigo)?>"><label for="xml">Archivo XML (maximo 64 KB)</label><input type="file" id="xml" name="xml" accept=".xml,application/xml,text/xml" required><button type="submit">Validar XML</button></form><p><small>Esta comprobacion no constituye una firma digital ni una certificacion fiscal.</small></p></section><?php endif; ?>
<?php else: ?><section class="panel"><h2>Consultar ticket</h2><form method="get" action="validar_ticket.php"><label for="codigo">Codigo de validacion</label><input id="codigo" name="codigo" maxlength="64" minlength="64" pattern="[a-fA-F0-9]{64}" required autocomplete="off" value="<?=vtH(substr($codigo,0,64))?>"><button>Consultar comprobante</button></form></section><?php endif; ?>
<footer>ONI ESTACIONAMIENTO | Sistema de estacionamiento</footer></main></body></html>
