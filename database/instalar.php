<?php
$mensaje = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = file_get_contents(__DIR__ . '/schema.sql');
        $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec($sql);
        $mensaje = 'Base de datos instalada correctamente.';
    } catch (Throwable $e) {
        $error = 'Error al instalar: ' . $e->getMessage();
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Instalar BD</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-5"><div class="card border-0 shadow-sm"><div class="card-body">
<h1 class="h4">Instalar Base de Datos</h1>
<?php if ($mensaje): ?><div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div><a href="../index.php" class="btn btn-primary">Ir al login</a><?php else: ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<form method="POST"><button class="btn btn-danger" onclick="return confirm('Esto reiniciara la base de datos. Continuar?')">Instalar base</button></form>
<?php endif; ?></div></div></div></body></html>