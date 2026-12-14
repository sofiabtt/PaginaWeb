<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../php/formularios.php';
prepararFormulario('admin/ceos/agregarCeo.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require '../../vendor/autoload.php';


// .ENV

$rutaEnv = file_exists(__DIR__ . '/../../.env')
    ? __DIR__ . '/../..'
    : __DIR__ . '/../../..';

$dotenv = Dotenv\Dotenv::createImmutable($rutaEnv);
$dotenv->load();


// CONEXIÓN Y CONSULTAS

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasActividad.php";


// VARIABLES PARA MOSTRAR ERRORES

$error = "";

$errorEmail = "";
$errorNombre = $errorTelefono = $errorAerolinea = "";
$nombre = $telefono = $codAerolinea = "";
$prefijo = "+54";

$email = "";
$ceoParaReactivar = null;


// CREAR CEO

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = obtenerTexto($_POST["nombre"] ?? "");

    $email = isset($_POST["email"]) && is_string($_POST["email"])
        ? trim($_POST["email"])
        : "";

    $prefijo = obtenerTexto($_POST["prefijo"] ?? "");
    $telefono = obtenerTexto($_POST["telefono"] ?? "");

    $codAerolinea = $_POST["codAerolinea"] ?? "";


    // VERIFICAR EMAIL

    $errorNombre = validarNombre($nombre);
    $errorTelefono = validarTelefonoInternacional($prefijo, $telefono);
    $errorAerolinea = validarCodigoExistente(
        $conexion,
        $codAerolinea,
        "aerolinea"
    );

    if (
        $errorAerolinea === ""
        && !aerolineaDisponibleParaCeo($conexion, $codAerolinea)
    ) {
        $errorAerolinea = "Esta aerolínea ya tiene un CEO asignado *";
    }

    $errorEmail = validarEmail($email);
    if ($errorEmail === "") {

        $usuarioExistente = buscarUsuarioPorEmailCeo(
            $conexion,
            $email
        );

        

        if ($usuarioExistente) {

            if (
                $usuarioExistente["tipoUsuario"] === "ceo"
                && (int) $usuarioExistente["activoUsuario"] === 0
            ) {

                $ceoParaReactivar = (int) $usuarioExistente["codUsuario"];

            } else {

                $errorEmail = "El correo ya está registrado *";

            }

        }

    }


    // CONTINUAR SI NO HAY ERROR

    if (primerError($error, $errorEmail, $errorNombre, $errorTelefono, $errorAerolinea) === "") {

        // GENERAR TOKEN

        $token = bin2hex(random_bytes(32));


        // El enlace vence en 24 horas

        $fechaVerificacion = date(
            "Y-m-d H:i:s",
            strtotime("+24 hours")
        );


        // DATOS DEL CEO

        $tipoUsuario = "ceo";

        $verificado = 0;

        $clave = NULL;


        // CREAR O REACTIVAR CEO Y ASIGNAR AEROLÍNEA

        $codUsuarioNuevo = false;

        $conexion->begin_transaction();

        try {

            if ($ceoParaReactivar !== null) {

                // REACTIVAR CEO EXISTENTE

                $reactivado = reactivarCeo(
                    $conexion,
                    $ceoParaReactivar,
                    $nombre,
                    $prefijo . $telefono,
                    $token,
                    $fechaVerificacion
                );

                if (!$reactivado) {

                    throw new \RuntimeException(
                        "No se pudo reactivar el CEO."
                    );

                }

                $codUsuarioNuevo = $ceoParaReactivar;

            } else {

                // CREAR NUEVO CEO

                $codUsuarioNuevo = crearCeo(
                    $conexion,
                    $nombre,
                    $clave,
                    $tipoUsuario,
                    $email,
                    $prefijo . $telefono,
                    $verificado,
                    $token,
                    $fechaVerificacion
                );

                if ($codUsuarioNuevo === false) {

                    throw new \RuntimeException(
                        "No se pudo crear el CEO."
                    );

                }

            }

            // ASIGNAR AEROLÍNEA

            if (!asignarCeoAerolinea(
                $conexion,
                $codUsuarioNuevo,
                $codAerolinea
            )) {

                throw new \RuntimeException(
                    "La aerolínea ya no está disponible."
                );

            }

            $conexion->commit();

        } catch (\Throwable $e) {

            $conexion->rollback();

            $codUsuarioNuevo = false;

            error_log($e->getMessage());

        }

        if ($codUsuarioNuevo !== false) {


            registrarActividad(
                $conexion,
                "Administrador",
                $ceoParaReactivar !== null
                    ? "Reactivó el CEO: " . $nombre
                    : "Creó un nuevo CEO: " . $nombre
            );


            // ENVIAR EMAIL

            $mail = new PHPMailer(true);


            try {

                // SMTP de Gmail

                $mail->isSMTP();

                $mail->Host = 'smtp.gmail.com';

                $mail->SMTPAuth = true;

                $mail->Username =
                    $_ENV['GMAIL_USUARIO'];

                $mail->Password =
                    $_ENV['GMAIL_PASSWORD'];

                $mail->SMTPSecure =
                    PHPMailer::ENCRYPTION_STARTTLS;

                $mail->Port = 587;


                // Remitente

                $mail->setFrom(
                    $_ENV['GMAIL_USUARIO'],
                    'Nuvia'
                );


                // Destinatario

                $mail->addAddress($email);


                // HTML

                $mail->isHTML(true);


                // Enlace para crear contraseña

                $enlace = urlApp(
                    "admin/ceos/crearClave.php?token=" . urlencode($token)
                );


                // Asunto

                $mail->Subject =
                    'Activa tu cuenta de CEO en Nuvia';


                // Contenido del correo

                $mail->Body = "
                <!DOCTYPE html>
                <html lang='es'>

                <body style='
                    margin: 0;
                    padding: 0;
                    background-color: #f3f6f7;
                    font-family: Arial, Helvetica, sans-serif;
                '>

                    <div style='
                        width: 100%;
                        padding: 40px 20px;
                        box-sizing: border-box;
                    '>

                        <div style='
                            max-width: 520px;
                            margin: 0 auto;
                            background-color: #ffffff;
                            border-radius: 14px;
                            overflow: hidden;
                            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
                        '>

                            <!-- ENCABEZADO -->

                            <div style='
                                background-color: #684028;
                                padding: 25px;
                                text-align: center;
                            '>

                                <h1 style='
                                    margin: 0;
                                    color: white;
                                    font-size: 30px;
                                '>
                                    Nuvia
                                </h1>

                            </div>


                            <!-- CONTENIDO -->

                            <div style='
                                padding: 35px;
                                text-align: center;
                            '>

                                <h2 style='
                                    color: #684028;
                                    margin-top: 0;
                                    margin-bottom: 20px;
                                    font-size: 24px;
                                '>
                                    Bienvenido a Nuvia
                                </h2>


                                <p style='
                                    color: #333333;
                                    font-size: 16px;
                                    line-height: 1.6;
                                    margin-bottom: 12px;
                                '>
                                    Hola <strong>"
                                    . htmlspecialchars($nombre)
                                    . "</strong>,
                                </p>


                                <p style='
                                    color: #555555;
                                    font-size: 15px;
                                    line-height: 1.6;
                                    margin-bottom: 28px;
                                '>
                                    Fuiste registrado como CEO de una aerolínea
                                    en Nuvia. Para activar tu cuenta y acceder
                                    a la plataforma, primero tenés que crear
                                    tu contraseña.
                                </p>


                                <!-- BOTÓN -->

                                <a
                                    href='" . htmlspecialchars($enlace) . "'
                                    style='
                                        display: inline-block;
                                        background-color: #684028;
                                        color: #ffffff;
                                        text-decoration: none;
                                        padding: 13px 30px;
                                        border-radius: 25px;
                                        font-size: 15px;
                                        font-weight: bold;
                                    '
                                >
                                    Crear mi contraseña
                                </a>


                                <p style='
                                    color: #888888;
                                    font-size: 13px;
                                    line-height: 1.5;
                                    margin-top: 28px;
                                    margin-bottom: 0;
                                '>
                                    Este enlace estará disponible durante 24 horas.
                                </p>

                            </div>


                            <!-- PIE -->

                            <div style='
                                background-color: #f7f3f1;
                                padding: 18px 30px;
                                text-align: center;
                            '>

                                <p style='
                                    margin: 0;
                                    color: #888888;
                                    font-size: 12px;
                                '>
                                    Si no esperabas recibir esta invitación,
                                    podés ignorar este correo.
                                </p>

                            </div>

                        </div>

                    </div>

                </body>

                </html>
                ";


                $mail->AltBody =
                    "Hola $nombre. "
                    . "Fuiste registrado como CEO de una aerolínea en Nuvia. "
                    . "Para activar tu cuenta, creá tu contraseña ingresando al siguiente enlace: "
                    . $enlace
                    . " El enlace vence dentro de 24 horas.";


                // Enviar email

                $mail->send();


                header("Location: gestionCeos.php");

                exit();


            } catch (Exception $e) {

                $error =
                    "El CEO fue creado correctamente, "
                    . "pero no se pudo enviar el correo: "
                    ;
                error_log($mail->ErrorInfo);

            }


        } else {

            $error =
                "No se pudo crear el CEO. Intente nuevamente.";

        }

    }

}


