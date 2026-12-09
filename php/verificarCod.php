<?php

require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/mensajes.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $codigoIngresado = trim($_POST["codigoVerificacion"] ?? "");

    if (!isset($_SESSION["gmailRegistro"])) {

        redirigirConMensaje(
            'error',
            'No se pudo verificar la cuenta',
            'No se encontró el correo electrónico asociado al registro. Volvé a iniciar el proceso.',
            'registro.php',
            400
        );

    }

    $gmail = $_SESSION["gmailRegistro"];

    require_once __DIR__ . "/conexionBD.php";

    $consulta = $conexion->prepare(
        "SELECT tokenVerificacion, fechaVerificacion
        FROM usuarios
        WHERE emailUsuario = ?"
    );

    $consulta->bind_param("s", $gmail);
    $consulta->execute();

    $resultado = $consulta->get_result();

    if ($resultado->num_rows !== 1) {

        $consulta->close();
        $conexion->close();

        redirigirConMensaje(
            'error',
            'No se encontró la cuenta',
            'No encontramos una cuenta asociada al registro. Volvé a iniciar el proceso.',
            'registro.php',
            404
        );

    }

    $usuario = $resultado->fetch_assoc();

    if (
        $codigoIngresado !== ""
        && hash_equals(
            (string) $usuario["tokenVerificacion"],
            $codigoIngresado
        )
    ) {

        if (
            !empty($usuario["fechaVerificacion"])
            && strtotime($usuario["fechaVerificacion"]) >= time()
        ) {

            $actualizar = $conexion->prepare(
                "UPDATE usuarios
                SET verificado = 1,
                    tokenVerificacion = NULL,
                    fechaVerificacion = NOW()
                WHERE emailUsuario = ?"
            );

            $actualizar->bind_param("s", $gmail);

            if ($actualizar->execute()) {

                $actualizar->close();
                $consulta->close();
                $conexion->close();

                unset($_SESSION["gmailRegistro"]);

                redirigirConMensaje(
                    'exito',
                    'Cuenta verificada',
                    'Tu cuenta fue verificada correctamente. Ya podés iniciar sesión.',
                    'inicioSesion.php',
                    200
                );

            }

            $actualizar->close();
            $consulta->close();
            $conexion->close();

            redirigirConMensaje(
                'error',
                'No se pudo verificar la cuenta',
                'Ocurrió un problema al verificar tu cuenta. Intentá nuevamente más tarde.',
                'usuarioNOregistrado/registroCodVerif.php',
                500
            );

        }

        $consulta->close();
        $conexion->close();

        redirigirConMensaje(
            'error',
            'Código vencido',
            'El código de verificación venció. Debés iniciar nuevamente el proceso de registro para obtener uno nuevo.',
            'registro.php',
            400
        );

    }

    $consulta->close();
    $conexion->close();

    redirigirConMensaje(
        'error',
        'Código incorrecto',
        'El código ingresado no es válido. Revisalo e intentá nuevamente.',
        'usuarioNOregistrado/registroCodVerif.php',
        400
    );

}

?>
