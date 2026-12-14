<?php

require_once __DIR__ . "/../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../php/formularios.php';
prepararFormulario('admin/perfilAdmin.php');

require_once __DIR__ . '/../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../php/conexionBD.php';
require_once __DIR__ . '/../php/consultasUsuarios.php';


$codAdmin = (int) $_SESSION["codUsuario"];


// OBTENER DATOS ACTUALES

$admin = obtenerUsuario($conexion, $codAdmin);

if (!$admin) {

    http_response_code(404);
    exit("No se pudo encontrar la cuenta del administrador.");

}


// INICIALIZAR VARIABLES

$mensaje = "";
$error = false;

$errorNombre = "";
$errorEmail = "";
$errorTelefono = "";

$nombre = $admin["nombreUsuario"];
$email = $admin["emailUsuario"];
$telefono = $admin["telefonoUsuario"];


// PROCESAR FORMULARIO

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = obtenerTexto($_POST["nombreUsuario"] ?? "");

    $email = obtenerTexto($_POST["emailUsuario"] ?? "");

    $telefono = obtenerTexto($_POST["telefonoUsuario"] ?? "");


    // VALIDACIONES INDIVIDUALES

    $errorNombre = validarNombre($nombre);

    $errorEmail = validarEmail($email);

    $errorTelefono = validarTelefono($telefono);


    // VERIFICAR CORREO DUPLICADO

    if ($errorEmail === "") {

        $existente = obtenerUsuarioPorEmail(
            $conexion,
            $email
        );

        if (
            $existente
            && (int) $existente["codUsuario"] !== $codAdmin
        ) {

            $errorEmail = "Ese correo electrónico ya está en uso por otra cuenta.";

        }

    }


    // ACTUALIZAR DATOS

    if (
        $errorNombre === ""
        && $errorEmail === ""
        && $errorTelefono === ""
    ) {

        try {

            $actualizado = modificarUsuario(
                $conexion,
                $codAdmin,
                $nombre,
                $email,
                $telefono
            );

            if ($actualizado) {

                // ACTUALIZAR DATOS DE SESIÓN

                $_SESSION["nombreUsuario"] = $nombre;

                $_SESSION["emailUsuario"] = $email;


                // REDIRIGIR DESPUÉS DEL POST

                header(
                    "Location: perfilAdmin.php?actualizado=1",
                    true,
                    303
                );

                exit();

            }

            $mensaje = "Ocurrió un error al actualizar los datos.";

            $error = true;

        } catch (mysqli_sql_exception $e) {

            if ((int) $e->getCode() === 1062) {

                $errorEmail = "Ese correo electrónico ya está en uso por otra cuenta.";

            } else {

                error_log(
                    "Error al actualizar perfil del administrador: "
                    . $e->getMessage()
                );

                $mensaje = "Ocurrió un error al actualizar los datos.";

                $error = true;

            }

        } catch (Throwable $e) {

            error_log(
                "Error al actualizar perfil del administrador: "
                . $e->getMessage()
            );

            $mensaje = "Ocurrió un error al actualizar los datos.";

            $error = true;

        }

    }


    // EVITAR GUARDAR VALORES DEMASIADO LARGOS

    if (mb_strlen($nombre, 'UTF-8') > 100) {

        $nombre = "";

    }

    if (mb_strlen($email, 'UTF-8') > 100) {

        $email = "";

    }

    if (mb_strlen($telefono, 'UTF-8') > 16) {

        $telefono = "";

    }

}


// PRG: CONSERVAR ERRORES Y VALORES NO SENSIBLES

$estado = terminarFormulario(
    'admin/perfilAdmin.php',
    [
        'mensaje' => $mensaje,
        'error' => $error,
        'errorNombre' => $errorNombre,
        'errorEmail' => $errorEmail,
        'errorTelefono' => $errorTelefono,
        'nombre' => $nombre,
        'email' => $email,
        'telefono' => $telefono
    ],
    []
);


$mensaje = $estado["mensaje"];

$error = $estado["error"];

$errorNombre = $estado["errorNombre"];

$errorEmail = $estado["errorEmail"];

$errorTelefono = $estado["errorTelefono"];

