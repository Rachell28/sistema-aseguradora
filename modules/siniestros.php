<?php
require_once '../includes/header.php';
require_once '../includes/upload.php';
require_once __DIR__ . '/_helpers.php';

$msg = $_GET['msg'] ?? '';
$error = '';
$rol = current_user_role();
$esAdmin = $rol === 'Administrador';
$esLiquidador = $rol === 'Liquidador';
$puedeCrear = in_array($rol, ['Administrador', 'Agente'], true);
$puedeCambiarEstado = in_array($rol, ['Administrador', 'Liquidador'], true);

function numero_liquidacion_auto(PDO $c): string
{
    $p = 'LIQ-' . date('Ymd') . '-';
    $s = $c->prepare('SELECT COUNT(*) FROM liquidaciones WHERE numero_liquidacion LIKE :p');
    $s->execute([':p' => $p . '%']);
    return $p . str_pad((string) ((int) $s->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
}

function generar_liquidacion_si_aprobado(PDO $conexion, int $siniestroId, float $monto): void
{
    $stmt = $conexion->prepare('SELECT monto_reclamado FROM siniestros WHERE id=:id');
    $stmt->execute([':id'=>$siniestroId]);
    $reclamado = (float) $stmt->fetchColumn();
    if ($monto <= 0 || $monto > $reclamado) {
        throw new RuntimeException('El monto aprobado debe ser mayor que cero e igual o menor al monto reclamado.');
    }
    $existe = $conexion->prepare('SELECT id FROM liquidaciones WHERE siniestro_id=:id');
    $existe->execute([':id'=>$siniestroId]);
    if ($existe->fetchColumn()) {
        $upd = $conexion->prepare('UPDATE liquidaciones SET monto_aprobado=:monto WHERE siniestro_id=:id');
        $upd->execute([':monto'=>$monto, ':id'=>$siniestroId]);
        return;
    }
    $ins = $conexion->prepare('INSERT INTO liquidaciones (numero_liquidacion,siniestro_id,monto_aprobado,fecha_liquidacion,estado_pago) VALUES (:n,:s,:m,CURDATE(),"pendiente")');
    $ins->execute([':n'=>numero_liquidacion_auto($conexion), ':s'=>$siniestroId, ':m'=>$monto]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($accion === 'crear' && $puedeCrear) {
        $d = [
            'poliza_id' => filter_var($_POST['poliza_id'] ?? null, FILTER_VALIDATE_INT),
            'fecha_siniestro' => trim($_POST['fecha_siniestro'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'monto_reclamado' => filter_var($_POST['monto_reclamado'] ?? 0, FILTER_VALIDATE_FLOAT),
            'estado' => 'Reportado',
        ];
        if (!$d['poliza_id'] || $d['fecha_siniestro'] === '' || $d['descripcion'] === '' || $d['monto_reclamado'] === false) {
            $error = 'Complete los campos.';
        } else {
            try {
                $d['documento'] = isset($_FILES['documento']) ? guardar_documento_siniestro($_FILES['documento']) : '';
                $stmt = $conexion->prepare('INSERT INTO siniestros (poliza_id,fecha_siniestro,descripcion,monto_reclamado,estado,documento) VALUES (:poliza_id,:fecha_siniestro,:descripcion,:monto_reclamado,:estado,:documento)');
                $stmt->execute($d);
                header('Location: siniestros.php?msg=creado'); exit();
            } catch (Throwable $e) { $error = $e->getMessage(); }
        }
    } elseif ($accion === 'editar' && $esAdmin) {
        $d = [
            'id' => $id,
            'poliza_id' => filter_var($_POST['poliza_id'] ?? null, FILTER_VALIDATE_INT),
            'fecha_siniestro' => trim($_POST['fecha_siniestro'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'monto_reclamado' => filter_var($_POST['monto_reclamado'] ?? 0, FILTER_VALIDATE_FLOAT),
            'estado' => $_POST['estado'] ?? 'Reportado',
        ];
        if (!$d['id'] || !$d['poliza_id'] || $d['fecha_siniestro'] === '' || $d['descripcion'] === '' || $d['monto_reclamado'] === false) {
            $error = 'Complete los campos.';
        } else {
            $stmt = $conexion->prepare('UPDATE siniestros SET poliza_id=:poliza_id,fecha_siniestro=:fecha_siniestro,descripcion=:descripcion,monto_reclamado=:monto_reclamado,estado=:estado WHERE id=:id');
            $stmt->execute($d);
            header('Location: siniestros.php?msg=actualizado'); exit();
        }
    } elseif ($accion === 'estado' && $puedeCambiarEstado && $id) {
        try {
            $estado = $_POST['estado'] ?? 'En revision';
            $monto = filter_var($_POST['monto_aprobado'] ?? 0, FILTER_VALIDATE_FLOAT);
            if (!in_array($estado, ['Reportado','En revision','Aprobado','Rechazado','Liquidado'], true)) {
                throw new RuntimeException('Estado no valido.');
            }
            $conexion->beginTransaction();
            $stmt = $conexion->prepare('UPDATE siniestros SET estado=:estado WHERE id=:id');
            $stmt->execute([':estado'=>$estado, ':id'=>$id]);
            if ($estado === 'Aprobado') {
                generar_liquidacion_si_aprobado($conexion, (int)$id, (float)$monto);
            }
            $conexion->commit();
            header('Location: siniestros.php?msg=estado'); exit();
        } catch (Throwable $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            $error = $e->getMessage();
        }
    } elseif ($accion === 'eliminar' && $esAdmin && $id) {
        try {
            $stmt = $conexion->prepare('DELETE FROM siniestros WHERE id=:id');
            $stmt->execute([':id'=>$id]);
            header('Location: siniestros.php?msg=eliminado'); exit();
        } catch (PDOException $e) { $error = 'No se puede eliminar porque tiene liquidacion.'; }
    }
}

$polizas = $conexion->query("SELECT p.id,p.numero_poliza,a.nombre,a.apellido FROM polizas p JOIN asegurados a ON p.asegurado_id=a.id WHERE p.estado='activa' ORDER BY p.numero_poliza")->fetchAll();
$siniestros = $conexion->query('SELECT s.*,p.numero_poliza,a.nombre,a.apellido,COALESCE(l.monto_aprobado,0) monto_aprobado FROM siniestros s JOIN polizas p ON s.poliza_id=p.id JOIN asegurados a ON p.asegurado_id=a.id LEFT JOIN liquidaciones l ON l.siniestro_id=s.id ORDER BY s.id DESC')->fetchAll();
?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <h2>Siniestros</h2>
        <p class="text-muted">El liquidador cambia el estado. Al aprobar, se genera la liquidacion automaticamente.</p>
    </div><?php if ($puedeCrear): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crear">Reportar</button>
        <?php endif; ?>
    </div>
<?php if ($msg): ?>
    <div class="alert alert-success">Operacion realizada correctamente.</div>
    <?php endif; ?><?php if ($error): ?>
        <div class="alert alert-danger">
            <?php echo e($error); ?>
        </div>
        <?php endif; ?>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Poliza</th>
                    <th>Fecha</th>
                    <th>Reclamado</th>
                    <th>Aprobado</th>
                    <th>Estado</th>
                    <th>Documento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($siniestros as $s): ?>
                    <tr>
                        <td>#<?php echo $s['id']; ?>
                    </td>
                    <td><?php echo e($s['numero_poliza'].' - '.$s['nombre'].' '.$s['apellido']); ?>
                </td>
                <td>
                    <?php echo e($s['fecha_siniestro']); ?></td>
                    <td><?php echo money($s['monto_reclamado']); ?></td>
                    <td><?php echo money($s['monto_aprobado']); ?></td>
                    <td><?php echo e($s['estado']); ?></td>
                    <td><?php if ($s['documento']): ?>
                        <a target="_blank" href="../<?php echo e($s['documento']); ?>">Ver</a>
                        <?php else: ?>Sin adjunto<?php endif; ?>
                        </td>
                    <td><?php if ($puedeCambiarEstado): ?>
                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#estado<?php echo $s['id']; ?>">Estado</button>
                        <?php endif; ?> <?php if ($esAdmin): ?><button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editar<?php echo $s['id']; ?>">Editar</button>
                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminar<?php echo $s['id']; ?>">Eliminar</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $s=['id'=>'','poliza_id'=>'','fecha_siniestro'=>date('Y-m-d'),'descripcion'=>'','monto_reclamado'=>'','estado'=>'Reportado']; ?>
<div class="modal fade" id="crear">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="crear">
                <div class="modal-header">
                    <h5>Reportar Siniestro</h5>
                </div>
                <div class="modal-body row g-3">
                    <?php include __DIR__.'/partials_siniestro_form.php'; ?>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-danger">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php foreach ($siniestros as $s): ?>
    <div class="modal fade" id="estado<?php echo $s['id']; ?>">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="accion" value="estado">
                    <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                    <div class="modal-header">
                        <h5>Cambiar estado del siniestro #<?php echo $s['id']; ?></h5>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-6">
                            <label>Estado</label>
                            <select name="estado" class="form-select">
                                <?php foreach(['Reportado','En revision','Aprobado','Rechazado','Liquidado'] as $estado):?>
                                    <option <?php echo $s['estado']===$estado?'selected':'';?>><?php echo $estado;?>
                                </option>
                                <?php endforeach;?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Monto aprobado</label>
                            <input type="number" step="0.01" name="monto_aprobado" class="form-control" value="<?php echo e($s['monto_aprobado'] ?: $s['monto_reclamado']); ?>">
                            <div class="form-text">Obligatorio si se aprueba. Maximo <?php echo money($s['monto_reclamado']); ?>.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-success">Guardar estado</button>
                    </div>
                </form>
            </div>
        </div>
                        </div>
<div class="modal fade" id="editar<?php echo $s['id']; ?>"><div class="modal-dialog modal-lg">
    <div class="modal-content"><form method="POST">
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
        <div class="modal-header">
            <h5>Editar Siniestro</h5>
        </div>
        <div class="modal-body row g-3">
            <?php include __DIR__.'/partials_siniestro_form.php'; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-warning">Actualizar</button>
        </div>
    </form>
</div>
</div>
</div>
<div class="modal fade" id="eliminar<?php echo $s['id']; ?>">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                <div class="modal-body">Eliminar siniestro #<?php echo $s['id']; ?>?</div>
                <div class="modal-footer">
                    <button class="btn btn-danger">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
        </div>
            <?php endforeach; ?>
<?php require_once '../includes/footer.php'; ?>
