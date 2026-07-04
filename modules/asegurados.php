<?php
require_once '../includes/header.php';
require_once __DIR__ . '/_helpers.php';
require_once '../includes/excel_simple.php';

$msg = $_GET['msg'] ?? '';
$error = '';
$rol = current_user_role();
$puedeGuardar = in_array($rol, ['Administrador', 'Agente'], true);
$puedeEliminar = $rol === 'Administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (($accion === 'crear' || $accion === 'editar') && $puedeGuardar) {
        $datos = [
            'cedula' => trim($_POST['cedula'] ?? ''),
            'nombre' => trim($_POST['nombre'] ?? ''),
            'apellido' => trim($_POST['apellido'] ?? ''),
            'fecha_nacimiento' => trim($_POST['fecha_nacimiento'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'direccion' => trim($_POST['direccion'] ?? ''),
        ];
        if ($datos['cedula'] === '' || $datos['nombre'] === '' || $datos['apellido'] === '' || $datos['fecha_nacimiento'] === '' || !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Complete los campos obligatorios y use un correo valido.';
        } else {
            try {
                if ($accion === 'crear') {
                    $stmt = $conexion->prepare('INSERT INTO asegurados (cedula,nombre,apellido,fecha_nacimiento,email,telefono,direccion) VALUES (:cedula,:nombre,:apellido,:fecha_nacimiento,:email,:telefono,:direccion)');
                    $stmt->execute($datos);
                    header('Location: asegurados.php?msg=creado'); exit();
                }
                $datos['id'] = $id;
                $stmt = $conexion->prepare('UPDATE asegurados SET cedula=:cedula,nombre=:nombre,apellido=:apellido,fecha_nacimiento=:fecha_nacimiento,email=:email,telefono=:telefono,direccion=:direccion WHERE id=:id');
                $stmt->execute($datos);
                header('Location: asegurados.php?msg=actualizado'); exit();
            } catch (PDOException $e) {
                $error = 'No se pudo guardar. Verifique que la cedula no este repetida.';
            }
        }
    } elseif ($accion === 'importar' && $puedeGuardar) {
        try {
            if (empty($_FILES['archivo']['tmp_name'])) {
                throw new RuntimeException('Seleccione un archivo .xlsx.');
            }
            $rows = leer_xlsx_simple($_FILES['archivo']['tmp_name']);
            if (count($rows) < 2) {
                throw new RuntimeException('El Excel debe tener encabezados y al menos una fila.');
            }
            $headers = array_map(fn($h) => strtolower(trim($h)), $rows[0]);
            $pos = array_flip($headers);
            foreach (['cedula','nombre','apellido','email','telefono'] as $campo) {
                if (!array_key_exists($campo, $pos)) {
                    throw new RuntimeException('Falta la columna obligatoria: ' . $campo);
                }
            }
            $insertados = 0; $duplicados = []; $errores = []; $vistas = [];
            $stmtCed = $conexion->prepare('SELECT COUNT(*) FROM asegurados WHERE cedula=:cedula');
            $stmtIns = $conexion->prepare("INSERT INTO asegurados (cedula,nombre,apellido,fecha_nacimiento,email,telefono,direccion) VALUES (:cedula,:nombre,:apellido,'2000-01-01',:email,:telefono,'Importado desde Excel')");
            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                $cedula = trim($r[$pos['cedula']] ?? '');
                $nombre = trim($r[$pos['nombre']] ?? '');
                $apellido = trim($r[$pos['apellido']] ?? '');
                $email = trim($r[$pos['email']] ?? '');
                $telefono = trim($r[$pos['telefono']] ?? '');
                if ($cedula === '' && $nombre === '' && $apellido === '') continue;
                if ($cedula === '' || $nombre === '' || $apellido === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errores[] = 'Fila ' . ($i + 1) . ' incompleta o correo invalido.';
                    continue;
                }
                if (isset($vistas[$cedula])) {
                    $duplicados[] = $cedula . ' (repetida en Excel)';
                    continue;
                }
                $vistas[$cedula] = true;
                $stmtCed->execute([':cedula' => $cedula]);
                if ((int) $stmtCed->fetchColumn() > 0) {
                    $duplicados[] = $cedula;
                    continue;
                }
                $stmtIns->execute([':cedula'=>$cedula, ':nombre'=>$nombre, ':apellido'=>$apellido, ':email'=>$email, ':telefono'=>$telefono]);
                $insertados++;
            }
            $_SESSION['import_msg'] = "Importados: $insertados. Duplicados por cedula: " . count($duplicados) . ". Errores: " . count($errores) . ".";
            if ($duplicados) $_SESSION['import_msg'] .= ' Duplicados: ' . implode(', ', array_slice($duplicados, 0, 8)) . (count($duplicados) > 8 ? '...' : '');
            if ($errores) $_SESSION['import_msg'] .= ' ' . implode(' ', array_slice($errores, 0, 3));
            header('Location: asegurados.php?msg=importado'); exit();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    } elseif ($accion === 'eliminar' && $puedeEliminar && $id) {
        try {
            $stmt = $conexion->prepare('DELETE FROM asegurados WHERE id=:id');
            $stmt->execute([':id' => $id]);
            header('Location: asegurados.php?msg=eliminado'); exit();
        } catch (PDOException $e) {
            $error = 'No se puede eliminar porque tiene polizas relacionadas.';
        }
    }
}

