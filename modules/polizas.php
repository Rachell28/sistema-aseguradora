<?php
require_once '../includes/auth.php';
require_module_role();
require_once '../config/conexion.php';
require_once '../includes/pdf_simple.php';
require_once '../includes/excel_simple.php';
require_once __DIR__ . '/_helpers.php';

$msg = $_GET['msg'] ?? '';
$error = '';
$rol = current_user_role();
$esAdmin = $rol === 'Administrador';
$puedeCrear = in_array($rol, ['Administrador', 'Agente'], true);

function numero_poliza(PDO $c): string
{
    $p = 'POL-' . date('Ymd') . '-';
    $s = $c->prepare('SELECT COUNT(*) FROM polizas WHERE numero_poliza LIKE :p');
    $s->execute([':p' => $p . '%']);
    return $p . str_pad((string) ((int) $s->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
}
// para evetar duplicados de polizas activas del mismo tipo para un asegurado
function existe_poliza_activa(PDO $c, int $aseguradoId, int $tipoId, ?int $ignorarId = null): bool
{
    $sql = "SELECT COUNT(*) FROM polizas WHERE asegurado_id=:a AND tipo_seguro_id=:t AND estado='activa'";
    $params = [':a'=>$aseguradoId, ':t'=>$tipoId];
    if ($ignorarId) {
        $sql .= ' AND id<>:id';
        $params[':id'] = $ignorarId;
    }
    $s = $c->prepare($sql);
    $s->execute($params);
    return (int) $s->fetchColumn() > 0;
}

if (($_GET['accion'] ?? '') === 'exportar_activas') {
    $rows = $conexion->query("SELECT p.numero_poliza,CONCAT(a.nombre,' ',a.apellido) asegurado,t.nombre tipo,p.fecha_vencimiento,p.suma_asegurada FROM polizas p JOIN asegurados a ON p.asegurado_id=a.id JOIN tipos_seguro t ON p.tipo_seguro_id=t.id WHERE p.estado='activa' ORDER BY p.fecha_vencimiento")->fetchAll();
    enviar_csv_excel('polizas_activas.csv', ['Numero de poliza','Asegurado','Tipo de seguro','Fecha de vencimiento','Suma asegurada'], array_map(fn($r) => [$r['numero_poliza'],$r['asegurado'],$r['tipo'],$r['fecha_vencimiento'],$r['suma_asegurada']], $rows));
}

if (($_GET['accion'] ?? '') === 'certificado' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $conexion->prepare('SELECT p.*,a.cedula,a.nombre,a.apellido,a.email,a.telefono,t.nombre tipo_nombre,t.coberturas FROM polizas p JOIN asegurados a ON p.asegurado_id=a.id JOIN tipos_seguro t ON p.tipo_seguro_id=t.id WHERE p.id=:id');
    $stmt->execute([':id'=>$id]);
    $p = $stmt->fetch();
    if (!$p) { 
    http_response_code(404); exit('Poliza no encontrada'); }
    $pdf = new PdfSimple();
    $pdf->logo(dirname(__DIR__) . '/public/img/logo_purple_door.jpeg');
    $pdf->title('Violeta Company S.A.');
    $pdf->subtitle('Certificado individual de poliza');
    $pdf->spacer();
    $pdf->paragraph('Fecha de emision', date('Y-m-d'));
    $pdf->paragraph('Numero de poliza', $p['numero_poliza']);
    $pdf->spacer();
    $pdf->subtitle('Datos del asegurado');
    $pdf->paragraph('Nombre', $p['nombre'] . ' ' . $p['apellido']);
    $pdf->paragraph('Cedula', $p['cedula']);
    $pdf->paragraph('Email', $p['email']);
    $pdf->paragraph('Telefono', $p['telefono']);
    $pdf->spacer();
    $pdf->subtitle('Datos de la poliza');
    $pdf->paragraph('Tipo de seguro', $p['tipo_nombre']);
    $pdf->paragraph('Inicio', $p['fecha_inicio']);
    $pdf->paragraph('Vencimiento', $p['fecha_vencimiento']);
    $pdf->paragraph('Suma asegurada', '$' . number_format((float) $p['suma_asegurada'], 2));
    $pdf->paragraph('Prima mensual', '$' . number_format((float) $p['prima_mensual'], 2));
    $pdf->paragraph('Estado', $p['estado']);
    $pdf->spacer();
    $pdf->subtitle('Coberturas incluidas');
    foreach (preg_split('/[,;\n]+/', (string) $p['coberturas']) as $cob) {
        $cob = trim($cob);
        if ($cob !== '') $pdf->line('- ' . $cob);
    }
    $pdf->output('certificado_' . $p['numero_poliza'] . '.pdf');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($accion === 'crear' && $puedeCrear) {
        $d = [
            'asegurado_id' => filter_var($_POST['asegurado_id'] ?? null, FILTER_VALIDATE_INT),
            'tipo_seguro_id' => filter_var($_POST['tipo_seguro_id'] ?? null, FILTER_VALIDATE_INT),
            'fecha_inicio' => trim($_POST['fecha_inicio'] ?? ''),
            'suma_asegurada' => filter_var($_POST['suma_asegurada'] ?? 0, FILTER_VALIDATE_FLOAT),
            'prima_mensual' => filter_var($_POST['prima_mensual'] ?? 0, FILTER_VALIDATE_FLOAT),
            'estado' => $_POST['estado'] ?? 'activa',
        ];
        if (!$d['asegurado_id'] || !$d['tipo_seguro_id'] || $d['fecha_inicio'] === '' || $d['suma_asegurada'] === false || $d['prima_mensual'] === false) {
            $error = 'Complete los campos.';
        } elseif ($d['estado'] === 'activa' && existe_poliza_activa($conexion, (int)$d['asegurado_id'], (int)$d['tipo_seguro_id'])) {
            $error = 'No se puede registrar: este asegurado ya tiene una poliza activa del mismo tipo de seguro.';
        } else {
            try {
                $d['numero_poliza'] = numero_poliza($conexion);
                $d['fecha_vencimiento'] = date('Y-m-d', strtotime($d['fecha_inicio'] . ' +1 year'));
                $stmt = $conexion->prepare('INSERT INTO polizas (numero_poliza,asegurado_id,tipo_seguro_id,fecha_inicio,fecha_vencimiento,suma_asegurada,prima_mensual,estado) VALUES (:numero_poliza,:asegurado_id,:tipo_seguro_id,:fecha_inicio,:fecha_vencimiento,:suma_asegurada,:prima_mensual,:estado)');
                $stmt->execute($d);
                header('Location: polizas.php?msg=creada'); exit();
            } catch (PDOException $e) { $error = 'No se pudo crear la poliza.'; }
        }
    } elseif ($accion === 'editar') {
        if (!$esAdmin) {
            $error = 'Solo el Administrador puede editar una poliza si hubo un error al registrarla.';
        } else {
            $d = [
                'id' => $id,
                'asegurado_id' => filter_var($_POST['asegurado_id'] ?? null, FILTER_VALIDATE_INT),
                'tipo_seguro_id' => filter_var($_POST['tipo_seguro_id'] ?? null, FILTER_VALIDATE_INT),
                'fecha_inicio' => trim($_POST['fecha_inicio'] ?? ''),
                'suma_asegurada' => filter_var($_POST['suma_asegurada'] ?? 0, FILTER_VALIDATE_FLOAT),
                'prima_mensual' => filter_var($_POST['prima_mensual'] ?? 0, FILTER_VALIDATE_FLOAT),
                'estado' => $_POST['estado'] ?? 'activa',
            ];
            if (!$d['id'] || !$d['asegurado_id'] || !$d['tipo_seguro_id'] || $d['fecha_inicio'] === '' || $d['suma_asegurada'] === false || $d['prima_mensual'] === false) {
                $error = 'Complete los campos.';
            } elseif ($d['estado'] === 'activa' && existe_poliza_activa($conexion, (int)$d['asegurado_id'], (int)$d['tipo_seguro_id'], (int)$d['id'])) {
                $error = 'No se puede actualizar: ya existe otra poliza activa de ese tipo para el asegurado.';
            } else {
                try {
                    $d['fecha_vencimiento'] = date('Y-m-d', strtotime($d['fecha_inicio'] . ' +1 year'));
                    $stmt = $conexion->prepare('UPDATE polizas SET asegurado_id=:asegurado_id,tipo_seguro_id=:tipo_seguro_id,fecha_inicio=:fecha_inicio,fecha_vencimiento=:fecha_vencimiento,suma_asegurada=:suma_asegurada,prima_mensual=:prima_mensual,estado=:estado WHERE id=:id');
                    $stmt->execute($d);
                    header('Location: polizas.php?msg=actualizada'); exit();
                } catch (PDOException $e) { $error = 'No se pudo actualizar la poliza.'; }
            }
        }
    } elseif ($accion === 'eliminar' && $esAdmin && $id) {
        try {
            $stmt = $conexion->prepare('DELETE FROM polizas WHERE id=:id');
            $stmt->execute([':id' => $id]);
            header('Location: polizas.php?msg=eliminada'); exit();
        } catch (PDOException $e) { $error = 'No se puede eliminar porque tiene siniestros.'; }
    }
}

require_once '../includes/header.php';
$asegurados = $conexion->query('SELECT id,cedula,nombre,apellido FROM asegurados ORDER BY nombre')->fetchAll();
$tipos = $conexion->query('SELECT id,nombre,prima_mensual_base FROM tipos_seguro WHERE activo=1 ORDER BY nombre')->fetchAll();
$polizas = $conexion->query('SELECT p.*,a.nombre asegurado_nombre,a.apellido asegurado_apellido,t.nombre tipo_nombre FROM polizas p JOIN asegurados a ON p.asegurado_id=a.id JOIN tipos_seguro t ON p.tipo_seguro_id=t.id ORDER BY p.id DESC')->fetchAll();
?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <h2>Polizas</h2>
        <p class="text-muted">La fecha de vencimiento se calcula a 1 anio. No se permite duplicar polizas activas del mismo tipo.</p>
    </div>
    <div>
        <a class="btn btn-success me-2" href="polizas.php?accion=exportar_activas">Exportar activas</a>
        <?php if ($puedeCrear): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crear">Nueva</button>
            <?php endif; ?></div>
        </div>
<?php if ($msg): ?>
    <div class="alert alert-success">Operacion realizada correctamente.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php echo e($error); ?>
        </div>
        <?php endif; ?>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Numero</th>
                    <th>Asegurado</th>
                    <th>Tipo</th>
                    <th>Inicio</th>
                    <th>Vence</th>
                    <th>Suma</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($polizas as $p): ?>
                    <tr>
                        <td><?php echo e($p['numero_poliza']); ?></td>
                        <td><?php echo e($p['asegurado_nombre'].' '.$p['asegurado_apellido']); ?>
                    </td>
                    <td>
                        <?php echo e($p['tipo_nombre']); ?></td>
                    <td><?php echo e($p['fecha_inicio']); ?></td>
                <td><?php echo e($p['fecha_vencimiento']); ?></td>
            <td><?php echo money($p['suma_asegurada']); ?></td>
            <td><?php echo e($p['estado']); ?></td>
            <td>
                <a class="btn btn-sm btn-outline-secondary" href="polizas.php?accion=certificado&id=<?php echo $p['id']; ?>">PDF</a> 
                <?php if ($esAdmin): ?>
                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editar<?php echo $p['id']; ?>">Editar</button>
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminar<?php echo $p['id']; ?>">Eliminar</button>
                    <?php endif; ?></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $p=['id'=>'','asegurado_id'=>'','tipo_seguro_id'=>'','fecha_inicio'=>date('Y-m-d'),'fecha_vencimiento'=>date('Y-m-d', strtotime('+1 year')),'suma_asegurada'=>'','prima_mensual'=>'','estado'=>'activa']; ?>
<div class="modal fade" id="crear">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="accion" value="crear">
                <div class="modal-header">
                    <h5>Nueva Poliza</h5>
                </div>
                <div class="modal-body row g-3">
                    <?php include __DIR__.'/partials_poliza_form.php'; ?>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php foreach ($polizas as $p): ?>
    <div class="modal fade" id="editar<?php echo $p['id']; ?>">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                    <div class="modal-header">
                        <h5>Editar Poliza</h5>
                    </div>
                    <div class="modal-body row g-3">
                        <?php include __DIR__.'/partials_poliza_form.php'; ?>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-warning">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="eliminar<?php echo $p['id']; ?>">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                    <div class="modal-body">
                        Eliminar <?php echo e($p['numero_poliza']); ?>?
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-danger">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php require_once '../includes/footer.php'; ?>