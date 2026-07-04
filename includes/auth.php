<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function app_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/aseguradora/';
}

function require_login(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ' . app_base_url() . 'index.php');
        exit();
    }
}

function current_user_role(): string
{
    return $_SESSION['usuario_rol'] ?? '';
}

function require_role(array $rolesPermitidos): void
{
    require_login();
    if (!in_array(current_user_role(), $rolesPermitidos, true)) {
        http_response_code(403);
        echo '<div class="container my-5"><div class="alert alert-danger">No tienes permisos para acceder a este modulo.</div></div>';
        exit();
    }
}

function require_module_role(): void
{
    $path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $mapa = [
        '/modules/asegurados.php' => ['Administrador', 'Agente', 'Liquidador'],
        '/modules/tipos_seguro.php' => ['Administrador'],
        '/modules/polizas.php' => ['Administrador', 'Agente'],
        '/modules/siniestros.php' => ['Administrador', 'Agente', 'Liquidador'],
        '/modules/liquidaciones.php' => ['Administrador', 'Liquidador'],
        '/modules/usuarios.php' => ['Administrador'],
        '/modules/perfil.php' => ['Administrador', 'Agente', 'Liquidador'],
        '/modules/reportes.php' => ['Administrador', 'Agente', 'Liquidador'],
    ];
    foreach ($mapa as $segmento => $roles) {
        if (strpos($path, $segmento) !== false) {
            require_role($roles);
            return;
        }
    }
    require_login();
}
?>
