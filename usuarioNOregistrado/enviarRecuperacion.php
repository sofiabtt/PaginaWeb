<?php
require_once __DIR__ . "/../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../php/formularios.php';
prepararFormulario('usuarioNOregistrado/enviarRecuperacion.php');
error_reporting(E_ALL);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../php/conexionBD.php";

use PHPMailer\PHPMailer\PHPMailer;

$mensaje = "";
$error = "";
$email = $_POST["email"] ?? "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $error = validarEmail($email);
    if ($error === "") {
        $inicioRecuperacion = hrtime(true);
        try {
            // Trabajo común, exista o no el correo. No hay envíos ni reintentos diferidos.
            $token = bin2hex(random_bytes(32));
            $consulta = $conexion->prepare(
                "SELECT codUsuario, nombreUsuario, emailUsuario FROM usuarios
                 WHERE emailUsuario = ? LIMIT 1"
            );
            $consulta->bind_param("s", $email);
            $consulta->execute();
            $usuario = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if ($usuario) {
                $actualizar = $conexion->prepare(
                    "UPDATE usuarios SET tokenRecuperacion = ?,
                     expiracionTokenRecuperacion = DATE_ADD(NOW(), INTERVAL 1 HOUR)
                     WHERE codUsuario = ?"
                );
                $actualizar->bind_param("si", $token, $usuario["codUsuario"]);
                $actualizar->execute();
                $actualizar->close();
                $linkRecuperacion = urlApp(
                    "usuarioNOregistrado/nuevaContrasena.php?token=" . urlencode($token)
                );
                $mail = new PHPMailer(true);

                $mail->isSMTP();

                $mail->Host = "smtp.gmail.com";

                $mail->SMTPAuth = true;

                // Conservar la configuración SMTP existente.
                $mail->Username = $_ENV["GMAIL_USUARIO"];
                $mail->Password = $_ENV["GMAIL_PASSWORD"];

                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

                $mail->Port = 587;
                $mail->Timeout = 5;
                $mail->Timelimit = 5;


                $mail->CharSet = "UTF-8";


                // Remitente
                $mail->setFrom(
                    $_ENV["GMAIL_USUARIO"],
                    "Nuvia"
                );


                // Destinatario
                $mail->addAddress(
                    $usuario["emailUsuario"],
                    $usuario["nombreUsuario"]
                );


                $mail->isHTML(true);

                $mail->Subject =
                    "Recuperacion de contraseña - Nuvia";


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
                                    Recuperá tu contraseña
                                </h2>


                                <p style='
                                    color: #333333;
                                    font-size: 16px;
                                    line-height: 1.6;
                                    margin-bottom: 12px;
                                '>
                                    Hola <strong>"
                                    . htmlspecialchars($usuario["nombreUsuario"])
                                    . "</strong>,
                                </p>


                                <p style='
                                    color: #555555;
                                    font-size: 15px;
                                    line-height: 1.6;
                                    margin-bottom: 28px;
                                '>
                                    Recibimos una solicitud para cambiar
                                    la contraseña de tu cuenta de Nuvia.
                                    Para crear una nueva contraseña,
                                    hacé clic en el siguiente botón.
                                </p>


                                <!-- BOTÓN -->

                                <a
                                    href='" . htmlspecialchars($linkRecuperacion) . "'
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
                                    Crear nueva contraseña
                                </a>


                                <p style='
                                    color: #888888;
                                    font-size: 13px;
                                    line-height: 1.5;
                                    margin-top: 28px;
                                    margin-bottom: 0;
                                '>
                                    Este enlace estará disponible durante 1 hora.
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
                                    Si no solicitaste un cambio de contraseña,
                                    podés ignorar este correo.
                                </p>

                            </div>

                        </div>

                    </div>

                </body>

                </html>
                ";


                $mail->AltBody =
                    "Hola " . $usuario["nombreUsuario"] . ". "
                    . "Recibimos una solicitud para cambiar la contraseña de tu cuenta de Nuvia. "
                    . "Para crear una nueva contraseña ingresá al siguiente enlace: "
                    . $linkRecuperacion
                    . " El enlace vence dentro de 1 hora.";


                $mail->send();



            }
        } catch (Throwable $e) {
            error_log('No se pudo completar el envío de recuperación de contraseña.');
        } finally {
            // Mitiga la diferencia habitual de SMTP sin infraestructura adicional.
            // Si SMTP excede este piso, su latencia aún puede afectar el tiempo total.
            $restante = 5000000 - (int) ((hrtime(true) - $inicioRecuperacion) / 1000);
            if ($restante > 0) usleep($restante);
        }
        $mensaje = "Si existe una cuenta asociada a ese correo, recibirás un enlace para restablecer tu contraseña.";
    }
}

// CONSERVAR EL CORREO ÚNICAMENTE SI HAY UN ERROR
// Y NO SUPERA LA LONGITUD PERMITIDA.

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $_POST["email"] = (
        $error !== ""
        && mb_strlen($email, "UTF-8") <= 100
    ) ? $email : "";

}


// RECUPERAR MENSAJES DEL FORMULARIO

$estado = terminarFormulario(
    'usuarioNOregistrado/enviarRecuperacion.php',
    [
        'mensaje' => $mensaje,
        'error' => $error
    ],
    ['email']
);

$mensaje = $estado['mensaje'];
$error = $estado['error'];

$email = $_POST["email"] ?? "";


?>


<!DOCTYPE html>

<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recuperar contraseña</title>
    <link rel="icon" type="image/png" href="../imagenes/logo.png">

    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/bootstrap-icons.css">

    <link rel="stylesheet" href="../css/estilos.css">
    <link rel="stylesheet" href="../css/estilosRecuperacion.css">
</head>


<body class="nuvia-recuperacion nuvia-navbar">


<?php include __DIR__ . "/../includes/navbar.php"; ?>

<main id="contenido-principal" tabindex="-1" class="contenedor-recuperacion">

    <section class="tarjeta-recuperacion">

        <h1>
            Recuperar contraseña
        </h1>

        <p class="descripcion-recuperacion">
            Ingresá el correo asociado a tu cuenta.
            Te enviaremos un enlace para que puedas crear
            una nueva contraseña.
        </p>


        <?php if ($mensaje !== ""): ?>

            <div class="mensaje-exito">
                <?= $mensaje ?>
            </div>

        <?php endif; ?>


        <?php if ($error !== ""): ?>

            <div class="mensaje-error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <form method="POST" novalidate>
            <?= campoTokenFormulario() ?>

            <div class="campo-recuperacion">

                <label for="email">
                    Correo electrónico
                </label>

                <input
                    maxlength="100"
                    type="email"
                    id="email"
                    name="email"
                    placeholder="ejemplo@gmail.com"
                    autocomplete="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >

            </div>


            <button
                type="submit"
                class="boton-recuperacion"
            >
                Enviar enlace de recuperación
            </button>

        </form>


        <a
            href="../inicioSesion.php"
            class="volver-login"
        >
            ← Volver al inicio de sesión
        </a>

    </section>

</main>

<?php include __DIR__ . "/../includes/footer.php"; ?>

<script src="../js/bootstrap.bundle.min.js"></script>

</body>

</html>