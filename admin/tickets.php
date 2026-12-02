<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
verificarRol('Administrador');
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../modules/ticket_service.php';
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
if (empty($_SESSION['csrf_tickets'])) $_SESSION['csrf_tickets']=bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['csrf_tickets'], (string)($_POST['csrf']??''))) { http_response_code(403); exit('Solicitud invalida.'); }
    try {
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (($_POST['accion']??'')!=='sincronizar' || !$id) throw new RuntimeException('Solicitud invalida.');
        oniSincronizarTicket($pdo,$id);
        $_SESSION['ticket_aviso']=['success','Ticket sincronizado correctamente.'];
    } catch(Throwable $e) { error_log($e->getMessage()); $_SESSION['ticket_aviso']=['danger','No se pudo sincronizar el ticket.']; }
    header('Location: tickets.php'); exit;
}
if (isset($_GET['archivo'])) {
    $t=oniConsultarTicket($pdo,(string)($_GET['codigo']??''));
    if (!$t) { http_response_code(404); exit('Ticket no encontrado.'); }
    header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
    if ($_GET['archivo']==='xml') {
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ticket-'.(int)$t['id_ticket'].'.xml"');
        echo $t['cadena_xml']; exit;
    }
    if ($_GET['archivo']==='qr') {
        try { $svg=oniTicketQrSvg($t['codigo_validacion']); header('Content-Type: image/svg+xml'); header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'"); echo $svg; }
        catch(Throwable $e) { error_log($e->getMessage()); http_response_code(503); echo 'QR no disponible.'; }
        exit;
    }
    http_response_code(400); exit;
}
$filas=$pdo->query('SELECT r.id_registro,r.folio,r.entrada,r.salida,r.total,r.estado_pago,r.estado_registro,v.placa,c.tipo_cliente,e.numero,t.id_ticket,t.codigo_validacion,t.estado AS estado_ticket,t.fecha_generacion FROM registros r JOIN vehiculos v ON v.id_vehiculo=r.id_vehiculo JOIN clientes c ON c.id_cliente=v.id_cliente JOIN espacios e ON e.id_espacio=r.id_espacio LEFT JOIN tickets t ON t.id_registro=r.id_registro ORDER BY r.id_registro DESC')->fetchAll();
$stats=['Valido'=>0,'Utilizado'=>0,'Cancelado'=>0,'Sin ticket'=>0];
foreach($filas as $r) $stats[$r['estado_ticket']??'Sin ticket']++;
$aviso=$_SESSION['ticket_aviso']??null; unset($_SESSION['ticket_aviso']);
?>
<!doctype html><html lang="es" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tickets | ONI ESTACIONAMIENTO</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="../assets/css/dashboard.css" rel="stylesheet"><link href="../assets/css/tickets.css?v=compact2" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/oni-noir.css?v=31">
</head><body>
<?php require __DIR__.'/../includes/sidebar.php'; ?><main class="main-content"><?php require __DIR__.'/../includes/header.php'; ?><div class="dashboard-content">
<section class="welcome-section"><span class="section-tag">COMPROBANTES DIGITALES</span><h1>Tickets, XML y QR</h1><p>Consulta y sincroniza los comprobantes de estacionamiento.</p></section>
<?php if($aviso): ?><div class="alert alert-<?=h($aviso[0])?>"><?=h($aviso[1])?></div><?php endif; ?>
<div class="row g-3 mb-4"><?php foreach(['Valido'=>['Validos','green','qr-code'],'Utilizado'=>['Utilizados','blue','check-circle'],'Cancelado'=>['Cancelados','purple','x-circle'],'Sin ticket'=>['Sin generar','yellow','clock']] as $k=>$a): ?><div class="col-6 col-xl-3"><div class="stat-card <?=h($a[1])?>"><i class="bi bi-<?=h($a[2])?>"></i><p><?=h($a[0])?></p><h2><?=$stats[$k]?></h2></div></div><?php endforeach; ?></div>
<section class="panel"><div class="panel-heading"><h2>Historial de comprobantes</h2></div><div class="row g-2 mb-3"><div class="col-md-8"><input id="buscarTicket" class="form-control" placeholder="Buscar folio o placa" aria-label="Buscar ticket"></div><div class="col-md-4"><select id="filtroTicket" class="form-select" aria-label="Estado"><option value="">Todos los estados</option><?php foreach($stats as $k=>$n): ?><option><?=h($k)?></option><?php endforeach; ?></select></div></div>
<div class="table-responsive"><table class="table table-dark table-hover tabla-tickets"><thead><tr><th>Folio</th><th>Placa</th><th>Espacio</th><th>Entrada</th><th>Total</th><th>Pago</th><th>Ticket</th><th>Acciones</th></tr></thead><tbody id="listaTickets">
<?php foreach($filas as $r): $codigo=$r['codigo_validacion']; $estado=$r['estado_ticket']??'Sin ticket'; ?><tr data-estado="<?=h($estado)?>" data-busqueda="<?=h($r['folio'].' '.$r['placa'])?>"><td><?=h($r['folio'])?></td><td><?=h($r['placa'])?></td><td><?=h($r['numero'])?></td><td><?=h($r['entrada'])?></td><td>$<?=number_format((float)$r['total'],2)?></td><td><?=h($r['estado_pago'])?></td><td><?=h($estado)?></td><td><div class="d-flex flex-wrap gap-1">
<form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_tickets'])?>"><input type="hidden" name="accion" value="sincronizar"><input type="hidden" name="id" value="<?=h($r['id_registro'])?>"><button class="btn btn-sm btn-outline-primary" title="Sincronizar ticket"><i class="bi bi-arrow-repeat"></i> <?= $codigo?'Actualizar':'Generar' ?></button></form>
<?php if($codigo): ?><a class="btn btn-sm btn-outline-success" href="?archivo=xml&amp;codigo=<?=h($codigo)?>" title="Descargar XML">XML</a><button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalTicket" data-ticket="<?=h(json_encode($r,JSON_INVALID_UTF8_SUBSTITUTE))?>" title="Ver ticket"><i class="bi bi-qr-code"></i></button><a class="btn btn-sm btn-outline-secondary" href="<?=h(oniTicketUrl($codigo))?>" target="_blank" rel="noopener" title="Validar ticket"><i class="bi bi-box-arrow-up-right"></i></a><?php endif; ?></div></td></tr><?php endforeach; ?>
<tr id="sinTickets" <?=count($filas)?'hidden':''?>><td colspan="8" class="text-center">No hay comprobantes.</td></tr></tbody></table></div></section><footer class="dashboard-footer">ONI ESTACIONAMIENTO &copy; 2026 | Comprobantes digitales</footer></div></main>
<div class="modal fade" id="modalTicket" tabindex="-1" aria-labelledby="tituloTicket" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content modal-oni"><div class="modal-header"><h5 class="modal-title" id="tituloTicket">Ticket digital</h5><button class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><article id="ticketImprimible" class="ticket-imprimible"><h2>ONI ESTACIONAMIENTO</h2><p>Comprobante de estacionamiento</p><dl id="detalleTicket" class="row"></dl><img id="imagenQrTicket" alt="Codigo QR del ticket" width="180" height="180" hidden><p id="avisoQrTicket" class="small" hidden>QR no disponible. Verifica la biblioteca local.</p></article></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button><button class="btn btn-primary" id="imprimirTicket" type="button"><i class="bi bi-printer"></i> Imprimir</button></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/tickets.js?v=compact2"></script><script src="../assets/js/oni-dust.js?v=31" defer></script></body></html>
