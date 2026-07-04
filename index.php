<?php
require_once 'includes/auth.php';
require_once 'config/conexion.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit();
}

function buscar_usuario_login(PDO $conexion, string $login): ?array
{
    try {
        $stmt = $conexion->prepare("SELECT id, usuario, nombre, apellido, email, password, rol
                                    FROM usuarios
                                    WHERE usuario = :login OR email = :login
                                    LIMIT 1");
        $stmt->execute([':login' => $login]);
        $usuario = $stmt->fetch();
        if ($usuario) {
            return $usuario;
        }
    } catch (PDOException $e) {
        // Si la base es vieja y no tiene usuario/apellido, se intenta el formato anterior.
    }

    $stmt = $conexion->prepare("SELECT id, email AS usuario, nombre, '' AS apellido, email, password, rol
                                FROM usuarios
                                WHERE email = :login
                                LIMIT 1");
    $stmt->execute([':login' => $login]);
    $usuario = $stmt->fetch();

    return $usuario ?: null;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? $_POST['correo'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Complete todos los campos.';
    } else {
        try {
            $usuario = buscar_usuario_login($conexion, $login);

            if ($usuario && password_verify($password, $usuario['password'])) {
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = trim($usuario['nombre'] . ' ' . ($usuario['apellido'] ?? ''));
                $_SESSION['usuario_rol'] = $usuario['rol'];
                header('Location: dashboard.php');
                exit();
            }

            $error = 'Usuario/correo o contrasena incorrectos.';
        } catch (PDOException $e) {
            $error = 'Error al consultar usuarios: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Aseguradora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body class="bg-light d-flex align-items-center vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center text-primary mb-1">Aseguradora</h3>
                    <p class="text-center text-muted mb-4">Inicio de sesion</p>
                    <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="mb-3"><label class="form-label">Usuario o correo</label><input name="login" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Contrasena</label><input type="password" name="password" class="form-control" required></div>
                        <button class="btn btn-primary w-100">Ingresar</button>
                    </form>
                    <p class="small text-muted mt-3 mb-0">Prueba: admin / password o admin@aseguradora.com / password.</p>
                    <a href="database/instalar.php" class="small d-block mt-2">Instalar o reiniciar base de datos</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>