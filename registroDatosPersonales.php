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

    <main class="d-flex justify-content-center align-items-center">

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

                    <div class="d-flex align-items-center gap-2">

                        <label
                            for="nombreApellido"
                            class="form-label texto-negro mb-0"
                        >
                            Ingrese Nombre y Apellido:
                        </label>

                        <span
                            id="error-nombre"
                            class="alerta-en-rojo"
                        >
                            <?php if (!empty($datosRegistro["errorNombre"])): ?>

                                Ingrese nombre y apellido válidos *

                            <?php endif; ?>
                        </span>

                    </div>

                    <input
                        maxlength="100"
                        type="text"
                        class="form-control"
                        id="nombreApellido"
                        name="nombreApellido"
                        placeholder="Ej.: María Pérez"
                        value="<?= htmlspecialchars($datosRegistro['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >


                    <!-- =========================
                         TELÉFONO
                    ========================== -->

                    <div class="d-flex align-items-center gap-2 mt-3">

                        <label
                            for="telefono"
                            class="form-label texto-negro mb-0"
                        >
                            Ingrese Teléfono:
                        </label>

                        <span
                            id="error-telefono"
                            class="alerta-en-rojo"
                        >
                            <?php if (!empty($datosRegistro["errorTelefono"])): ?>

                                Teléfono inválido *

                            <?php endif; ?>
                        </span>

                    </div>

                    <div class="input-group">

                        <input
                            type="tel"
                            class="form-control text-center"
                            id="prefijo"
                            name="prefijo"
                            style="max-width: 75px;"
                            value="<?= htmlspecialchars($datosRegistro['prefijo'] ?? '+54', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="4"
                            aria-label="Prefijo internacional"
                            required
                        >

                        <input
                            type="tel"
                            class="form-control"
                            id="telefono"
                            name="telefono"
                            placeholder="Ej.: 93411234567"
                            maxlength="14"
                            inputmode="numeric"
                            value="<?= htmlspecialchars($datosRegistro['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >

                    </div>

                    <small class="text-muted">
                        Incluya el código de área.
                    </small>


                    <!-- =========================
                         CONTRASEÑA
                    ========================== -->

                    <div class="d-flex align-items-center gap-2 mt-3">

                        <label
                            for="contrasena"
                            class="form-label texto-negro mb-0"
                        >
                            Contraseña:
                        </label>

                        <span
                            id="error-contrasena"
                            class="alerta-en-rojo"
                        >
                            <?php if (!empty($datosRegistro["errorContrasena"])): ?>

                                Contraseña inválida *

                            <?php endif; ?>
                        </span>

                    </div>

                    <div class="grupo-contrasena">

                        <input
                            type="password"
                            class="form-control"
                            id="contrasena"
                            name="contrasena"
                            minlength="6"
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

                    <small class="text-muted">
                        Mínimo 6 caracteres, una letra mayúscula y un número.
                    </small>

                </div>


                <!-- =========================
                     BOTONES
                ========================== -->

                <div class="d-flex justify-content-between align-items-end gap-3">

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

        <a
            href="index.php"
            class="boton-atras"
        >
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

            const icono =
                document.querySelector("#boton-ojo i");

            if (input.type === "password") {

                input.type = "text";

                icono.className =
                    "bi bi-eye-slash";

            } else {

                input.type = "password";

                icono.className =
                    "bi bi-eye";

            }

        }

    </script>

    <script src="js/bootstrap.bundle.min.js"></script>

</body>

</html>