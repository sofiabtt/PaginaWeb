<?php
require_once __DIR__ . "/php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/php/conexionBD.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION["codUsuario"])) {
    header("Location: index.php");
    exit();
}

require_once __DIR__ . '/php/formularios.php';

prepararFormulario('inicioSesion.php');

$gmail = $_POST['gmail'] ?? '';

if (!is_string($gmail)) {
    $gmail = '';
}

$estado = terminarFormulario('inicioSesion.php', [
    'error' => '',
    'errorGmail' => '',
    'errorContrasena' => ''
]);

$error = $estado['error'];
$errorGmail = $estado['errorGmail'];
$errorContrasena = $estado['errorContrasena'];

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Inicio de Sesión</title>

    <link rel="stylesheet" href="css/bootstrap.min.css">

    <link rel="stylesheet" href="css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

    <link rel="icon" type="image/png" href="imagenes/logo.png">

</head>

<body class="nuvia-registro nuvia-navbar nuvia-ingreso">

    <?php if (isset($_GET["registro"]) && $_GET["registro"] === "pendiente") { ?>

        <div class="alert alert-success position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 20;">
            Te enviamos un enlace por correo. Abrilo para validar tu cuenta.
        </div>

    <?php } ?>


    <?php if (isset($_GET["verificacion"]) && $_GET["verificacion"] === "correcta") { ?>

        <div class="alert alert-success position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 20;">
            Tu cuenta fue verificada. Ya podés iniciar sesión.
        </div>

    <?php } ?>


    <?php if (isset($_GET["verificacion"]) && in_array($_GET["verificacion"], ["invalida", "vencida"], true)) { ?>

        <div class="alert alert-danger position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 20;">
            El enlace de verificación es inválido o venció.
        </div>

    <?php } ?>


    <?php if (isset($_GET["clave"]) && $_GET["clave"] === "actualizada") { ?>

        <div class="alert alert-success position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 20;">
            La contraseña se actualizó. Ya podés iniciar sesión.
        </div>

    <?php } ?>


    <?php include("includes/navbar.php"); ?>

    <main id="contenido-principal" tabindex="-1" class="d-flex justify-content-center align-items-center">

        <section class="rectangulo-formulario">

            <h1 class="text-center mb-4 texto-negro">
                Inicio de sesión
            </h1>

            <form action="php/validarIngreso.php" method="POST" novalidate>

                <?= campoTokenFormulario() ?>

                <?php if ($error !== ""): ?>

                    <p class="text-danger mb-3 text-break" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </p>

                <?php endif; ?>


                <!-- CORREO ELECTRÓNICO -->

                <div class="mb-3">

                    <label for="gmail" class="form-label texto-negro">
                        Correo electrónico
                    </label>

                    <input
                        type="email"
                        class="form-control <?= $errorGmail !== '' ? 'is-invalid' : '' ?>"
                        id="gmail"
                        name="gmail"
                        maxlength="100"
                        autocomplete="username"
                        placeholder="nombreapellido@gmail.com"
                        value="<?= htmlspecialchars($gmail, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $errorGmail !== '' ? 'aria-invalid="true" aria-describedby="errorGmail"' : '' ?>
                        required
                    >

                    <?php if ($errorGmail !== ''): ?>

                        <p id="errorGmail" class="text-danger small mt-1 mb-0 text-break" role="alert">
                            <?= htmlspecialchars($errorGmail, ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    <?php endif; ?>

                </div>


                <!-- CONTRASEÑA -->

                <div class="mb-3">

                    <label for="contrasena" class="form-label texto-negro">
                        Contraseña
                    </label>

                    <div class="grupo-contrasena">

                        <input
                            type="password"
                            class="form-control"
                            id="contrasena"
                            name="contrasena"
                            maxlength="72"
                            autocomplete="current-password"
                            <?= $errorContrasena !== '' ? 'aria-invalid="true" aria-describedby="errorContrasena"' : '' ?>
                            required
                        >

                        <button
                            type="button"
                            class="boton-ojo"
                            onclick="mostrarContrasena()"
                            id="boton-ojo"
                            aria-label="Mostrar contraseña"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>

                    </div>

                    <?php if ($errorContrasena !== ''): ?>

                        <p id="errorContrasena" class="text-danger small mt-1 mb-0 text-break" role="alert">
                            <?= htmlspecialchars($errorContrasena, ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    <?php endif; ?>

                </div>


                <!-- RECUPERACIÓN DE CONTRASEÑA -->

                <a href="usuarioNOregistrado/enviarRecuperacion.php" class="enlace-recuperacion">
                    Olvidé mi contraseña
                </a>


                <!-- BOTONES -->

                <div class="acciones-ingreso mt-4">

                    <div>

                        <p class="texto-registro mb-1 texto-negro">
                            ¿No estás registrado?
                        </p>

                        <a href="registro.php" class="btn btn-outline-primary">
                            Registrarse
                        </a>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Ingresar
                    </button>

                </div>

            </form>

        </section>

        <a href="index.php" class="boton-atras">
            ← Inicio
        </a>

    </main>

    <?php include "includes/footer.php"; ?>


    <script>

        // =========================
        // MOSTRAR / OCULTAR CONTRASEÑA
        // =========================

        function mostrarContrasena() {

            const input =
                document.getElementById("contrasena");

            const boton =
                document.getElementById("boton-ojo");

            const icono =
                boton.querySelector("i");

            if (input.type === "password") {

                input.type = "text";

                icono.className = "bi bi-eye-slash";

                boton.setAttribute(
                    "aria-label",
                    "Ocultar contraseña"
                );

            } else {

                input.type = "password";

                icono.className = "bi bi-eye";

                boton.setAttribute(
                    "aria-label",
                    "Mostrar contraseña"
                );

            }

        }

    </script>

    <script src="js/bootstrap.bundle.min.js"></script>

</body>

</html>