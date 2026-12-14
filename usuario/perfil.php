<?php

require_once __DIR__ . "/../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../php/formularios.php";
prepararFormulario("usuario/perfil.php");

require_once __DIR__ . "/../includes/verificarRol.php";
verificarRol("usuario");

require_once __DIR__ . "/../php/conexionBD.php";
require_once __DIR__ . "/../php/consultasUsuarios.php";


// OBTENER DATOS DEL USUARIO

$codUsuario = (int) $_SESSION["codUsuario"];

$usuario = obtenerUsuario(
    $conexion,
    $codUsuario
);

if (!$usuario) {

    exit("No se pudo obtener la información de la cuenta.");

}


// VALORES INICIALES

$nombre = $usuario["nombreUsuario"];

$email = $usuario["emailUsuario"];

$telefono = $usuario["telefonoUsuario"];

$errores = [];

$mensaje = "";

$error = false;


// PROCESAR FORMULARIO

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombreUsuario"] ?? "");

    $email = trim($_POST["emailUsuario"] ?? "");

    $telefono = trim($_POST["telefonoUsuario"] ?? "");

    $claveActual = $_POST["claveActual"] ?? "";

    $claveNueva = $_POST["claveNueva"] ?? "";

    $confirmarClave = $_POST["confirmarClave"] ?? "";


    // VALIDAR NOMBRE

    $validacion = validarNombre($nombre);

    if ($validacion !== "") {

        $errores["nombre"] = $validacion;

    }


    // VALIDAR EMAIL

    $validacion = validarEmail($email);

    if ($validacion !== "") {

        $errores["email"] = $validacion;

    } else {

        $existente = obtenerUsuarioPorEmail(
            $conexion,
            $email
        );

        if (
            $existente
            && (int) $existente["codUsuario"] !== $codUsuario
        ) {

            $errores["email"] =
                "Ese correo electrónico ya está en uso.";

        }

    }


    // VALIDAR TELÉFONO

    $validacion = validarTelefono($telefono);

    if ($validacion !== "") {

        $errores["telefono"] = $validacion;

    }


    // DETERMINAR CAMBIOS SENSIBLES

    $cambiaEmail =
        $email !== $usuario["emailUsuario"];

    $cambiaClave =
        $claveNueva !== ""
        || $confirmarClave !== "";


    // VALIDAR CONTRASEÑA ACTUAL

    if ($cambiaEmail || $cambiaClave) {

        if ($claveActual === "") {

            $errores["claveActual"] =
                "Ingresá tu contraseña actual.";

        } elseif (strlen($claveActual) > 72) {

            $errores["claveActual"] =
                "La contraseña actual no es válida.";

        }

    }


    // VALIDAR NUEVA CONTRASEÑA

    if ($cambiaClave) {

        if ($claveNueva === "") {

            $errores["claveNueva"] =
                "Ingresá la nueva contraseña.";

        } else {

            $validacion = validarContrasena($claveNueva);

            if ($validacion !== "") {

                $errores["claveNueva"] = $validacion;

            }

        }


        // VALIDAR CONFIRMACIÓN

        if ($confirmarClave === "") {

            $errores["confirmarClave"] =
                "Confirmá la nueva contraseña.";

        } elseif (strlen($confirmarClave) > 72) {

            $errores["confirmarClave"] =
                "La confirmación supera la longitud permitida.";

        } elseif ($claveNueva !== $confirmarClave) {

            $errores["confirmarClave"] =
                "Las contraseñas no coinciden.";

        }

    }


    // ACTUALIZAR PERFIL

    if (empty($errores)) {

        try {

            $resultado = actualizarPerfilCuenta(
                $conexion,
                $codUsuario,
                $nombre,
                $email,
                $telefono,
                $claveActual,
                $claveNueva,
                "usuario"
            );

            switch ($resultado) {

                case "correcto":

                    $_SESSION["nombreUsuario"] = $nombre;

                    $_SESSION["emailUsuario"] = $email;

                    if ($cambiaEmail || $cambiaClave) {

                        session_regenerate_id(true);

                    }

                    header(
                        "Location: perfil.php?actualizado=1",
                        true,
                        303
                    );

                    exit();


                case "claveRequerida":

                    $errores["claveActual"] =
                        "Ingresá tu contraseña actual.";

                    break;


                case "claveIncorrecta":

                    $errores["claveActual"] =
                        "La contraseña actual es incorrecta.";

                    break;


                case "emailDuplicado":

                    $errores["email"] =
                        "Ese correo electrónico ya está en uso.";

                    break;


                default:

                    $mensaje =
                        "No se pudieron actualizar los datos.";

                    $error = true;

                    break;

            }

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $mensaje =
                "Ocurrió un error al actualizar los datos.";

            $error = true;

        }

    }


    // LIMITAR LOS VALORES CONSERVADOS

    $nombre = mb_substr($nombre, 0, 100);

    $email = mb_substr($email, 0, 100);

    $telefono = mb_substr($telefono, 0, 16);

}


