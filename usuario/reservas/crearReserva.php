<?php
require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../php/controlEnvios.php";
exigirPostCsrf();
controlarEnvioFormulario();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";
require_once __DIR__ . "/../../php/procesarVueloElegido.php";

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// =====================================
// VERIFICAR RESERVA TEMPORAL
// =====================================

if (!isset($_SESSION["reservaTemporal"])) {

    http_response_code(400);

    exit(
        "No se encontraron los datos de la reserva."
    );
}

$errorReserva = validarDatosReserva(
    $_SESSION["reservaTemporal"]
);

if ($errorReserva !== "") {

    http_response_code(400);

    exit(
        htmlspecialchars(
            $errorReserva,
            ENT_QUOTES,
            "UTF-8"
        )
    );
}


// =====================================
// OBTENER DATOS
// =====================================

$reservaTemporal =
    $_SESSION["reservaTemporal"];

$codUsuario =
    (int) $_SESSION["codUsuario"];

$codVuelo =
    (int) $reservaTemporal["codVuelo"];

$adultos =
    (int) $reservaTemporal["adultos"];

$menores =
    (int) $reservaTemporal["menores"];


// =====================================
// DATOS DEL TIPO DE VIAJE
// =====================================

$tipoViaje =
    $reservaTemporal["tipoViaje"]
    ?? "soloIda";

$origen =
    $reservaTemporal["origen"]
    ?? "";

$destino =
    $reservaTemporal["destino"]
    ?? "";

$fechaIda =
    $reservaTemporal["fechaIda"]
    ?? "";

$fechaVuelta =
    $reservaTemporal["fechaVuelta"]
    ?? "";

$tramo =
    $reservaTemporal["tramo"]
    ?? "ida";

$reservaIda =
    (int) (
        $reservaTemporal["reservaIda"]
        ?? 0
    );


// =====================================
// CREAR RESERVA
// =====================================

$resultado = crearReserva(
    $conexion,
    $codUsuario,
    $codVuelo,
    $adultos,
    $menores,
    $tipoViaje,
    $tramo,
    $reservaIda
);


// =====================================
// SI HUBO ERROR
// =====================================

if (!$resultado["ok"]) {

    http_response_code(409);

    exit(
        "No se pudo completar la reserva: "
        . htmlspecialchars(
            $resultado["mensaje"]
            ?? "Error desconocido.",
            ENT_QUOTES,
            "UTF-8"
        )
    );
}


// =====================================
// RESERVA CREADA
// =====================================

$codReserva =
    (int) $resultado["codReserva"];


// =====================================
// ELIMINAR DATOS TEMPORALES
// =====================================

unset(
    $_SESSION["reservaTemporal"],
    $_SESSION["crearReservaDesdeVuelo"],
    $_SESSION["datosPasajerosVuelo"],
    $_SESSION["restaurarReservaTemporal"]
);


// =====================================
// IDA Y VUELTA - RESERVA DE IDA
// =====================================

if (
    $tipoViaje === "idaVuelta"
    && $tramo === "ida"
) {

    $url =
        urlApp("resultadosVuelos.php")
        . "?tipoViaje=idaVuelta"
        . "&origen=" . urlencode($origen)
        . "&destino=" . urlencode($destino)
        . "&fechaIda=" . urlencode($fechaIda)
        . "&fechaVuelta=" . urlencode($fechaVuelta)
        . "&etapa=vuelta"
        . "&reservaIda=" . $codReserva
        . "#vuelo-vuelta";

    header("Location: " . $url, true, 303);

    exit();
}


// =====================================
// IDA Y VUELTA - RESERVA DE VUELTA
// =====================================

if (
    $tipoViaje === "idaVuelta"
    && $tramo === "vuelta"
) {

    $url =
        urlApp("usuario/reservas/gestionReservas.php")
        . "?desdeReserva=1"
        . "&tipoViaje=idaVuelta"
        . "&tramo=vuelta"
        . "&reservaIda=" . $reservaIda
        . "&reserva=" . $codReserva;

    header("Location: " . $url, true, 303);

    exit();
}


// =====================================
// SOLO IDA
// =====================================

$url =
    urlApp("usuario/reservas/gestionReservas.php")
    . "?desdeReserva=1"
    . "&tipoViaje=soloIda"
    . "&reserva=" . $codReserva;

header("Location: " . $url, true, 303);

exit();