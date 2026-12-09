<?php

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../php/mensajes.php";

$token = $_GET["token"] ?? "";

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
}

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
