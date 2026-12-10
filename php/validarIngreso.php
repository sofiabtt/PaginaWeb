<?php
require_once __DIR__ . "/controlEnvios.php";
exigirPostCsrf();
controlarEnvioFormulario();
require_once __DIR__ . "/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . "/consultasUsuarios.php";
require_once __DIR__ . "/autenticacion.php";

$gmail = trim($_POST["gmail"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";
$inicio = hrtime(true);
$usuario = obtenerUsuarioPorEmail($conexion, $gmail);

if (!comprobarCredenciales($usuario, $gmail, $contrasena, $inicio)) {
    $destino = urlApp("inicioSesion.php?error=credenciales&gmail=" . urlencode(mb_substr($gmail, 0, 100)));
} else {
    // INICIO DE SESIÓN EXITOSO

    session_regenerate_id(true);
    unset($_SESSION["csrfToken"], $_SESSION["tokensFormulario"]);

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
$conexion->close();
header("Location: " . $destino, true, 303);
exit();
