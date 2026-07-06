<?php
require_once '../includes/auth.php';
require_role(['Administrador', 'Agente', 'Liquidador']);
require_once '../config/conexion.php';
require_once '../includes/pdf_simple.php';
require_once '../includes/excel_simple.php';

function reporte_rows(PDO $conexion, string $inicio, string $fin): array
{
    $stmt = $conexion->prepare('SELECT s.id,s.fecha_siniestro,s.monto_reclamado,s.estado,p.numero_poliza,t.nombre tipo_seguro,COALESCE(l.monto_aprobado,0) monto_aprobado FROM siniestros s JOIN polizas p ON s.poliza_id=p.id JOIN tipos_seguro t ON p.tipo_seguro_id=t.id LEFT JOIN liquidaciones l ON l.siniestro_id=s.id WHERE s.fecha_siniestro BETWEEN :i AND :f ORDER BY s.fecha_siniestro');
    $stmt->execute([':i'=>$inicio, ':f'=>$fin]);
    return $stmt->fetchAll();
}

$inicio = $_REQUEST['inicio'] ?? date('Y-m-01');
$fin = $_REQUEST['fin'] ?? date('Y-m-d');
$accion = $_REQUEST['accion'] ?? '';

if ($accion === 'excel' || $accion === 'pdf') {
    $rows = reporte_rows($conexion, $inicio, $fin);
    if ($accion === 'excel') {
        enviar_csv_excel('reporte_siniestros_' . $inicio . '_' . $fin . '.csv', ['ID','Poliza','Tipo','Fecha','Reclamado','Estado','Aprobado'], array_map(fn($r) => [$r['id'],$r['numero_poliza'],$r['tipo_seguro'],$r['fecha_siniestro'],$r['monto_reclamado'],$r['estado'],$r['monto_aprobado']], $rows));
    }
    $total = array_sum(array_map(fn($r) => (float) $r['monto_aprobado'], $rows));
    $pdf = new PdfSimple();
    $pdf->title('Reporte de Siniestros');
    $pdf->paragraph('Periodo', $inicio . ' al ' . $fin);
    $pdf->paragraph('Generado', date('Y-m-d H:i'));
    $pdf->spacer();
    $pdfRows = [];
    foreach ($rows as $r) $pdfRows[] = ['#'.$r['id'],$r['numero_poliza'],$r['fecha_siniestro'],'$'.number_format((float)$r['monto_reclamado'],2),$r['estado'],'$'.number_format((float)$r['monto_aprobado'],2)];
    $pdf->table(['ID','Poliza','Fecha','Reclamado','Estado','Aprobado'], $pdfRows);
    $pdf->spacer();
    $pdf->paragraph('Total de montos liquidados', '$' . number_format($total, 2));
    $pdf->output('reporte_siniestros_' . $inicio . '_' . $fin . '.pdf');
}

require_once '../includes/header.php';
require_once __DIR__ . '/_helpers.php';
$mensaje = ''; 
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'correo') {
    $correo = trim($_POST['correo'] ?? '');
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'Seleccione o escriba un correo valido.';
    } else {
        $rows = reporte_rows($conexion, $inicio, $fin);
        $total = array_sum(array_map(fn($r) => (float) $r['monto_aprobado'], $rows));
        $body = "Reporte de siniestros $inicio al $fin\n\n";
        foreach ($rows as $r) $body .= "#{$r['id']} | {$r['numero_poliza']} | {$r['tipo_seguro']} | {$r['fecha_siniestro']} | {$r['estado']} | Reclamado {$r['monto_reclamado']} | Aprobado {$r['monto_aprobado']}\n";
        $body .= "\nTotal liquidado: " . number_format($total, 2);
        $ok = @mail($correo, 'Reporte de siniestros', $body, "From: Sistema Aseguradora <no-responder@aseguradora.local>");
        if ($ok) $mensaje = 'Reporte enviado por correo.'; 
        else { 
            $dir = dirname(__DIR__) . '/uploads/correos'; 
            if (!is_dir($dir)) mkdir($dir, 0775, true); 
            $archivo = $dir . '/correo_reporte_' . date('Ymd_His') . '.txt'; 
            file_put_contents($archivo, "PARA: $correo\nASUNTO: Reporte de siniestros\n\n" . $body); 
            $mensaje = 'El correo quedo guardado localmente en uploads/correos'; }
    }
}
$rows = reporte_rows($conexion, $inicio, $fin);
$total = array_sum(array_map(fn($r) => (float) $r['monto_aprobado'], $rows));
$usuarios = $conexion->query('SELECT email,nombre,apellido FROM usuarios ORDER BY nombre')->fetchAll();
$anio = date('Y');
$grafica = $conexion->query("SELECT t.nombre tipo,COUNT(*) total FROM siniestros s JOIN polizas p ON s.poliza_id=p.id JOIN tipos_seguro t ON p.tipo_seguro_id=t.id WHERE YEAR(s.fecha_siniestro)=$anio GROUP BY t.id,t.nombre ORDER BY total DESC")->fetchAll();
$maxGrafica = max(1, ...array_map(fn($g)=>(int)$g['total'], $grafica ?: [['total'=>1]]));
?>
<h2>Reportes</h2>
<p class="text-muted">Genera reportes en PDF, Excel, correo y grafica anual.</p>
<?php if ($mensaje): ?>
    <div class="alert alert-info">
        <?php echo e($mensaje); ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>
