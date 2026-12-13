<?php

require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/mensajes.php";
require_once __DIR__ . "/conexionBD.php";
require_once __DIR__ . "/enlacesCuenta.php";

$usuario = autorizarEnlaceCuenta(
    $conexion,
    'verificacionUsuario',
    'php/verificarCuenta.php'
);

if (!$usuario) {

    $conexion->close();

    redirigirConMensaje(
        'error',
        'Enlace de verificación no válido',
        'El enlace es inválido, está vencido o ya fue utilizado.',
        'inicioSesion.php',
        400
    );

    exit();

}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    exigirPostCsrf();

    $codUsuario = $usuario["codUsuario"];

    $huella = $_SESSION['autorizacionesCuenta']
        ['verificacionUsuario']['huella'];

    $actualizar = $conexion->prepare(
        "UPDATE usuarios
         SET verificado = 1,
             tokenVerificacion = NULL,
             fechaVerificacion = NOW()
         WHERE codUsuario = ?
         AND tipoUsuario = 'usuario'
         AND verificado = 0
         AND fechaVerificacion > NOW()
         AND SHA2(tokenVerificacion, 256) = ?"
    );

    $actualizar->bind_param(
        "is",
        $codUsuario,
        $huella
    );

    $actualizar->execute();

    $filasActualizadas = $actualizar->affected_rows;

    $actualizar->close();
    $conexion->close();

    unset($_SESSION['autorizacionesCuenta']['verificacionUsuario']);

    if ($filasActualizadas !== 1) {

        redirigirConMensaje(
            'error',
            'No se pudo verificar la cuenta',
            'El enlace venció, ya fue utilizado o dejó de ser válido.',
            'inicioSesion.php',
            400
        );

        exit();

    }

    redirigirConMensaje(
        'exito',
        'Cuenta verificada',
        'Tu cuenta fue verificada correctamente. Ya podés iniciar sesión.',
        'inicioSesion.php',
        200
    );

    exit();

}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    http_response_code(405);
    header('Allow: GET, POST');

    exit();

}

$conexion->close();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Verificar cuenta</title>

    <link rel="icon" type="image/png" href="../imagenes/logo.png">

    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <link rel="stylesheet" href="../css/estilos.css">

</head>

<body class="nuvia-registro">

    <main>

        <section class="rectangulo-formulario text-center">

            <h1>Verificá tu cuenta</h1>

            <p>
                Confirmá tu correo electrónico para comenzar a usar Nuvia.
            </p>

            <form method="POST" action="verificarCuenta.php">

                <?= campoTokenFormulario() ?>

                <button type="submit" class="btn btn-primary">

                    Verificar cuenta

                </button>

            </form>

        </section>

    </main>

</body>

</html>