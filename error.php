
<?php

require_once __DIR__ . '/php/conexionBD.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si no existe un mensaje, volver al inicio
if (!isset($_SESSION['mensajeSistema'])) {
    header('Location: ' . urlApp('index.php'));
    exit();
}

// Recuperar el mensaje y eliminarlo de la sesión
$mensaje = $_SESSION['mensajeSistema'];
unset($_SESSION['mensajeSistema']);

// Determinar el estilo según el tipo de mensaje
$clasesMensaje = [
    'error' => 'danger',
    'exito' => 'success',
    'aviso' => 'warning'
];

$claseMensaje = $clasesMensaje[$mensaje['tipo']] ?? 'danger';

// Validar el código HTTP
$codigo = (int) ($mensaje['codigo'] ?? 400);

if ($codigo < 200 || $codigo > 599) {
    $codigo = 400;
}

http_response_code($codigo);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Mensaje</title>

    <link rel="icon" href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">

</head>

<body class="nuvia-registro">

    <main>

        <section class="rectangulo-formulario text-center">

            <h1 class="texto-negro mb-4">
                <?= htmlspecialchars($mensaje['titulo'], ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <div
                class="alert alert-<?= $claseMensaje ?>"
                role="alert"
            >
                <?= htmlspecialchars($mensaje['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            </div>

            <a
                href="<?= htmlspecialchars(urlApp($mensaje['destino']), ENT_QUOTES, 'UTF-8') ?>"
                class="btn btn-primary mt-3"
            >
                Volver
            </a>

        </section>

    </main>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>
