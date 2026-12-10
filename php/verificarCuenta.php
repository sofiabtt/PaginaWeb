<?php

require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../php/mensajes.php";

$token = $_SERVER["REQUEST_METHOD"] === "POST"
    ? ($_POST["token"] ?? "")
    : ($_GET["token"] ?? "");

if (
    !is_string($token) ||
    !preg_match('/^[a-f0-9]{64}$/D', $token)
) {
    redirigirConMensaje(
        'error',
        'Enlace de verificación inválido',
        'El enlace de verificación no es válido. Iniciá sesión o solicitá un nuevo enlace.',
        'inicioSesion.php',
        400
    );
    exit();
}

require_once __DIR__ . "/conexionBD.php";

$consulta = $conexion->prepare(
    "SELECT codUsuario, fechaVerificacion
     FROM usuarios
     WHERE tokenVerificacion = ? AND verificado = 0"
);

$consulta->bind_param("s", $token);
$consulta->execute();

$usuario = $consulta->get_result()->fetch_assoc();
$consulta->close();

if (!$usuario) {
    $conexion->close();

    redirigirConMensaje(
        'error',
        'Enlace de verificación no válido',
        'No se encontró una cuenta pendiente de verificación asociada a este enlace. Es posible que ya haya sido utilizado.',
        'inicioSesion.php',
        404
    );
    exit();
}

if (empty($usuario["fechaVerificacion"])) {
    $conexion->close();

    redirigirConMensaje(
        'error',
        'No se pudo verificar la cuenta',
        'La cuenta no tiene una fecha de vencimiento asociada al enlace de verificación.',
        'inicioSesion.php',
        400
    );
    exit();
}

$fechaVencimiento = strtotime($usuario["fechaVerificacion"]);

if ($fechaVencimiento === false || $fechaVencimiento < time()) {
    $conexion->close();

    redirigirConMensaje(
        'error',
        'Enlace de verificación vencido',
        'El enlace de verificación venció. Iniciá nuevamente el proceso para obtener uno nuevo.',
        'inicioSesion.php',
        400
    );
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $conexion->close();
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Nuvia - Verificar cuenta</title>
        <link rel="stylesheet" href="../css/bootstrap.min.css">
        <link rel="stylesheet" href="../css/estilos.css">
    </head>
    <body class="nuvia-registro">
        <main>
            <section class="rectangulo-formulario text-center">
                <h1>Verificá tu cuenta</h1>
                <p>Confirmá tu correo electrónico para comenzar a usar Nuvia.</p>

                <form method="POST" action="verificarCuenta.php">
                    <?= campoTokenFormulario() ?>

                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit" class="btn btn-primary">
                        Verificar cuenta
                    </button>
                </form>
            </section>
        </main>
    </body>
    </html>
    <?php
    exit();
}

exigirPostCsrf();

$actualizar = $conexion->prepare(
    "UPDATE usuarios
     SET verificado = 1,
         tokenVerificacion = NULL,
         fechaVerificacion = NOW()
     WHERE codUsuario = ?"
);

$actualizar->bind_param("i", $usuario["codUsuario"]);

if (!$actualizar->execute()) {
    $actualizar->close();
    $conexion->close();

    redirigirConMensaje(
        'error',
        'No se pudo verificar la cuenta',
        'Ocurrió un problema al verificar tu cuenta. Intentá nuevamente más tarde.',
        'inicioSesion.php',
        500
    );
    exit();
}

$actualizar->close();
$conexion->close();

redirigirConMensaje(
    'exito',
    'Cuenta verificada',
    'Tu cuenta fue verificada correctamente. Ya podés iniciar sesión.',
    'inicioSesion.php',
    200
);