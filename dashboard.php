<?php
require_once 'includes/auth.php';
require_login();
require_once 'config/conexion.php';

$rol = current_user_role();
$stats = [
    'Asegurados' => (int) $conexion->query('SELECT COUNT(*) FROM asegurados')->fetchColumn(),
    'Polizas' => (int) $conexion->query('SELECT COUNT(*) FROM polizas')->fetchColumn(),
    'Siniestros' => (int) $conexion->query('SELECT COUNT(*) FROM siniestros')->fetchColumn(),
    'Liquidaciones' => (int) $conexion->query('SELECT COUNT(*) FROM liquidaciones')->fetchColumn(),
];
$siniestros = $conexion->query('SELECT estado, COUNT(*) total FROM siniestros GROUP BY estado')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Aseguradora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <span class="navbar-brand"><i class="bi bi-shield-check me-2"></i>Aseguradora Panel</span>
        <div class="text-white">
            <span class="me-3"><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?> <span class="badge bg-info text-dark"><?php echo htmlspecialchars($rol); ?></span></span>
            <a href="logout.php" class="btn btn-sm btn-danger">Salir</a>
        </div>
    </div>
</nav>
<div class="container my-5">
    <h2 class="text-secondary">Sistema de Gestion de Aseguradora</h2>
    <p class="text-muted">Panel principal con modulos y resumen grafico.</p>
    <div class="row g-3 mb-4">
        <?php foreach ($stats as $label => $total): ?>
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small text-uppercase"><?php echo $label; ?></div><div class="display-6 fw-bold"><?php echo $total; ?></div></div></div></div>
        <?php endforeach; ?>
    </div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body"><h5>Siniestros por estado</h5><canvas id="graficaSiniestros" height="90"></canvas></div></div>
    <div class="row g-4">
        <?php if ($rol === 'Administrador'): ?>
            <div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/usuarios.php"><div class="card-body"><i class="bi bi-person-gear fs-1"></i><h5>Usuarios</h5></div></a></div>
            <div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/tipos_seguro.php"><div class="card-body"><i class="bi bi-shield-plus fs-1"></i><h5>Tipos de Seguro</h5></div></a></div>
        <?php endif; ?>
        <div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/asegurados.php"><div class="card-body"><i class="bi bi-people-fill fs-1"></i><h5>Asegurados</h5></div></a></div>
        <?php if (in_array($rol, ['Administrador', 'Agente'], true)): ?><div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/polizas.php"><div class="card-body"><i class="bi bi-file-earmark-text-fill fs-1"></i><h5>Polizas</h5></div></a></div><?php endif; ?>
        <?php if (in_array($rol, ['Administrador', 'Agente', 'Liquidador'], true)): ?><div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/siniestros.php"><div class="card-body"><i class="bi bi-exclamation-triangle-fill fs-1"></i><h5>Siniestros</h5></div></a></div><?php endif; ?>
        <?php if (in_array($rol, ['Administrador', 'Liquidador'], true)): ?>
            <div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/liquidaciones.php"><div class="card-body"><i class="bi bi-cash-coin fs-1"></i><h5>Liquidaciones</h5></div></a></div>
            <div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/reportes.php"><div class="card-body"><i class="bi bi-file-earmark-pdf-fill fs-1"></i><h5>Reportes</h5></div></a></div>
        <?php endif; ?>
        <div class="col-md-3"><a class="card h-100 border-0 shadow-sm text-center text-decoration-none" href="modules/perfil.php"><div class="card-body"><i class="bi bi-key fs-1"></i><h5>Mi contrasena</h5></div></a></div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const datos = <?php echo json_encode($siniestros); ?>;
new Chart(document.getElementById('graficaSiniestros'), {
    type: 'bar',
    data: { labels: datos.map(x => x.estado), datasets: [{ data: datos.map(x => Number(x.total)), backgroundColor: '#850dfd' }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
</body>
</html>