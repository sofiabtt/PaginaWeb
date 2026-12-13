<?php

require_once __DIR__ . "/controlEnvios.php";
exigirPostCsrf();
controlarEnvioFormulario();

require_once __DIR__ . "/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/consultasUsuarios.php";
require_once __DIR__ . "/autenticacion.php";
require_once __DIR__ . "/formularios.php";


// =========================
// RECIBIR DATOS
// =========================

$gmail = $_POST["gmail"] ?? "";
$contrasena = $_POST["contrasena"] ?? "";


// =========================
// INICIALIZAR ERRORES
// =========================

$error = "";
$errorGmail = "";
$errorContrasena = "";


// =========================
// VALIDAR CORREO ELECTRÓNICO
// =========================

if (!is_string($gmail)) {

    $gmail = "";
    $errorGmail = "Ingresá un correo electrónico válido.";

} else {

    $gmail = trim($gmail);

    if ($gmail === "") {

        $errorGmail = "Ingresá tu correo electrónico.";

    } elseif (strlen($gmail) > 100) {

        $errorGmail = "El correo electrónico no puede superar los 100 caracteres.";

    } elseif (validarEmail($gmail) !== "") {

        $errorGmail = "Ingresá un correo electrónico válido.";

    }

}


// =========================
// VALIDAR CONTRASEÑA
// =========================

if (!is_string($contrasena)) {

    $contrasena = "";
    $errorContrasena = "Ingresá una contraseña válida.";

} elseif ($contrasena === "") {

    $errorContrasena = "Ingresá tu contraseña.";

} elseif (strlen($contrasena) > 72) {

    $errorContrasena = "La contraseña supera la longitud máxima permitida.";

} elseif (validarContrasena($contrasena, 1, false) !== "") {

    $errorContrasena = "Ingresá una contraseña válida.";

}


// =========================
// ERRORES DE FORMATO
// =========================

if ($errorGmail !== "" || $errorContrasena !== "") {

    // Conservar el correo ingresado siempre que
    // no supere la longitud máxima permitida.

    $_POST["gmail"] = strlen($gmail) <= 100 ? $gmail : "";

    // Nunca conservar la contraseña.

    unset($_POST["contrasena"]);

    guardarFormulario(
        'inicioSesion.php',
        [
            'error' => '',
            'errorGmail' => $errorGmail,
            'errorContrasena' => $errorContrasena
        ],
        ['gmail']
    );

    $conexion->close();

    header(
        "Location: " . urlApp('inicioSesion.php'),
        true,
        303
    );

    exit();

}


// =========================
// COMPROBAR CREDENCIALES
// =========================

$inicio = hrtime(true);

$usuario = obtenerUsuarioPorEmail($conexion, $gmail);

if (!comprobarCredenciales($usuario, $gmail, $contrasena, $inicio)) {

    // Mostrar siempre el mismo mensaje,
    // independientemente de cuál credencial sea incorrecta.

    $error = "Correo o contraseña incorrectos";

    // Conservar el correo sin importar si está registrado.

    $_POST["gmail"] = $gmail;

    // Nunca conservar la contraseña.

    unset($_POST["contrasena"]);

    guardarFormulario(
        'inicioSesion.php',
        [
            'error' => $error,
            'errorGmail' => '',
            'errorContrasena' => ''
        ],
        ['gmail']
    );

    $destino = urlApp('inicioSesion.php');

} else {

    // =========================
    // INICIO DE SESIÓN EXITOSO
    // =========================

    session_regenerate_id(true);

    unset(
        $_SESSION["csrfToken"],
        $_SESSION["tokensFormulario"]
    );

    $_SESSION["codUsuario"] = $usuario["codUsuario"];

    $_SESSION["nombreUsuario"] = $usuario["nombreUsuario"];

    $_SESSION["emailUsuario"] = $usuario["emailUsuario"];

    $_SESSION["tipoUsuario"] = $usuario["tipoUsuario"];


    // ELIMINAR DATOS TEMPORALES DEL INGRESO

    unset(
        $_SESSION["gmailIngreso"],
        $_SESSION["formularios"]["inicioSesion.php"]
    );


    // POR DEFECTO TODOS INGRESAN AL HOME

    $destino = urlApp("index.php");


    // RETOMAR RESERVA TEMPORAL PARA CUALQUIER ROL

    if (
        in_array(
            $usuario["tipoUsuario"],
            ["usuario", "ceo", "administrador"],
            true
        )
        && isset($_SESSION["reservaTemporal"]["codVuelo"])
    ) {

        $_SESSION["restaurarReservaTemporal"] = true;

        $reserva = $_SESSION["reservaTemporal"];

        foreach (
            [
                'tipoViaje',
                'origen',
                'destino',
                'fechaIda',
                'fechaVuelta',
                'tramo'
            ] as $campo
        ) {

            $_SESSION[$campo . 'Reserva'] = $reserva[$campo] ?? '';

        }

        $parametros = [
            'codVuelo' => $reserva['codVuelo']
        ];

        $destino = urlApp(
            "vueloElegido.php?" . http_build_query($parametros)
        ) . "#resumen-reserva";

    }

}


// =========================
// CERRAR CONEXIÓN Y REDIRIGIR
// =========================

$conexion->close();

header("Location: " . $destino, true, 303);

exit();