<form method="GET" class="card border-0 shadow-sm mb-4">
    <div class="card-body row g-3">
        <div class="col-md-3">
            <label>Inicio</label>
            <input type="date" name="inicio" class="form-control" value="<?php echo e($inicio); ?>">
        </div>
        <div class="col-md-3">
            <label>Fin</label>
            <input type="date" name="fin" class="form-control" value="<?php echo e($fin); ?>">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button name="accion" value="pdf" class="btn btn-danger w-100">Generar PDF</button>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button name="accion" value="excel" class="btn btn-success w-100">Generar Excel</button>
        </div>
    </div>
</form>
<form method="POST" class="card border-0 shadow-sm mb-4">
    <div class="card-body row g-3"><input type="hidden" name="accion" value="correo">
    <div class="col-md-2">
        <label>Inicio</label>
        <input type="date" name="inicio" class="form-control" value="<?php echo e($inicio); ?>">
    </div><div class="col-md-2">
        <label>Fin</label>
        <input type="date" name="fin" class="form-control" value="<?php echo e($fin); ?>">
    </div>
    <div class="col-md-6">
        <label>Enviar a usuario</label>
        <select name="correo" class="form-select"><?php foreach ($usuarios as $u): ?>
            <option value="<?php echo e($u['email']); ?>"><?php echo e(trim($u['nombre'].' '.$u['apellido']).' - '.$u['email']); ?>
        </option><?php endforeach; ?>
    </select>
</div>
<div class="col-md-2 d-flex align-items-end">
    <button class="btn btn-primary w-100">Enviar correo</button>
</div>
</div>
</form>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5>Siniestros por tipo de seguro en <?php echo $anio; ?>
    </h5>
    <?php if (!$grafica): ?>
        <p class="text-muted">Sin datos para graficar.</p>
        <?php endif; ?>
        <?php foreach ($grafica as $g): $w = (int) round(((int)$g['total'] / $maxGrafica) * 100); ?>
        <div class="mb-2"><div class="d-flex justify-content-between"><span>
            <?php echo e($g['tipo']); ?></span>
        <b>
            <?php echo (int)$g['total']; ?>
        </b>
    </div>
    <div class="progress" style="height:24px"><div class="progress-bar bg-info" style="width: <?php echo $w; ?>%"></div>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<div class="card border-0 shadow-sm">
    <table class="table mb-0">
        <thead class="table-dark"><tr>
            <th>ID</th>
            <th>Poliza</th>
            <th>Fecha</th>
            <th>Reclamado</th>
            <th>Estado</th>
            <th>Aprobado</th>
        </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?php echo $r['id']; ?></td>
                <td><?php echo e($r['numero_poliza']); ?></td>
                <td><?php echo e($r['fecha_siniestro']); ?></td>
                <td><?php echo money($r['monto_reclamado']); ?></td>
                <td><?php echo e($r['estado']); ?></td>
                <td><?php echo money($r['monto_aprobado']); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="table-light fw-bold">
                <td colspan="5">Total liquidado</td>
                <td><?php echo money($total); ?></td>
            </tr>
        </tbody>
    </table>
</div>
<?php require_once '../includes/footer.php'; ?>