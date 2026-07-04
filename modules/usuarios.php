<?php
require_once '../includes/header.php';
require_once __DIR__ . '/_helpers.php';

$msg = $_GET['msg'] ?? '';
$error = '';
$modalAbierto = '';
$editando = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'crear';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $d = [
        'usuario' => trim($_POST['usuario'] ?? ''),
        'nombre' => trim($_POST['nombre'] ?? ''),
        'apellido' => trim($_POST['apellido'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'rol' => $_POST['rol'] ?? '',
    ];

    if ($accion === 'crear' || $accion === 'editar') {
        $password = $_POST['password'] ?? '';
        $passwordObligatoria = $accion === 'crear';
        if ($d['usuario'] === '' || $d['nombre'] === '' || $d['email'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL) || !in_array($d['rol'], ['Agente','Liquidador'], true)) {
            $error = 'Complete usuario, nombre, correo valido y rol.';
            $modalAbierto = $accion === 'crear' ? 'crear' : 'editar' . $id;
        } elseif (($passwordObligatoria || $password !== '') && strlen($password) < 6) {
            $error = 'La contrasena debe tener al menos 6 caracteres.';
            $modalAbierto = $accion === 'crear' ? 'crear' : 'editar' . $id;
        } else {
            try {
                if ($accion === 'crear') {
                    $d['password'] = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conexion->prepare('INSERT INTO usuarios (usuario,nombre,apellido,email,password,rol) VALUES (:usuario,:nombre,:apellido,:email,:password,:rol)');
                    $stmt->execute($d);
                    header('Location: usuarios.php?msg=creado');
                    exit();
                }

                $d['id'] = $id;
                if ($password !== '') {
                    $d['password'] = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conexion->prepare('UPDATE usuarios SET usuario=:usuario,nombre=:nombre,apellido=:apellido,email=:email,rol=:rol,password=:password WHERE id=:id');
                } else {
                    $stmt = $conexion->prepare('UPDATE usuarios SET usuario=:usuario,nombre=:nombre,apellido=:apellido,email=:email,rol=:rol WHERE id=:id');
                }
                $stmt->execute($d);
                header('Location: usuarios.php?msg=actualizado');
                exit();
            } catch (PDOException $e) {
                $error = 'Usuario o correo repetido.';
                $modalAbierto = $accion === 'crear' ? 'crear' : 'editar' . $id;
            }
        }
    } elseif ($accion === 'eliminar' && $id) {
        if ($id === (int) $_SESSION['usuario_id']) {
            $error = 'No puedes eliminar tu propio usuario mientras estas logueado.';
        } else {
            $stmt = $conexion->prepare('DELETE FROM usuarios WHERE id=:id');
            $stmt->execute([':id' => $id]);
            header('Location: usuarios.php?msg=eliminado');
            exit();
        }
    }
}

$usuarios = $conexion->query('SELECT id,usuario,nombre,apellido,email,rol FROM usuarios ORDER BY id DESC')->fetchAll();
?>
<div class="d-flex justify-content-between mb-4"><div><h2>Usuarios</h2><p class="text-muted">El administrador crea, edita y elimina agentes o liquidadores.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crear">Nuevo</button></div>
<?php if ($msg): ?><div class="alert alert-success">Operacion realizada correctamente.</div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
<div class="card border-0 shadow-sm"><table class="table mb-0"><thead class="table-dark"><tr><th>Usuario</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Acciones</th></tr></thead><tbody><?php foreach ($usuarios as $u): ?><tr><td><?php echo e($u['usuario']); ?></td><td><?php echo e($u['nombre'].' '.$u['apellido']); ?></td><td><?php echo e($u['email']); ?></td><td><?php echo e($u['rol']); ?></td><td><button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editar<?php echo $u['id']; ?>">Editar</button><?php if ($u['id'] !== $_SESSION['usuario_id']): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminar<?php echo $u['id']; ?>">Eliminar</button><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php $u=['id'=>'','usuario'=>$_POST['usuario']??'','nombre'=>$_POST['nombre']??'','apellido'=>$_POST['apellido']??'','email'=>$_POST['email']??'','rol'=>$_POST['rol']??'Agente']; ?>
<div class="modal fade" id="crear"><div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="crear"><div class="modal-header"><h5>Nuevo usuario</h5></div><div class="modal-body row g-3"><?php include __DIR__.'/partials_usuario_form.php'; ?><div class="col-12"><label>Contrasena</label><input type="password" name="password" class="form-control" minlength="6" required><div class="form-text">Minimo 6 caracteres.</div></div></div><div class="modal-footer"><button class="btn btn-primary">Guardar</button></div></form></div></div></div>
<?php foreach ($usuarios as $u): ?><div class="modal fade" id="editar<?php echo $u['id']; ?>"><div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><div class="modal-header"><h5>Editar usuario</h5></div><div class="modal-body row g-3"><?php include __DIR__.'/partials_usuario_form.php'; ?><div class="col-12"><label>Nueva contrasena</label><input type="password" name="password" class="form-control" minlength="6"><div class="form-text">Dejar vacio para conservar la actual. Si escribe una, minimo 6 caracteres.</div></div></div><div class="modal-footer"><button class="btn btn-warning">Actualizar</button></div></form></div></div></div><div class="modal fade" id="eliminar<?php echo $u['id']; ?>"><div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><div class="modal-body">Eliminar usuario <?php echo e($u['usuario']); ?>?</div><div class="modal-footer"><button class="btn btn-danger">Eliminar</button></div></form></div></div></div><?php endforeach; ?>
<?php if ($modalAbierto): ?><script>document.addEventListener('DOMContentLoaded',()=>new bootstrap.Modal(document.getElementById('<?php echo $modalAbierto; ?>')).show());</script><?php endif; ?>
<?php require_once '../includes/footer.php'; ?>