<?php
require_once __DIR__ . "/php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/php/conexionBD.php';

require_once __DIR__ . '/php/formularios.php';
prepararFormulario('registro.php');
$gmail = $_POST['gmail'] ?? '';
$error = terminarFormulario('registro.php', ['error' => ''])['error'];

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
                action="php/validarRegistro.php"
                method="POST"
                novalidate
            >
                <?= campoTokenFormulario() ?>

                <div class="mb-4">

                    <div class="d-flex align-items-center gap-3">

                        <label
                            for="gmail"
                            class="form-label texto-negro mb-0"
                        >
                            Ingrese mail:
                        </label>

                        <span class="alerta-en-rojo">

                            <?php if ($error === "usuario_existente"): ?>

                                Este correo ya está registrado *

                            <?php elseif ($error === "correo_invalido"): ?>

                                Ingrese un correo válido *

                            <?php elseif ($error === "correo_vacio"): ?>

                                Ingrese su correo *

                            <?php endif; ?>

                        </span>

                    </div>

                    <input maxlength="100"
                        type="email"
                        class="form-control"
                        id="gmail"
                        name="gmail"
                        placeholder="nombreapellido@gmail.com"
                        value="<?= htmlspecialchars($gmail, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>

                <div class="d-flex justify-content-between align-items-end gap-3">

                    <div>

                        <p class="texto-registro mb-1 texto-negro">
                            ¿Ya tienes cuenta?
                        </p>

                        <a
                            href="inicioSesion.php"
                            class="btn btn-outline-primary"
                        >
                            Inicio Sesión
                        </a>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Continuar
                    </button>

                </div>

            </form>

        </section>

        <a href="index.php" class="boton-atras">
            ← Inicio
        </a>

    </main>

    <?php include "includes/footer.php"; ?>

    <script src="js/bootstrap.bundle.min.js"></script>

</body>

</html>