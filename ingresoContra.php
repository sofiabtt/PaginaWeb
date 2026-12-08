<?php
require_once __DIR__ . "/php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/php/conexionBD.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// SI EL USUARIO YA INICIÓ SESIÓN

if (isset($_SESSION["codUsuario"])) {

    header("Location: " . urlApp("index.php"));

    exit();
}


// VERIFICAR QUE HAYA COMPLETADO EL PASO ANTERIOR

$gmail = $_SESSION["gmailIngreso"] ?? "";

if (!is_string($gmail) || !filter_var($gmail, FILTER_VALIDATE_EMAIL)) {

    header("Location: " . urlApp("inicioSesion.php"));

    exit();
}


$error = $_GET["error"] ?? "";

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

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body class="nuvia-registro nuvia-navbar">

    <?php include("includes/navbar.php"); ?>

    <main class="d-flex justify-content-center align-items-center">

        <section class="rectangulo-formulario">

            <h1 class="text-center mb-4 texto-negro">
                Inicio de sesión
            </h1>

            <form
                action="php/validarContra.php"
                method="POST"
                novalidate
            >
                <?= campoTokenFormulario() ?>

                <div class="mb-4">

                    <div class="d-flex align-items-center gap-2">

                        <label
                            for="contrasena"
                            class="form-label texto-negro mb-0"
                        >
                            Ingrese Contraseña:
                        </label>

                        <span class="alerta-en-rojo">

                            <?php if ($error === "contrasena_vacia"): ?>

                                Ingrese su contraseña *

                            <?php elseif ($error === "contrasena"): ?>

                                Contraseña incorrecta *

                            <?php endif; ?>

                        </span>

                    </div>

                    <div class="grupo-contrasena">

                        <input
                            type="password"
                            class="form-control"
                            id="contrasena"
                            name="contrasena"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="boton-ojo"
                            onclick="mostrarContrasena()"
                            id="boton-ojo"
                            aria-label="Mostrar u ocultar contraseña"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>


                    <?php if ($error === "no_verificado"): ?>

                        <p class="text-danger mt-2 mb-0">
                            Primero verificá tu cuenta desde el enlace
                            que enviamos a tu correo.
                        </p>

                    <?php endif; ?>

                </div>


                <div class="d-flex justify-content-between align-items-end gap-3">

                    <div>

                        <p class="texto-registro mb-1 texto-negro">
                            Olvidé la contraseña
                        </p>

                        <a
                            href="usuarioNOregistrado/enviarRecuperacion.php"
                            class="btn btn-outline-primary"
                        >
                            Recuperar
                        </a>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Continuar
                    </button>

                </div>

            </form>

        </section>

        <a href="inicioSesion.php" class="boton-atras">
            ← Atrás
        </a>

    </main>

    <?php include "includes/footer.php"; ?>


    <script>

        function mostrarContrasena() {

            const input = document.getElementById("contrasena");

            const icono = document.querySelector("#boton-ojo i");

            if (input.type === "password") {

                input.type = "text";

                icono.className = "bi bi-eye-slash";

            } else {

                input.type = "password";

                icono.className = "bi bi-eye";

            }

        }

    </script>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>