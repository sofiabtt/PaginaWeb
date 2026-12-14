<?php

require_once __DIR__ . "/php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/php/conexionBD.php';

if (empty($_SESSION["gmailRegistro"])) {
    header("Location: registro.php");
    exit();
}


// RECUPERAR DATOS Y ERRORES DEL FORMULARIO

$datosRegistro = $_SESSION["datosRegistro"] ?? [];

unset($_SESSION["datosRegistro"]);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Registro</title>

    <link rel="stylesheet" href="css/bootstrap.min.css">

    <link rel="stylesheet" href="css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

    <link rel="icon" type="image/png" href="imagenes/logo.png">

</head>

<body class="nuvia-registro nuvia-navbar">

    <?php include("includes/navbar.php"); ?>

    <main id="contenido-principal" tabindex="-1" class="d-flex justify-content-center align-items-center">

        <section class="rectangulo-formulario">

            <h1 class="text-center mb-4 texto-negro">
                Crear Cuenta
            </h1>

            <form
                action="usuarioNOregistrado/registroUsuario.php"
                method="POST"
                novalidate
            >

                <?= campoTokenFormulario() ?>

                <div class="mb-4">

                    <!-- =========================
                         NOMBRE Y APELLIDO
                    ========================== -->

                    <label
                        for="nombreApellido"
                        class="form-label texto-negro"
                    >
                        Ingrese Nombre y Apellido:
                    </label>

                    <input
                        maxlength="100"
                        type="text"
                        class="form-control <?= !empty($datosRegistro['errorNombre']) ? 'is-invalid' : '' ?>"
                        id="nombreApellido"
                        name="nombreApellido"
                        placeholder="Ej.: María Pérez"
                        autocomplete="name"
                        value="<?= htmlspecialchars($datosRegistro['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                    <?php if (!empty($datosRegistro["errorNombre"])): ?>

                        <p
                            id="error-nombre"
                            class="text-danger small mt-1 mb-0 text-break"
                            role="alert"
                        >
                            <?= htmlspecialchars($datosRegistro["errorNombre"], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    <?php endif; ?>


                    <!-- =========================
                         TELÉFONO
                    ========================== -->

                    <label
                        for="telefono"
                        class="form-label texto-negro mt-3"
                    >
                        Ingrese Teléfono:
                    </label>

                    <div class="input-group">

                        <input
                            minlength="2"
                            pattern="\+[1-9][0-9]{0,2}"
                            type="tel"
                            class="form-control text-center"
                            id="prefijo"
                            name="prefijo"
                            style="max-width: 75px;"
                            value="<?= htmlspecialchars($datosRegistro['prefijo'] ?? '+54', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="4"
                            aria-label="Prefijo internacional"
                            autocomplete="tel-country-code"
                            required
                        >

                        <input
                            minlength="6"
                            pattern="[0-9]{6,14}"
                            type="tel"
                            class="form-control"
                            id="telefono"
                            name="telefono"
                            placeholder="Ej.: 93411234567"
                            maxlength="14"
                            inputmode="numeric"
                            autocomplete="tel-national"
                            value="<?= htmlspecialchars($datosRegistro['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >

                    </div>

                    <?php if (!empty($datosRegistro["errorTelefono"])): ?>

                        <p
                            id="error-telefono"
                            class="text-danger small mt-1 mb-0 text-break"
                            role="alert"
                        >
                            <?= htmlspecialchars($datosRegistro["errorTelefono"], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    <?php endif; ?>

                    <small class="text-muted">
                        Incluya el código de área.
                    </small>


                    <!-- =========================
                         CONTRASEÑA
                    ========================== -->

                    <div class="mt-3">

                        <label
                            for="contrasena"
                            class="form-label texto-negro"
                        >
                            Contraseña:
                        </label>

                    </div>

                    <div class="grupo-contrasena">

                        <input
                            maxlength="72"
                            type="password"
                            class="form-control"
                            id="contrasena"
                            name="contrasena"
                            minlength="6"
                            autocomplete="new-password"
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

                    <?php if (!empty($datosRegistro["errorContrasena"])): ?>

                        <p
                            id="error-contrasena"
                            class="text-danger small mt-1 mb-0 text-break"
                            role="alert"
                        >
                            <?= htmlspecialchars($datosRegistro["errorContrasena"], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    <?php endif; ?>

                    <small class="text-muted">
                        Mínimo 6 caracteres, una letra mayúscula y un número.
                    </small>

                </div>


                <!-- =========================
                     BOTONES
                ========================== -->

                <div class="d-flex justify-content-between align-items-end gap-3 flex-wrap">

                    <div>

                        <p class="texto-registro mb-1 texto-negro">
                            ¿Desea volver?
                        </p>

                        <a
                            href="registro.php"
                            class="btn btn-outline-primary"
                        >
                            Atrás
                        </a>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Continuar
                    </button>

                </div>

            </form>

        </section>


        <!-- BOTÓN INICIO -->

        <a href="index.php" class="boton-atras">
            ← Inicio
        </a>

    </main>

    <?php include("includes/footer.php"); ?>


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