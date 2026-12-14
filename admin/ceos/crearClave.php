<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../php/formularios.php";
prepararFormulario('admin/ceos/crearClave.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/enlacesCuenta.php";

$ceo = autorizarEnlaceCuenta(
    $conexion,
    'claveCeo',
    'admin/ceos/crearClave.php'
);

$error = "";
$errorNuevaClave = "";
$errorRepetirClave = "";

if (!$ceo) {

    $error = "El enlace no es válido, ha vencido o ya fue utilizado.";

}

// GUARDAR NUEVA CONTRASEÑA

if ($_SERVER["REQUEST_METHOD"] === "POST" && $ceo) {

    $nuevaClave = $_POST["nuevaClave"] ?? "";
    $repetirClave = $_POST["repetirClave"] ?? "";

    // VALIDAR NUEVA CONTRASEÑA

    $errorNuevaClave = validarContrasena($nuevaClave);

    // VALIDAR CONFIRMACIÓN

    if ($repetirClave === "") {

        $errorRepetirClave = "Debe repetir la contraseña.";

    } elseif (strlen($repetirClave) > 72) {

        $errorRepetirClave = "La contraseña no puede superar los 72 bytes.";

    } elseif ($nuevaClave !== $repetirClave) {

        $errorRepetirClave = "Las contraseñas no coinciden.";

    }

    // CONTINUAR SI NO HAY ERRORES

    if (
        $errorNuevaClave === ""
        && $errorRepetirClave === ""
    ) {

        $claveHash = password_hash(
            $nuevaClave,
            PASSWORD_DEFAULT
        );

        if (
            crearClaveCeo(
                $conexion,
                $ceo["codUsuario"],
                $claveHash
            )
        ) {

            unset($_SESSION['autorizacionesCuenta']['claveCeo']);

            header(
                'Location: ' . urlApp('inicioSesion.php?clave=actualizada'),
                true,
                303
            );

            exit;

        } else {

            unset($_SESSION['autorizacionesCuenta']['claveCeo']);

            $error = "No se pudo guardar la contraseña. El enlace puede haber vencido o dejado de ser válido.";

        }

    }

}

// RECUPERAR ERRORES SIN CONSERVAR CONTRASEÑAS

$estado = terminarFormulario(
    'admin/ceos/crearClave.php',
    [
        'error' => $error,
        'errorNuevaClave' => $errorNuevaClave,
        'errorRepetirClave' => $errorRepetirClave
    ]
);

$error = $estado['error'];
$errorNuevaClave = $estado['errorNuevaClave'];
$errorRepetirClave = $estado['errorRepetirClave'];

if (!$ceo && $error === "") {

    $error = "El enlace no es válido, ha vencido o ya fue utilizado.";

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">

    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

</head>

<body class="nuvia-registro nuvia-navbar">

    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="d-flex justify-content-center align-items-center">

        <section class="rectangulo-formulario">

            <?php if (!$ceo) { ?>

                <h1 class="text-center mb-4 texto-negro">

                    Enlace no válido

                </h1>

                <div class="alert alert-danger text-center">

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

                <p class="text-center texto-negro">

                    Contactá al administrador para solicitar un nuevo enlace de activación.

                </p>

                <div class="text-center mt-4">

                    <a
                        href="../../inicioSesion.php"
                        class="btn btn-primary"
                    >

                        Volver al inicio de sesión

                    </a>

                </div>

            <?php } else { ?>

                <h1 class="text-center mb-4 texto-negro">

                    Crear contraseña

                </h1>

                <p class="text-center texto-negro mb-4">

                    Hola

                    <strong>

                        <?= htmlspecialchars($ceo["nombreUsuario"], ENT_QUOTES, 'UTF-8') ?>

                    </strong>.

                </p>

                <p class="text-center texto-registro texto-negro mb-4">

                    Creá una contraseña para acceder a tu cuenta.

                </p>

                <?php if ($error !== "") { ?>

                    <div class="alert alert-danger text-center mb-3">

                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                    </div>

                <?php } ?>

                <form method="POST" novalidate>

                    <?= campoTokenFormulario() ?>

                    <!-- NUEVA CONTRASEÑA -->

                    <div class="mb-4">

                        <label
                            for="nuevaClave"
                            class="form-label texto-negro"
                        >

                            Nueva contraseña:

                        </label>

                        <div class="barra-contra">

                            <input
                                type="password"
                                class="form-control"
                                id="nuevaClave"
                                name="nuevaClave"
                                placeholder="Ingrese una contraseña"
                                minlength="6"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="boton-ojo"
                                onclick="mostrarContrasena('nuevaClave', 'boton-ojo-nueva')"
                                id="boton-ojo-nueva"
                                aria-label="Mostrar u ocultar contraseña"
                            >

                                <i class="bi bi-eye"></i>

                            </button>

                        </div>

                        <?php if ($errorNuevaClave !== "") { ?>

                            <div class="text-danger small fw-semibold mt-1 text-break">

                                <?= htmlspecialchars($errorNuevaClave, ENT_QUOTES, 'UTF-8') ?>

                            </div>

                        <?php } ?>

                    </div>

                    <!-- REPETIR CONTRASEÑA -->

                    <div class="mb-4">

                        <label
                            for="repetirClave"
                            class="form-label texto-negro"
                        >

                            Repetir contraseña:

                        </label>

                        <div class="barra-contra">

                            <input
                                type="password"
                                class="form-control"
                                id="repetirClave"
                                name="repetirClave"
                                placeholder="Repita su contraseña"
                                minlength="6"
                                maxlength="72"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="boton-ojo"
                                onclick="mostrarContrasena('repetirClave', 'boton-ojo-repetir')"
                                id="boton-ojo-repetir"
                                aria-label="Mostrar u ocultar contraseña"
                            >

                                <i class="bi bi-eye"></i>

                            </button>

                        </div>

                        <?php if ($errorRepetirClave !== "") { ?>

                            <div class="text-danger small fw-semibold mt-1 text-break">

                                <?= htmlspecialchars($errorRepetirClave, ENT_QUOTES, 'UTF-8') ?>

                            </div>

                        <?php } ?>

                    </div>

                    <!-- REQUISITOS -->

                    <p class="text-muted text-center mb-3" style="font-size: 12px;">

                        La contraseña debe tener mínimo 6 caracteres,
                        una letra mayúscula y un número.

                    </p>

                    <div class="text-center">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Crear contraseña

                        </button>

                    </div>

                </form>

            <?php } ?>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

    <script>

        function mostrarContrasena(idInput, idBoton) {

            const input = document.getElementById(idInput);

            const icono = document.querySelector("#" + idBoton + " i");

            if (input.type === "password") {

                input.type = "text";

                icono.className = "bi bi-eye-slash";

            } else {

                input.type = "password";

                icono.className = "bi bi-eye";

            }

        }

    </script>

</body>

</html>