$nombre = $estado["nombre"];

$email = $estado["email"];

$telefono = $estado["telefono"];


// MENSAJE DE ACTUALIZACIÓN CORRECTA

if (
    $_SERVER["REQUEST_METHOD"] === "GET"
    && ($_GET["actualizado"] ?? "") === "1"
) {

    $mensaje = "Los datos se actualizaron correctamente.";

    $error = false;

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Administrador</title>

    <link rel="icon"
          type="image/png"
          href="<?= htmlspecialchars(
              urlApp('imagenes/logo.png'),
              ENT_QUOTES,
              'UTF-8'
          ) ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(
              urlApp('css/bootstrap.min.css'),
              ENT_QUOTES,
              'UTF-8'
          ) ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(
              urlApp('css/bootstrap-icons.css'),
              ENT_QUOTES,
              'UTF-8'
          ) ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(
              urlApp('css/estilos.css'),
              ENT_QUOTES,
              'UTF-8'
          ) ?>">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . "/includes/navbarAdmin.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido">

            <div>

                <h1>Mi perfil</h1>

                <p>
                    Gestioná tus datos personales.
                </p>

            </div>

        </section>


        <!-- MENSAJES GENERALES -->

        <?php if ($mensaje !== ""): ?>

            <div class="alert <?= $error ? 'alert-danger' : 'alert-success' ?> text-break"
                 role="alert">

                <?= htmlspecialchars(
                    $mensaje,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>


        <!-- PERFIL -->

        <section class="container-fluid px-0">

            <div class="card border-0 shadow-sm mx-auto tarjeta-perfil">

                <div class="card-body text-center p-4 p-md-5">

                    <div class="icono rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">

                        <i class="bi bi-person-fill"></i>

                    </div>

                    <h2 class="h4 mb-2">

                        Perfil de administrador

                    </h2>

                    <p class="text-muted mb-4">

                        Gestioná la información de tu cuenta.

                    </p>


                    <!-- FORMULARIO -->

                    <form
                        method="POST"
                        action="perfilAdmin.php"
                        class="text-start"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>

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
                                        class="form-control <?= $errorNombre !== '' ? 'is-invalid' : '' ?>"
                                        id="nombreUsuario"
                                        name="nombreUsuario"
                                        autocomplete="name"
                                        value="<?= htmlspecialchars(
                                            $nombre,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <?php if ($errorNombre !== ""): ?>

                                    <div class="text-danger small mt-1 text-break">

                                        <?= htmlspecialchars(
                                            $errorNombre,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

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
                                        class="form-control <?= $errorEmail !== '' ? 'is-invalid' : '' ?>"
                                        id="emailUsuario"
                                        name="emailUsuario"
                                        autocomplete="email"
                                        value="<?= htmlspecialchars(
                                            $email,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <?php if ($errorEmail !== ""): ?>

                                    <div class="text-danger small mt-1 text-break">

                                        <?= htmlspecialchars(
                                            $errorEmail,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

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
                                        class="form-control <?= $errorTelefono !== '' ? 'is-invalid' : '' ?>"
                                        id="telefonoUsuario"
                                        placeholder="Ej.: +5493411234567"
                                        name="telefonoUsuario"
                                        autocomplete="tel"
                                        value="<?= htmlspecialchars(
                                            $telefono,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <?php if ($errorTelefono !== ""): ?>

                                    <div class="text-danger small mt-1 text-break">

                                        <?= htmlspecialchars(
                                            $errorTelefono,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <small class="text-muted">
                                    Incluya el prefijo internacional y el código de área.
                                </small>

                            </div>

                        </div>


                        <!-- CONTRASEÑA -->

                        <div class="alert mt-4 mb-4 d-flex align-items-center gap-3">

                            <i class="bi bi-lock-fill fs-4"></i>

                            <div>

                                <strong>
                                    Contraseña
                                </strong>

                                <div class="small text-muted">

                                    Por seguridad, la contraseña no puede
                                    modificarse en este perfil.

                                </div>

                            </div>

                        </div>


                        <!-- BOTÓN -->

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

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(
        urlApp('js/bootstrap.bundle.min.js'),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>

</body>

</html>