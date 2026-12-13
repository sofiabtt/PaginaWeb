<?php

require_once __DIR__ . "/../php/controlEnvios.php";

exigirPostCsrf();
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";

validarEstructuraSolicitud();

require_once __DIR__ . "/../php/mensajes.php";

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

use PHPMailer\PHPMailer\PHPMailer;

use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

$rutaEnv = file_exists(__DIR__ . '/../.env')
    ? __DIR__ . '/..'
    : __DIR__ . '/../..';

$dotenv = Dotenv\Dotenv::createImmutable($rutaEnv);

$dotenv->load();


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_SESSION["gmailRegistro"])) {

        redirigirConMensaje(
            'error',
            'No se pudo continuar con el registro',
            'No se encontró el correo electrónico asociado al registro. Volvé a ingresar tu correo.',
            'registro.php',
            400
        );

    }


    $gmail = trim($_SESSION["gmailRegistro"]);
    $nombreApellido = trim($_POST["nombreApellido"] ?? "");
    $prefijo = trim($_POST["prefijo"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";


    // =========================
    // VALIDACIONES
    // =========================

    $errorNombre = validarNombre($nombreApellido);

    $errorTelefono = validarTelefonoInternacional(
        $prefijo,
        $telefono
    );

    $errorContrasena = validarContrasena($contrasena);


    // =========================
    // SI HAY ERRORES
    // =========================

    if (
        $errorNombre !== ""
        || $errorTelefono !== ""
        || $errorContrasena !== ""
    ) {

        $_SESSION["datosRegistro"] = [

            "nombre" => mb_strlen($nombreApellido, "UTF-8") <= 100
                ? $nombreApellido
                : "",

            "prefijo" => mb_strlen($prefijo, "UTF-8") <= 4
                ? $prefijo
                : "",

            "telefono" => mb_strlen($telefono, "UTF-8") <= 14
                ? $telefono
                : "",

            "errorNombre" => $errorNombre,

            "errorTelefono" => $errorTelefono,

            "errorContrasena" => $errorContrasena

        ];

        header(
            "Location: ../registroDatosPersonales.php",
            true,
            303
        );

        exit();

    }


    // ELIMINAR POSIBLES DATOS TEMPORALES ANTERIORES

    unset($_SESSION["datosRegistro"]);


    /* =========================
       VALIDAR GMAIL
    ========================= */

    if (validarEmail($gmail) !== "") {

        redirigirConMensaje(
            'error',
            'Correo electrónico inválido',
            'El correo electrónico asociado al registro no tiene un formato válido.',
            'registro.php',
            400
        );

    }


    /* =========================
       CONEXIÓN
    ========================= */

    require_once __DIR__ . '/../php/conexionBD.php';
    require_once __DIR__ . '/../php/registroPendiente.php';


    /* =========================
       PREPARAR DATOS
    ========================= */

    // UNIR PREFIJO Y TELÉFONO

    $telefono = $prefijo . $telefono;


    // GENERAR HASH DE CONTRASEÑA

    $claveHash = password_hash(
        $contrasena,
        PASSWORD_DEFAULT
    );


    $tipoUsuario = "usuario";

    $verificado = 0;

    $tokenVerificacion =
        bin2hex(random_bytes(32));

    $fechaVerificacion = date(
        'Y-m-d H:i:s',
        strtotime('+24 hours')
    );

    $enlaceVerificacion = urlApp(
        "php/verificarCuenta.php?token=" . urlencode($tokenVerificacion)
    );


    /* =========================
       INSERTAR USUARIO
    ========================= */

    $consulta = $conexion->prepare(

        "INSERT INTO usuarios
        (
            emailUsuario,
            nombreUsuario,
            telefonoUsuario,
            claveUsuario,
            tipoUsuario,
            verificado,
            tokenVerificacion,
            fechaVerificacion
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"

    );


    $consulta->bind_param(
        "sssssiss",
        $gmail,
        $nombreApellido,
        $telefono,
        $claveHash,
        $tipoUsuario,
        $verificado,
        $tokenVerificacion,
        $fechaVerificacion
    );


    /* =========================
       REGISTRAR USUARIO
    ========================= */

    $registrado = false;

    $conexion->begin_transaction();

    try {

        // ELIMINAR ÚNICAMENTE UN REGISTRO PENDIENTE VENCIDO

        eliminarRegistroPendienteVencido(
            $conexion,
            $gmail
        );


        // VOLVER A COMPROBAR DISPONIBILIDAD

        if (!correoDisponibleParaRegistro($conexion, $gmail)) {

            throw new RuntimeException('correo_no_disponible');

        }


        // INSERTAR EL NUEVO USUARIO

        $registrado = $consulta->execute();

        if (!$registrado) {

            throw new RuntimeException('registro_fallido');

        }


        // CONFIRMAR LA OPERACIÓN

        $conexion->commit();

    } catch (Throwable $e) {

        $conexion->rollback();

        $consulta->close();

        $conexion->close();

        if (
            $e->getMessage() === 'correo_no_disponible'
            || (
                $e instanceof mysqli_sql_exception
                && (int) $e->getCode() === 1062
            )
        ) {

            redirigirConMensaje(
                'error',
                'Correo no disponible',
                'Ese correo ya está registrado.',
                'registro.php',
                400
            );

            exit;

        }

        error_log(
            "Error al registrar usuario: "
            . $e->getMessage()
        );

        redirigirConMensaje(
            'error',
            'No se pudo completar el registro',
            'Ocurrió un problema al guardar tus datos. Intentá nuevamente más tarde.',
            'registro.php',
            500
        );

        exit;

    }
    if ($registrado) {

        $mail = new PHPMailer(true);


        try {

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


            /* REMITENTE */

            $mail->setFrom(
                $_ENV['GMAIL_USUARIO'],
                'Nuvia Aerolineas'
            );

            $mail->addAddress($gmail);

            $mail->CharSet = 'UTF-8';

            $mail->isHTML(true);

            $mail->Subject = 'Verifica tu cuenta de Nuvia';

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
                                    Verificá tu cuenta
                                </h2>


                                <p style='
                                    color: #333333;
                                    font-size: 16px;
                                    line-height: 1.6;
                                    margin-bottom: 12px;
                                '>
                                    Hola <strong>"
                                    . htmlspecialchars($nombreApellido)
                                    . "</strong>,
                                </p>


                                <p style='
                                    color: #555555;
                                    font-size: 15px;
                                    line-height: 1.6;
                                    margin-bottom: 28px;
                                '>
                                    Gracias por registrarte en Nuvia.

                                    Para completar tu registro y activar tu cuenta,

                                    verificá tu correo electrónico.
                                </p>


                                <!-- BOTÓN -->

                                <a
                                    href='" . htmlspecialchars($enlaceVerificacion) . "'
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
                                    Verificar mi cuenta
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
                                    line-height: 1.5;
                                '>
                                    Si no creaste una cuenta en Nuvia,

                                    podés ignorar este correo.
                                </p>

                            </div>

                        </div>

                    </div>

                </body>

                </html>
                ";


            $mail->send();


            // LIMPIAR DATOS TEMPORALES DEL REGISTRO

            unset(
                $_SESSION["gmailRegistro"],
                $_SESSION["datosRegistro"]
            );


            $destino =
                "verificacionPendiente.php";


        } catch (Exception $e) {

            error_log($mail->ErrorInfo);

            $consulta->close();

            $conexion->close();

            redirigirConMensaje(
                'error',
                'No se pudo enviar el correo',
                'Tu cuenta fue registrada, pero no pudimos enviar el correo de verificación. No vuelvas a registrarte con otro correo; contactá con el soporte del sitio.',
                'index.php',
                500
            );

        }


    } else {

        $consulta->close();

        $conexion->close();

        redirigirConMensaje(
            'error',
            'No se pudo completar el registro',
            'Ocurrió un problema al guardar tus datos. Intentá nuevamente más tarde.',
            'registro.php',
            500
        );

    }


    $consulta->close();

    $conexion->close();


    if (isset($destino)) {

        redirigirConMensaje(
            'exito',
            'Registro completado',
            'Te enviamos un correo electrónico para verificar tu cuenta. Revisá tu bandeja de entrada.',
            'usuarioNOregistrado/verificacionPendiente.php',
            200
        );

    }

}

?>