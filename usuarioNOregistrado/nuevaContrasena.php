<?php

require_once __DIR__ . "/../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../php/formularios.php';
prepararFormulario('usuarioNOregistrado/nuevaContrasena.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../php/conexionBD.php";
require_once __DIR__ . '/../php/enlacesCuenta.php';

$usuario = autorizarEnlaceCuenta(
    $conexion,
    'recuperacion',
    'usuarioNOregistrado/nuevaContrasena.php'
);

$error = "";
$errorContrasena = "";
$errorConfirmar = "";


// =========================
// VALIDAR ENLACE
// =========================

if (!$usuario) {

    $error = "El enlace de recuperación es inválido o ha expirado.";

}


// =========================
// PROCESAR FORMULARIO
// =========================

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && $usuario
) {

    $contrasena = $_POST["contrasena"] ?? "";
    $confirmar = $_POST["confirmarContrasena"] ?? "";


    // VALIDAR NUEVA CONTRASEÑA

    $errorContrasena = validarContrasena($contrasena);


    // VALIDAR CONFIRMACIÓN

    if ($confirmar === "") {

        $errorConfirmar = "Repetí la nueva contraseña.";

    } elseif (strlen($confirmar) > 72) {

        $errorConfirmar = "La contraseña supera la longitud máxima permitida.";

    } elseif ($contrasena !== $confirmar) {

        $errorConfirmar = "Las contraseñas no coinciden.";

    }


    // ACTUALIZAR ÚNICAMENTE SI NO HAY ERRORES

    if (
        $errorContrasena === ""
        && $errorConfirmar === ""
    ) {

        $hash = password_hash(
            $contrasena,
            PASSWORD_DEFAULT
        );

        $actualizar = $conexion->prepare("
            UPDATE usuarios
            SET
                claveUsuario = ?,
                tokenRecuperacion = NULL,
                expiracionTokenRecuperacion = NULL
            WHERE codUsuario = ?
              AND expiracionTokenRecuperacion > NOW()
              AND SHA2(tokenRecuperacion, 256) = ?
        ");

        $huella = $_SESSION['autorizacionesCuenta']['recuperacion']['huella'];

        $actualizar->bind_param(
            "sis",
            $hash,
            $usuario["codUsuario"],
            $huella
        );

        $actualizar->execute();

        $filasActualizadas = $actualizar->affected_rows;

        $actualizar->close();


        // EL ENLACE YA NO ES VÁLIDO

        if ($filasActualizadas !== 1) {

            $error = "El enlace ya fue utilizado o ha expirado.";

            unset(
                $_SESSION['autorizacionesCuenta']['recuperacion']
            );

        } else {

            // ELIMINAR AUTORIZACIÓN TEMPORAL

            unset(
                $_SESSION['autorizacionesCuenta']['recuperacion']
            );

            header(
                "Location: ../inicioSesion.php?clave=actualizada",
                true,
                303
            );

            exit;

        }

    }

}


// =========================
// RECUPERAR ERRORES
// =========================

$estado = terminarFormulario(
    'usuarioNOregistrado/nuevaContrasena.php',
    [
        'error' => $error,
        'errorContrasena' => $errorContrasena,
        'errorConfirmar' => $errorConfirmar
    ]
);

$error = $usuario
    ? $estado['error']
    : ($estado['error'] ?: "El enlace de recuperación es inválido o ha expirado.");

$errorContrasena = $estado['errorContrasena'];
$errorConfirmar = $estado['errorConfirmar'];

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nueva contraseña</title>

    <link rel="icon" type="image/png" href="../imagenes/logo.png">

    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/estilos.css">
    <link rel="stylesheet" href="../css/estilosRecuperacion.css">
    <link rel="stylesheet" href="../css/bootstrap-icons.css">

</head>

<body class="nuvia-recuperacion nuvia-navbar">

    <?php include __DIR__ . "/../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenedor-nueva-contrasena">

        <section class="tarjeta-nueva-contrasena">

            <h1>
                Crear nueva contraseña
            </h1>


            <!-- ERROR GENERAL -->

            <?php if ($error !== ""): ?>

                <div class="mensaje-error-recuperacion" role="alert">

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>


            <?php if ($usuario): ?>

                <form method="POST" novalidate>

                    <?= campoTokenFormulario() ?>


                    <!-- NUEVA CONTRASEÑA -->

                    <div class="campo-nueva-contrasena">

                        <label for="contrasena">
                            Nueva contraseña
                        </label>

                        <div class="grupo-contrasena">

                            <input
                                maxlength="72"
                                type="password"
                                id="contrasena"
                                name="contrasena"
                                autocomplete="new-password"
                                required
                                minlength="6"
                            >

                            <button
                                type="button"
                                class="boton-ojo-recuperacion"
                                id="boton-ojo-nueva"
                                onclick="mostrarNuevaContrasena()"
                                aria-label="Mostrar u ocultar nueva contraseña"
                            >
                                <i class="bi bi-eye"></i>
                            </button>

                        </div>


                        <?php if ($errorContrasena !== ""): ?>

                            <p class="text-danger small mt-1 mb-1 text-break" role="alert">

                                <?= htmlspecialchars($errorContrasena, ENT_QUOTES, 'UTF-8') ?>

                            </p>

                        <?php endif; ?>


                        <small class="text-muted">

                            Mínimo 6 caracteres, una letra mayúscula y un número.

                        </small>

                    </div>


                    <!-- CONFIRMAR CONTRASEÑA -->

                    <div class="campo-nueva-contrasena">

                        <label for="confirmarContrasena">
                            Repetir contraseña
                        </label>

                        <div class="grupo-contrasena">

                            <input
                                maxlength="72"
                                type="password"
                                id="confirmarContrasena"
                                name="confirmarContrasena"
                                autocomplete="new-password"
                                required
                                minlength="6"
                            >

                            <button
                                type="button"
                                class="boton-ojo-recuperacion"
                                id="boton-ojo-confirmar"
                                onclick="mostrarConfirmacionContrasena()"
                                aria-label="Mostrar u ocultar confirmación de contraseña"
                            >
                                <i class="bi bi-eye"></i>
                            </button>

                        </div>


                        <?php if ($errorConfirmar !== ""): ?>

                            <p class="text-danger small mt-1 mb-0 text-break" role="alert">

                                <?= htmlspecialchars($errorConfirmar, ENT_QUOTES, 'UTF-8') ?>

                            </p>

                        <?php endif; ?>

                    </div>


                    <!-- BOTÓN -->

                    <button
                        type="submit"
                        class="boton-cambiar-contrasena"
                    >
                        Cambiar contraseña
                    </button>

                </form>

            <?php else: ?>

                <a
                    href="enviarRecuperacion.php"
                    class="volver-login"
                >
                    Solicitar un nuevo enlace
                </a>

            <?php endif; ?>

        </section>

    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>


    <script>

        function mostrarNuevaContrasena() {

            const input =
                document.getElementById("contrasena");

            const icono =
                document.querySelector("#boton-ojo-nueva i");

            if (input.type === "password") {

                input.type = "text";
                icono.className = "bi bi-eye-slash";

            } else {

                input.type = "password";
                icono.className = "bi bi-eye";

            }

        }


        function mostrarConfirmacionContrasena() {

            const input =
                document.getElementById("confirmarContrasena");

            const icono =
                document.querySelector("#boton-ojo-confirmar i");

            if (input.type === "password") {

                input.type = "text";
                icono.className = "bi bi-eye-slash";

            } else {

                input.type = "password";
                icono.className = "bi bi-eye";

            }

        }

    </script>

    <script src="../js/bootstrap.bundle.min.js"></script>

</body>

</html>