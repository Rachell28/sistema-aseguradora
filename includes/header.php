<?php
require_once __DIR__ . '/auth.php';
require_module_role();
require_once __DIR__ . '/../config/conexion.php';

$base_url = app_base_url();
$rolUsuario = current_user_role();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Aseguradora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base_url; ?>public/css/estilos.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo $base_url; ?>dashboard.php"><i class="bi bi-shield-check text-primary me-2"></i>Aseguradora</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/asegurados.php">Asegurados</a></li>
                <?php if ($rolUsuario === 'Administrador'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/tipos_seguro.php">Tipos de Seguro</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/usuarios.php">Usuarios</a></li>
                <?php endif; ?>
                <?php if (in_array($rolUsuario, ['Administrador', 'Agente'], true)): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/polizas.php">Polizas</a></li>
                <?php endif; ?>
                <?php if (in_array($rolUsuario, ['Administrador', 'Agente', 'Liquidador'], true)): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/siniestros.php">Siniestros</a></li>
                <?php endif; ?>
                <?php if (in_array($rolUsuario, ['Administrador', 'Liquidador'], true)): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/liquidaciones.php">Liquidaciones</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/reportes.php">Reportes</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo $base_url; ?>modules/perfil.php">Mi contrasena</a></li>
            </ul>
            <div class="d-flex align-items-center text-white">
                <small class="me-3"><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></small>
                <a href="<?php echo $base_url; ?>logout.php" class="btn btn-sm btn-danger">Salir</a>
            </div>
        </div>
    </div>
</nav>
<main class="container my-4">