$asegurados = $conexion->query('SELECT * FROM asegurados ORDER BY id DESC')->fetchAll();
$polizasPorAsegurado = [];
$stmtPol = $conexion->query("SELECT p.*,t.nombre tipo_nombre FROM polizas p JOIN tipos_seguro t ON p.tipo_seguro_id=t.id WHERE p.estado='activa' ORDER BY p.fecha_vencimiento");
foreach ($stmtPol->fetchAll() as $p) $polizasPorAsegurado[$p['asegurado_id']][] = $p;
$siniestrosPorAsegurado = [];
$stmtSin = $conexion->query('SELECT s.*,p.asegurado_id,p.numero_poliza,t.nombre tipo_nombre,COALESCE(l.monto_aprobado,0) monto_aprobado FROM siniestros s JOIN polizas p ON s.poliza_id=p.id JOIN tipos_seguro t ON p.tipo_seguro_id=t.id LEFT JOIN liquidaciones l ON l.siniestro_id=s.id ORDER BY s.fecha_siniestro DESC');
foreach ($stmtSin->fetchAll() as $s) $siniestrosPorAsegurado[$s['asegurado_id']][] = $s;
$importMsg = $_SESSION['import_msg'] ?? '';
unset($_SESSION['import_msg']);
?>
<div class="d-flex justify-content-between mb-4"><div><h2>Asegurados</h2><p class="text-muted">Clientes, polizas activas e historial de siniestros.</p></div><div><?php if ($puedeGuardar): ?><button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#importar">Importar Excel</button><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crear">Nuevo</button><?php endif; ?></div></div>
<?php if ($msg): ?><div class="alert alert-success">Operacion realizada correctamente.</div><?php endif; ?><?php if ($importMsg): ?><div class="alert alert-info"><?php echo e($importMsg); ?></div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0"><thead class="table-dark"><tr><th>ID</th><th>Cedula</th><th>Nombre</th><th>Correo</th><th>Telefono</th><th>Acciones</th></tr></thead><tbody>
<?php foreach ($asegurados as $a): ?><tr><td><?php echo (int)$a['id']; ?></td><td><?php echo e($a['cedula']); ?></td><td><?php echo e($a['nombre'].' '.$a['apellido']); ?></td><td><?php echo e($a['email']); ?></td><td><?php echo e($a['telefono']); ?></td><td>
<button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ver<?php echo $a['id']; ?>">Ver</button>
<?php if ($puedeGuardar): ?><button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editar<?php echo $a['id']; ?>">Editar</button><?php endif; ?>
<?php if ($puedeEliminar): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminar<?php echo $a['id']; ?>">Eliminar</button><?php endif; ?>
</td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="modal fade" id="importar"><div class="modal-dialog"><div class="modal-content"><form method="POST" enctype="multipart/form-data"><input type="hidden" name="accion" value="importar"><div class="modal-header"><h5>Importar asegurados desde Excel</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body"><p class="text-muted small">La primera hoja debe tener columnas: cedula, nombre, apellido, email, telefono. Los duplicados se detectan por cedula.</p><input type="file" name="archivo" accept=".xlsx" class="form-control" required></div><div class="modal-footer"><button class="btn btn-success">Importar</button></div></form></div></div></div>
<div class="modal fade" id="crear"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="crear"><div class="modal-header"><h5>Nuevo Asegurado</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body row g-3"><?php $a=['cedula'=>'','nombre'=>'','apellido'=>'','fecha_nacimiento'=>'','email'=>'','telefono'=>'','direccion'=>'']; include __DIR__.'/partials_asegurado_form.php'; ?></div><div class="modal-footer"><button class="btn btn-primary">Guardar</button></div></form></div></div></div>
<?php foreach ($asegurados as $a): $aps = $polizasPorAsegurado[$a['id']] ?? []; $ash = $siniestrosPorAsegurado[$a['id']] ?? []; ?>
<div class="modal fade" id="ver<?php echo $a['id']; ?>"><div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header"><h5>Detalle de asegurado</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body">
<div class="row g-3"><div class="col-md-4"><p><b>Nombre:</b> <?php echo e($a['nombre'].' '.$a['apellido']); ?></p><p><b>Cedula:</b> <?php echo e($a['cedula']); ?></p><p><b>Correo:</b> <?php echo e($a['email']); ?></p><p><b>Telefono:</b> <?php echo e($a['telefono']); ?></p><p><b>Direccion:</b> <?php echo e($a['direccion']); ?></p></div>
<div class="col-md-8"><h6>Polizas activas</h6><div class="table-responsive mb-3"><table class="table table-sm"><thead><tr><th>Numero</th><th>Tipo</th><th>Vence</th><th>Suma</th></tr></thead><tbody><?php if (!$aps): ?><tr><td colspan="4" class="text-muted">Sin polizas activas.</td></tr><?php endif; ?><?php foreach ($aps as $p): ?><tr><td><?php echo e($p['numero_poliza']); ?></td><td><?php echo e($p['tipo_nombre']); ?></td><td><?php echo e($p['fecha_vencimiento']); ?></td><td><?php echo money($p['suma_asegurada']); ?></td></tr><?php endforeach; ?></tbody></table></div>
<h6>Historial de siniestros</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>ID</th><th>Poliza</th><th>Tipo</th><th>Fecha</th><th>Estado</th><th>Aprobado</th></tr></thead><tbody><?php if (!$ash): ?><tr><td colspan="6" class="text-muted">Sin siniestros registrados.</td></tr><?php endif; ?><?php foreach ($ash as $s): ?><tr><td>#<?php echo $s['id']; ?></td><td><?php echo e($s['numero_poliza']); ?></td><td><?php echo e($s['tipo_nombre']); ?></td><td><?php echo e($s['fecha_siniestro']); ?></td><td><?php echo e($s['estado']); ?></td><td><?php echo money($s['monto_aprobado']); ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div></div></div></div>
<div class="modal fade" id="editar<?php echo $a['id']; ?>"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?php echo $a['id']; ?>"><div class="modal-header"><h5>Editar Asegurado</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body row g-3"><?php include __DIR__.'/partials_asegurado_form.php'; ?></div><div class="modal-footer"><button class="btn btn-warning">Actualizar</button></div></form></div></div></div>
<div class="modal fade" id="eliminar<?php echo $a['id']; ?>"><div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?php echo $a['id']; ?>"><div class="modal-header"><h5>Eliminar</h5></div><div class="modal-body">Eliminar a <?php echo e($a['nombre']); ?>?</div><div class="modal-footer"><button class="btn btn-danger">Eliminar</button></div></form></div></div></div>
<?php endforeach; ?>
<?php require_once '../includes/footer.php'; ?>
