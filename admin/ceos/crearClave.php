<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../../php/conexionBD.php";
include "../../php/consultasCeos.php";

// COMPROBAR QUE HAYA TOKEN

if (!isset($_GET["token"]) && !isset($_POST["token"])) {

    echo "Enlace inválido.";

    exit();

}

// Tomamos el token de la URL o del formulario

$token = $_GET["token"] ?? $_POST["token"];


// BUSCAR EL CEO

$ceo = obtenerCeoPorToken($conexion, $token);

if ($ceo === null) {

    echo "El enlace no es válido o ya fue utilizado.";

    exit();

}

// COMPROBAR VENCIMIENTO

if (
    empty($ceo["fechaVerificacion"]) ||
    strtotime($ceo["fechaVerificacion"]) < time()
) {

    echo "El enlace ha vencido. Solicite al administrador un nuevo enlace.";

    exit();

}

// GUARDAR NUEVA CONTRASEÑA

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nuevaClave = $_POST["nuevaClave"];

    $repetirClave = $_POST["repetirClave"];

    // Comprobar que no estén vacías

    if (
        empty($nuevaClave) ||
        empty($repetirClave)
    ) {

        $error = "Debe completar ambos campos.";

    }

    // Comprobar que coincidan

    elseif ($nuevaClave !== $repetirClave) {

        $error = "Las contraseñas no coinciden.";

    } elseif (
        validarContrasena($nuevaClave) !== "" ||
        !preg_match('/[A-Z]/', $nuevaClave) ||
        !preg_match('/[0-9]/', $nuevaClave)
    ) {

        $error = "La contraseña debe tener entre 6 y 72 bytes, una letra mayúscula y un número.";

    }

    else {
        // ENCRIPTAR CONTRASEÑA

        $claveHash = password_hash(
            $nuevaClave,
            PASSWORD_DEFAULT
        );

        // ACTUALIZAR CEO

        if (
            crearClaveCeo(
                $conexion,
                $ceo["codUsuario"],
                $claveHash
            )
        ) {

            $exito = true;

        } else {

            $error = "No se pudo guardar la contraseña.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>
    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css" >

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body class="nuvia-registro nuvia-navbar">

    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="d-flex justify-content-center align-items-center">

        <?php if (isset($exito)) { ?>

            <section class="rectangulo-formulario formulario-exito">


                <div class="text-center">

                    <h1 class="mb-4 texto-negro">

                        ¡Contraseña creada!

                    </h1>

                    <p class="texto-negro mb-4">

                        Tu contraseña fue creada
                        correctamente.

                    </p>

                    <p class="texto-negro">

                        Ya podés utilizar tu cuenta
                        de CEO.

                    </p>

                    <div class="text-center mt-4">

                        <a
                            href="../../inicioSesion.php"
                            class="btn btn-primary"
                        >

                            Iniciar sesión

                        </a>

                    </div>

                </div>

            </section>

        <?php } else { ?>

            <section class="rectangulo-formulario">

                <h1 class="text-center mb-4 texto-negro">

                    Crear contraseña

                </h1>

                <p class="text-center texto-negro mb-4">

                    Hola

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $ceo["nombreUsuario"]
                        );
                        ?>

                    </strong>.

                </p>


                <p class="text-center texto-registro texto-negro mb-4">

                    Creá una contraseña para
                    acceder a tu cuenta.

                </p>


                <?php if (isset($error)) { ?>

                    <div class="alerta-en-rojo text-center mb-3">

                        <?php echo htmlspecialchars($error); ?>

                    </div>

                <?php } ?>


                <form method="POST">
                    <?= campoTokenFormulario() ?>

                    <!-- TOKEN -->

                    <input
                        type="hidden"
                        name="token"
                        value="<?php echo htmlspecialchars($token); ?>"
                    >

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
                                required
                            >

                            <button
                                type="button"
                                class="boton-ojo"
                                onclick="mostrarContrasena('nuevaClave', 'boton-ojo-nueva')"
                                id="boton-ojo-nueva"
                            >

                                <i class="bi bi-eye"></i>

                            </button>

                        </div>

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
                                required
                            >

                            <button
                                type="button"
                                class="boton-ojo"
                                onclick="mostrarContrasena('repetirClave', 'boton-ojo-repetir')"
                                id="boton-ojo-repetir"
                            >
                                <i class="bi bi-eye"></i>
                            </button>

                        </div>

                    </div>

                    <!-- REQUISITOS DE CONTRASEÑA -->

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

            </section>

        <?php } ?>


    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

    <!-- MOSTRAR / OCULTAR CONTRASEÑA -->

    <script>

        function mostrarContrasena(idInput, idBoton) {

            const input =
                document.getElementById(idInput);

            const icono =
                document.querySelector("#" + idBoton + " i");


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

</body>

</html>