// OBTENER AEROLÍNEAS ACTIVAS

$consultaAerolineas =
    obtenerAerolineasSinCeo($conexion);

// PRG: recuperar sólo presentación y valores no sensibles.
extract(terminarFormulario('admin/ceos/agregarCeo.php', [
    'error' => $error ?? '',
    'errorEmail' => $errorEmail ?? '',
    'errorNombre' => $errorNombre ?? '',
    'errorTelefono' => $errorTelefono ?? '',
    'errorAerolinea' => $errorAerolinea ?? '',
    'nombre' => $nombre ?? '',
    'telefono' => $telefono ?? '',
    'codAerolinea' => $codAerolinea ?? '',
    'prefijo' => $prefijo ?? '',
    'email' => $email ?? ''
], ['nombre', 'email', 'prefijo', 'telefono', 'codAerolinea']), EXTR_OVERWRITE);


?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Administrador</title>

    <link rel="icon" href="../../imagenes/logo.png" type="image/png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">

    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido">

            <div>

                <h1>
                    Agregar CEO
                </h1>

                <p>
                    Crea una cuenta para un nuevo CEO.
                </p>

            </div>

        </section>

        <section class="tabla-contenedor formulario-ceo">

            <?php if ($error != "") { ?>

                <div class="alert alert-danger">

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php } ?>


            <form method="POST" novalidate>
                <?= campoTokenFormulario() ?>

                <div class="mb-3">

                    <label
                        for="nombre"
                        class="form-label"
                    >
                        Nombre y apellido <span class="text-danger small fw-semibold"><?= htmlspecialchars($errorNombre) ?></span>
                    </label>

                    <input maxlength="100"
                        type="text"
                        class="form-control"
                        id="nombre"
                        name="nombre"
                        value="<?php echo htmlspecialchars($_POST["nombre"] ?? ""); ?>"
                        required
                    >

                </div>


                <div class="mb-3">

                    <div class="d-flex align-items-center gap-2">

                        <label
                            for="email"
                            class="form-label mb-0"
                        >
                            Email
                        </label>

                        <span class="text-danger small fw-semibold">

                            <?php echo htmlspecialchars($errorEmail); ?>

                        </span>

                    </div>

                    <input maxlength="100"
                        type="text"
                        inputmode="email"
                        autocomplete="email"
                        class="form-control"
                        id="email"
                        name="email"
                        value="<?php echo htmlspecialchars($email); ?>"
                    >

                </div>


                <div class="mb-3">

                    <label
                        for="telefono"
                        class="form-label"
                    >
                        Teléfono
                        <span class="text-danger small fw-semibold">
                            <?= htmlspecialchars($errorTelefono) ?>
                        </span>
                    </label>

                    <div class="input-group grupo-telefono-ceo">

                        <input minlength="2" pattern="\+[1-9][0-9]{0,2}"
                            type="tel"
                            class="form-control text-center"
                            id="prefijo"
                            name="prefijo"
                            style="max-width: 75px;"
                            value="<?= htmlspecialchars($prefijo, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="4"
                            aria-label="Prefijo internacional"
                            required
                        >

                        <input minlength="6" pattern="[0-9]{6,14}"
                            type="tel"
                            class="form-control"
                            id="telefono"
                            name="telefono"
                            placeholder="Ej.: 93411234567"
                            maxlength="14"
                            inputmode="numeric"
                            value="<?= htmlspecialchars($telefono, ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >

                    </div>

                    <small class="text-muted">
                        Incluya el código de área.
                    </small>

                </div>


                <div class="mb-3">

                    <label
                        for="codAerolinea"
                        class="form-label"
                    >
                        Aerolínea <span class="text-danger small fw-semibold"><?= htmlspecialchars($errorAerolinea) ?></span>
                    </label>

                    <select
                        class="form-select"
                        id="codAerolinea"
                        name="codAerolinea"
                        required
                    >

                        <option value="">
                            Seleccionar aerolínea
                        </option>


                        <?php while (
                            $aerolinea =
                            $consultaAerolineas->fetch_assoc()
                        ) { ?>

                            <option
                                value="<?php echo $aerolinea["codAerolinea"]; ?>"

                                <?php

                                if (
                                    isset($_POST["codAerolinea"])
                                    &&
                                    $_POST["codAerolinea"]
                                    == $aerolinea["codAerolinea"]
                                ) {

                                    echo "selected";

                                }

                                ?>
                            >

                                <?php

                                echo htmlspecialchars(
                                    $aerolinea["nombreAerolinea"]
                                );

                                ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>


                <div class="alert alert-info">

                    Al crear la cuenta, el CEO recibirá un correo electrónico
                    con un enlace para establecer su contraseña.

                </div>


                <div class="d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary fw-bold"
                    >

                        <i class="bi bi-check-lg"></i>

                        Crear CEO

                    </button>

                    <a
                        href="gestionCeos.php"
                        class="btn btn-secondary"
                    >
                        Cancelar
                    </a>

                </div>

            </form>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>