// RECUPERAR FORMULARIO DESPUÉS DE LA REDIRECCIÓN

extract(
    terminarFormulario(
        "usuario/perfil.php",
        [

            "nombre" => $nombre,

            "email" => $email,

            "telefono" => $telefono,

            "errores" => $errores,

            "mensaje" => $mensaje,

            "error" => $error

        ],
        []
    ),
    EXTR_OVERWRITE
);


// MENSAJE DE ACTUALIZACIÓN

if (
    ($_GET["actualizado"] ?? "") === "1"
    && empty($errores)
    && !$error
) {

    $mensaje = "Los datos se actualizaron correctamente.";

}


// ESCAPAR CONTENIDO

function hPerfilUsuario($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Mi perfil</title>

    <link
        rel="icon"
        type="image/png"
        href="<?= hPerfilUsuario(urlApp('imagenes/logo.png')) ?>"
    >

    <link
        rel="stylesheet"
        href="<?= hPerfilUsuario(urlApp('css/bootstrap.min.css')) ?>"
    >

    <link
        rel="stylesheet"
        href="<?= hPerfilUsuario(urlApp('css/bootstrap-icons.css')) ?>"
    >

    <link
        rel="stylesheet"
        href="<?= hPerfilUsuario(urlApp('css/estilos.css')) ?>"
    >

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . "/../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Mi perfil</h1>

                <p>Gestioná tus datos personales.</p>

            </div>

        </section>


        <!-- MENSAJES -->

        <?php if ($mensaje !== ""): ?>

            <div
                class="alert <?= $error
                    ? "alert-danger"
                    : "alert-success" ?>"
                role="alert"
            >

                <?= hPerfilUsuario($mensaje) ?>

            </div>

        <?php endif; ?>


        <!-- PERFIL -->

        <section class="container-fluid px-0">

            <div class="card border-0 shadow-sm mx-auto tarjeta-perfil">

                <div class="card-body text-center p-4 p-md-5">

                    <div class="icono rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">

                        <i class="bi bi-person-fill"></i>

                    </div>

                    <h2 class="text-muted mb-4">

                        Mi perfil

                    </h2>

                    <p class="text-muted mb-4">

                        Gestioná la información de tu cuenta.

                    </p>


                    <!-- FORMULARIO -->

                    <form
                        method="POST"
                        action="perfil.php"
                        class="text-start"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>


                        <!-- DATOS PERSONALES -->

                        <div class="row g-4">


                            <!-- NOMBRE -->

                            <div class="col-md-6">

                                <label
                                    for="nombreUsuario"
                                    class="form-label fw-semibold"
                                >

                                    Nombre

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-person"></i>

                                    </span>

                                    <input
                                        type="text"
                                        maxlength="100"
                                        class="form-control <?= isset($errores["nombre"]) ? "is-invalid" : "" ?>"
                                        id="nombreUsuario"
                                        name="nombreUsuario"
                                        value="<?= hPerfilUsuario($nombre) ?>"
                                        required
                                    >

                                </div>

                                <?php if (isset($errores["nombre"])): ?>

                                    <small class="text-danger d-block">

                                        <?= hPerfilUsuario($errores["nombre"]) ?>

                                    </small>

                                <?php endif; ?>

                            </div>


                            <!-- EMAIL -->

                            <div class="col-md-6">

                                <label
                                    for="emailUsuario"
                                    class="form-label fw-semibold"
                                >

                                    Email

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-envelope"></i>

                                    </span>

                                    <input
                                        type="email"
                                        maxlength="100"
                                        class="form-control <?= isset($errores["email"]) ? "is-invalid" : "" ?>"
                                        id="emailUsuario"
                                        name="emailUsuario"
                                        value="<?= hPerfilUsuario($email) ?>"
                                        required
                                    >

                                </div>

                                <?php if (isset($errores["email"])): ?>

                                    <small class="text-danger d-block">

                                        <?= hPerfilUsuario($errores["email"]) ?>

                                    </small>

                                <?php endif; ?>

                            </div>


                            <!-- TELÉFONO -->

                            <div class="col-md-6">

                                <label
                                    for="telefonoUsuario"
                                    class="form-label fw-semibold"
                                >

                                    Teléfono

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-telephone"></i>

                                    </span>

                                    <input
                                        type="tel"
                                        minlength="6"
                                        maxlength="16"
                                        pattern="\+?[1-9][0-9]{5,14}"
                                        class="form-control <?= isset($errores["telefono"]) ? "is-invalid" : "" ?>"
                                        id="telefonoUsuario"
                                        name="telefonoUsuario"
                                        placeholder="Ej.: +5493411234567"
                                        value="<?= hPerfilUsuario($telefono) ?>"
                                        required
                                    >

                                </div>

                                <?php if (isset($errores["telefono"])): ?>

                                    <small class="text-danger d-block">

                                        <?= hPerfilUsuario($errores["telefono"]) ?>

                                    </small>

                                <?php endif; ?>

                                <small class="text-muted">

                                    Incluya el prefijo internacional
                                    y el código de área.

                                </small>

                            </div>

                        </div>


                        <hr class="my-4">


                        <!-- SEGURIDAD -->

                        <h3 class="h5 mb-3">

                            Seguridad de la cuenta

                        </h3>

                        <p class="small text-muted">

                            Para modificar tu correo electrónico
                            o contraseña, ingresá tu contraseña actual.

                        </p>


                        <div class="row g-4">


                            <!-- CONTRASEÑA ACTUAL -->

                            <div class="col-md-12">

                                <label
                                    for="claveActual"
                                    class="form-label fw-semibold"
                                >

                                    Contraseña actual

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-shield-lock"></i>

                                    </span>

                                    <input
                                        type="password"
                                        maxlength="72"
                                        class="form-control <?= isset($errores["claveActual"]) ? "is-invalid" : "" ?>"
                                        id="claveActual"
                                        name="claveActual"
                                        autocomplete="current-password"
                                    >

                                    <button
                                        class="input-group-text toggle-password"
                                        type="button"
                                        data-target="claveActual"
                                        aria-label="Mostrar u ocultar contraseña"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                                <?php if (isset($errores["claveActual"])): ?>

                                    <small class="text-danger d-block">

                                        <?= hPerfilUsuario($errores["claveActual"]) ?>

                                    </small>

                                <?php endif; ?>

                            </div>


                            <!-- NUEVA CONTRASEÑA -->

                            <div class="col-md-6">

                                <label
                                    for="claveNueva"
                                    class="form-label fw-semibold"
                                >

                                    Nueva contraseña (opcional)

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-lock"></i>

                                    </span>

                                    <input
                                        type="password"
                                        minlength="6"
                                        maxlength="72"
                                        class="form-control <?= isset($errores["claveNueva"]) ? "is-invalid" : "" ?>"
                                        id="claveNueva"
                                        name="claveNueva"
                                        autocomplete="new-password"
                                    >

                                    <button
                                        class="input-group-text toggle-password"
                                        type="button"
                                        data-target="claveNueva"
                                        aria-label="Mostrar u ocultar contraseña"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                                <?php if (isset($errores["claveNueva"])): ?>

                                    <small class="text-danger d-block">

                                        <?= hPerfilUsuario($errores["claveNueva"]) ?>

                                    </small>

                                <?php endif; ?>

                                <small class="text-muted">

                                    Mínimo 6 caracteres, una mayúscula
                                    y un número.

                                </small>

                            </div>


                            <!-- CONFIRMAR CONTRASEÑA -->

                            <div class="col-md-6">

                                <label
                                    for="confirmarClave"
                                    class="form-label fw-semibold"
                                >

                                    Confirmar contraseña

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">

                                        <i class="bi bi-lock-fill"></i>

                                    </span>

                                    <input
                                        type="password"
                                        minlength="6"
                                        maxlength="72"
                                        class="form-control <?= isset($errores["confirmarClave"]) ? "is-invalid" : "" ?>"
                                        id="confirmarClave"
                                        name="confirmarClave"
                                        autocomplete="new-password"
                                    >

                                    <button
                                        class="input-group-text toggle-password"
                                        type="button"
                                        data-target="confirmarClave"
                                        aria-label="Mostrar u ocultar contraseña"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                                <?php if (isset($errores["confirmarClave"])): ?>

                                    <small class="text-danger d-block">

                                        <?= hPerfilUsuario($errores["confirmarClave"]) ?>

                                    </small>

                                <?php endif; ?>

                            </div>

                        </div>


                        <p class="small text-muted mt-3 mb-4">

                            Dejá los campos de nueva contraseña
                            y confirmación en blanco si no querés
                            cambiar tu contraseña.

                        </p>


                        <!-- GUARDAR -->

                        <div class="text-end">

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i class="bi bi-check-lg"></i>

                                Guardar cambios

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </section>

    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <script src="<?= hPerfilUsuario(urlApp('js/bootstrap.bundle.min.js')) ?>"></script>

    <script>

        // MOSTRAR U OCULTAR CONTRASEÑAS

        document.querySelectorAll(".toggle-password").forEach(function (boton) {

            boton.addEventListener("click", function () {

                var input = document.getElementById(boton.dataset.target);

                var icono = boton.querySelector("i");

                if (input.type === "password") {

                    input.type = "text";

                    icono.classList.remove("bi-eye");

                    icono.classList.add("bi-eye-slash");

                } else {

                    input.type = "password";

                    icono.classList.remove("bi-eye-slash");

                    icono.classList.add("bi-eye");

                }

            });

        });

    </script>

</body>

</html>

<?php

$conexion->close();

?>