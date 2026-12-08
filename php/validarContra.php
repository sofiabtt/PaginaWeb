<?php
require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/conexionBD.php";
require_once __DIR__ . "/consultasUsuarios.php";


// SI EL USUARIO YA INICIÓ SESIÓN

if (isset($_SESSION["codUsuario"])) {

    header("Location: " . urlApp("index.php"));

    exit();
}


// SOLO ACEPTAR SOLICITUDES POST

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: " . urlApp("inicioSesion.php"));

    exit();
}


// OBTENER LOS DATOS INGRESADOS

$contrasena = isset($_POST["contrasena"]) && is_string($_POST["contrasena"])
    ? $_POST["contrasena"]
    : "";

$gmail = $_SESSION["gmailIngreso"] ?? "";


// VERIFICAR QUE EXISTA UN CORREO VÁLIDO GUARDADO

if (!is_string($gmail) || !filter_var($gmail, FILTER_VALIDATE_EMAIL)) {

    header("Location: " . urlApp("inicioSesion.php"));

    exit();
}


// VALIDAR CONTRASEÑA VACÍA

if ($contrasena === "") {

    header(
        "Location: " .
        urlApp("ingresoContra.php?error=contrasena_vacia")
    );

    exit();
}


// BUSCAR USUARIO EN LA BASE DE DATOS

$usuario = obtenerUsuarioPorEmail($conexion, $gmail);


// VERIFICAR CONTRASEÑA

$contrasenaCorrecta = strlen($contrasena) <= 72 && $usuario && !empty($usuario["claveUsuario"]) &&
    password_verify(
        $contrasena,
        $usuario["claveUsuario"]
    );


if (!$contrasenaCorrecta) {

    $destino = urlApp(
        "ingresoContra.php?error=contrasena"
    );

} elseif ((int) $usuario["verificado"] !== 1) {

    $destino = urlApp(
        "ingresoContra.php?error=no_verificado"
    );

} else {


    // INICIO DE SESIÓN EXITOSO

    session_regenerate_id(true);

    $_SESSION["codUsuario"] = $usuario["codUsuario"];

    $_SESSION["nombreUsuario"] = $usuario["nombreUsuario"];

    $_SESSION["emailUsuario"] = $usuario["emailUsuario"];

    $_SESSION["tipoUsuario"] = $usuario["tipoUsuario"];


    // ELIMINAR CORREO TEMPORAL DEL INICIO DE SESIÓN

    unset($_SESSION["gmailIngreso"]);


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

        $parametros = [

            "codVuelo" => $reserva["codVuelo"],

            "tipoViaje" => $reserva["tipoViaje"] ?? "soloIda",

            "origen" => $reserva["origen"] ?? "",

            "destino" => $reserva["destino"] ?? "",

            "fechaIda" => $reserva["fechaIda"] ?? "",

            "fechaVuelta" => $reserva["fechaVuelta"] ?? "",

            "tramo" => $reserva["tramo"] ?? "ida",

            "reservaIda" => $reserva["reservaIda"] ?? 0

        ];

        $destino = urlApp(
            "vueloElegido.php?" . http_build_query($parametros)
        );
    }
}


// CERRAR CONEXIÓN

$conexion->close();


// REDIRIGIR

header("Location: " . $destino);

exit();