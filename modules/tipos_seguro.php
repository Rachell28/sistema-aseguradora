<?php
require_once '../includes/header.php';
require_once __DIR__ . '/_helpers.php';
$msg = $_GET['msg'] ?? '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($accion === 'crear' || $accion === 'editar') {
        $datos = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'coberturas' => trim($_POST['coberturas'] ?? ''),
            'prima' => filter_var($_POST['prima_mensual_base'] ?? 0, FILTER_VALIDATE_FLOAT),
            'activo' => isset($_POST['activo']) ? 1 : 0,
        ];
        if ($datos['nombre'] === '' || $datos['coberturas'] === '' || $datos['prima'] === false) {
            $error = 'Complete los campos obligatorios.';
        } else {
            try {
                if ($accion === 'crear') {
                    $stmt = $conexion->prepare('INSERT INTO tipos_seguro (nombre,descripcion,coberturas,prima_mensual_base,activo) VALUES (:nombre,:descripcion,:coberturas,:prima,:activo)');
                    $stmt->execute($datos);
                    header('Location: tipos_seguro.php?msg=creado'); exit();
                }
                $datos['id'] = $id;
                $stmt = $conexion->prepare('UPDATE tipos_seguro SET nombre=:nombre,descripcion=:descripcion,coberturas=:coberturas,prima_mensual_base=:prima,activo=:activo WHERE id=:id');
                $stmt->execute($datos);
                header('Location: tipos_seguro.php?msg=actualizado'); exit();
            } catch (PDOException $e) { $error = 'No se pudo guardar. Verifique que el nombre no este repetido.'; }
        }
    } elseif ($accion === 'eliminar' && $id) {
        try { $stmt = $conexion->prepare('DELETE FROM tipos_seguro WHERE id=:id'); $stmt->execute([':id'=>$id]); header('Location: tipos_seguro.php?msg=eliminado'); exit(); }
        catch (PDOException $e) { $error = 'No se puede eliminar porque tiene polizas relacionadas.'; }
    }
}
$tipos = $conexion->query('SELECT * FROM tipos_seguro ORDER BY id DESC')->fetchAll();
?>
<div class="d-flex justify-content-between mb-4"><div><h2>Tipos de Seguro</h2><p class="text-muted">Catalogo de productos.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crear">Nuevo</button></div>
<?php if ($msg): ?><div class="alert alert-success">Operacion realizada correctamente.</div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0"><thead class="table-dark"><tr><th>ID</th><th>Nombre</th><th>Prima</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
<?php foreach ($tipos as $t): ?><tr><td><?php echo $t['id']; ?></td><td><?php echo e($t['nombre']); ?><div class="small text-muted"><?php echo e($t['coberturas']); ?></div></td><td><?php echo money($t['prima_mensual_base']); ?></td><td><?php echo $t['activo'] ? 'Activo' : 'Inactivo'; ?></td><td><button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editar<?php echo $t['id']; ?>">Editar</button><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminar<?php echo $t['id']; ?>">Eliminar</button></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php $t=['id'=>'','nombre'=>'','descripcion'=>'','coberturas'=>'','prima_mensual_base'=>'','activo'=>1]; ?>
<div class="modal fade" id="crear"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="crear"><div class="modal-header"><h5>Nuevo Tipo</h5></div><div class="modal-body row g-3"><?php include __DIR__.'/partials_tipo_form.php'; ?></div><div class="modal-footer"><button class="btn btn-primary">Guardar</button></div></form></div></div></div>
<?php foreach ($tipos as $t): ?><div class="modal fade" id="editar<?php echo $t['id']; ?>"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?php echo $t['id']; ?>"><div class="modal-header"><h5>Editar Tipo</h5></div><div class="modal-body row g-3"><?php include __DIR__.'/partials_tipo_form.php'; ?></div><div class="modal-footer"><button class="btn btn-warning">Actualizar</button></div></form></div></div></div><div class="modal fade" id="eliminar<?php echo $t['id']; ?>"><div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?php echo $t['id']; ?>"><div class="modal-header"><h5>Eliminar</h5></div><div class="modal-body">Eliminar <?php echo e($t['nombre']); ?>?</div><div class="modal-footer"><button class="btn btn-danger">Eliminar</button></div></form></div></div></div><?php endforeach; ?>
<?php require_once '../includes/footer.php'; ?>