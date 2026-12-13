
<?php
function redirigirConMensaje(
    string $tipo,
    string $titulo,
    string $mensaje,
    string $destino = 'index.php',
    int $codigo = 400
): void {

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $tiposPermitidos = ['error', 'exito', 'aviso'];

    if (!in_array($tipo, $tiposPermitidos, true)) {
        $tipo = 'error';
    }

    // Evitar destinos externos o rutas fuera del proyecto.
    if (
        str_contains($destino, '://') ||
        str_starts_with($destino, '//') ||
        str_contains($destino, '..')
    ) {
        $destino = 'index.php';
    }

    $_SESSION['mensajeSistema'] = [
        'tipo' => $tipo,
        'titulo' => $titulo,
        'mensaje' => $mensaje,
        'destino' => $destino,
        'codigo' => $codigo
    ];

    require_once __DIR__ . '/conexionBD.php';

    header('Location: ' . urlApp('error.php'), true, 303);
    exit();
}
