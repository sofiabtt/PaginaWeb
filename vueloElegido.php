<?php
require_once __DIR__ . "/php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/php/formularios.php";
prepararFormulario("vueloElegido.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/php/conexionBD.php";
require_once __DIR__ . "/php/consultasVuelos.php";
require_once __DIR__ . "/php/consultasPromociones.php";
require_once __DIR__ . "/php/procesarVueloElegido.php";


// =========================
// DATOS DE LA BÚSQUEDA
// =========================

foreach (
    [
        "tipoViaje" => "tipoViajeReserva",
        "origen" => "origenReserva",
        "destino" => "destinoReserva",
        "fechaIda" => "fechaIdaReserva",
        "fechaVuelta" => "fechaVueltaReserva",
        "tramo" => "tramoReserva"
    ] as $parametro => $claveSesion
) {
    if (isset($_GET[$parametro])) {
        $_SESSION[$claveSesion] = $_GET[$parametro];
    }
}

$tipoViaje = $_GET["tipoViaje"]
    ?? $_POST["tipoViaje"]
    ?? $_SESSION["tipoViajeReserva"]
    ?? "soloIda";

$origen = $_GET["origen"]
    ?? $_POST["origen"]
    ?? $_SESSION["origenReserva"]
    ?? "";

$destino = $_GET["destino"]
    ?? $_POST["destino"]
    ?? $_SESSION["destinoReserva"]
    ?? "";

$fechaIda = $_GET["fechaIda"]
    ?? $_POST["fechaIda"]
    ?? $_SESSION["fechaIdaReserva"]
    ?? "";

$fechaVuelta = $_GET["fechaVuelta"]
    ?? $_POST["fechaVuelta"]
    ?? $_SESSION["fechaVueltaReserva"]
    ?? "";

$tramo = $_GET["tramo"]
    ?? $_POST["tramo"]
    ?? $_SESSION["tramoReserva"]
    ?? "ida";

$reservaIda = (int) (
    $_GET["reservaIda"]
    ?? $_POST["reservaIda"]
    ?? $_SESSION["reservaTemporal"]["reservaIda"]
    ?? 0
);


// =========================
// CANTIDAD DE PASAJEROS
// =========================

$cantidadBuscada = $_GET["cantidadPasajeros"]
    ?? $_POST["cantidadPasajeros"]
    ?? null;

if ($cantidadBuscada !== null) {
    if (!esEnteroEnRango($cantidadBuscada, 1, 10)) {
        $cantidadBuscada = null;
    } else {
        $cantidadBuscada = (int) $cantidadBuscada;
    }
}

$cantidadObligatoria = null;

// En el regreso prevalece la cantidad de pasajeros
// registrada en la reserva de ida.

if ($tipoViaje === "idaVuelta" && $tramo === "vuelta") {

    if ($reservaIda <= 0 || empty($_SESSION["codUsuario"])) {
        http_response_code(400);
        exit("La reserva de ida no es válida.");
    }

    $consultaCantidadIda = $conexion->prepare(
        "SELECT cantidadPasajerosReserva
         FROM reservas
         WHERE codReserva = ?
           AND codUsuario = ?
           AND tramoReserva = 'ida'
           AND codReservaIda = codReserva
           AND estadoReserva = 'Pendiente de pago'
           AND fechaReserva > DATE_SUB(NOW(), INTERVAL 30 MINUTE)"
    );

    $usuarioCantidadIda = (int) $_SESSION["codUsuario"];

    try {

        $consultaCantidadIda->bind_param(
            "ii",
            $reservaIda,
            $usuarioCantidadIda
        );

        $consultaCantidadIda->execute();

        $cantidadIdaBD = $consultaCantidadIda
            ->get_result()
            ->fetch_assoc();

    } finally {
        $consultaCantidadIda->close();
    }

    if (
        !$cantidadIdaBD
        || !esEnteroEnRango(
            $cantidadIdaBD["cantidadPasajerosReserva"],
            1,
            10
        )
    ) {
        http_response_code(409);
        exit("La reserva de ida ya no está disponible.");
    }

    $cantidadBuscada = (int) $cantidadIdaBD["cantidadPasajerosReserva"];
    $cantidadObligatoria = $cantidadBuscada;
}


// =========================
// OBTENER VUELO
// =========================

$codVuelo = (int) (
    $_GET["codVuelo"]
    ?? $_POST["codVuelo"]
    ?? 0
);

if ($codVuelo <= 0) {
    http_response_code(400);
    exit("No se seleccionó ningún vuelo.");
}

$vuelo = obtenerVueloElegido($conexion, $codVuelo);

if (!$vuelo) {
    http_response_code(404);
    exit("No se encontró el vuelo seleccionado.");
}


// =========================
// FUNCIONES AUXILIARES
// =========================

function escaparVuelo($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}


function camposContextoVuelo(
    $codVuelo,
    $tipoViaje,
    $origen,
    $destino,
    $fechaIda,
    $fechaVuelta,
    $tramo,
    $reservaIda
) {
    global $cantidadBuscada;

    $campos = [
        "codVuelo" => $codVuelo,
        "tipoViaje" => $tipoViaje,
        "origen" => $origen,
        "destino" => $destino,
        "fechaIda" => $fechaIda,
        "fechaVuelta" => $fechaVuelta,
        "tramo" => $tramo,
        "reservaIda" => $reservaIda
    ];

    if ($cantidadBuscada !== null) {
        $campos["cantidadPasajeros"] = $cantidadBuscada;
    }

    foreach ($campos as $nombre => $valor) {

        echo '<input type="hidden" name="'
            . escaparVuelo($nombre)
            . '" value="'
            . escaparVuelo($valor)
            . '">';
    }
}


function campoPasajeroVuelo(
    $nombre,
    $indice,
    $tipo = "text"
) {
    global $erroresAdultos, $erroresMenores;

    $valores = $_POST[$nombre] ?? [];

    $valor = $valores[$indice] ?? "";

    if (!is_string($valor)) {
        $valor = "";
    }

    $esAdulto = str_ends_with($nombre, "Adulto");

    $errores = $esAdulto
        ? $erroresAdultos
        : $erroresMenores;

    $campo = str_replace(
        ["Adulto", "Menor"],
        "",
        $nombre
    );

    $errorCampo = $errores[$indice][$campo] ?? "";

    $id = $nombre . "-" . $indice;

    $atributos = "";

    if ($tipo === "email") {

        $atributos = ' maxlength="254"';

    } elseif ($tipo === "date") {

        if ($esAdulto) {

            $fechaMaxima = date(
                "Y-m-d",
                strtotime($indice === 0 ? "-18 years" : "-12 years")
            );

            $fechaMinima = date(
                "Y-m-d",
                strtotime("-116 years +1 day")
            );

        } else {

            $fechaMaxima = date("Y-m-d");

            $fechaMinima = date(
                "Y-m-d",
                strtotime("-12 years +1 day")
            );
        }

        $atributos =
            ' min="' . escaparVuelo($fechaMinima) . '"'
            . ' max="' . escaparVuelo($fechaMaxima) . '"';

    } else {

        $atributos = ' maxlength="100"';
    }

    $clases = $tipo === "date"
        ? "form-control"
        : "";

    if ($errorCampo !== "") {
        $clases .= " campo-invalido";
    }

    echo '<input type="'
        . escaparVuelo($tipo)
        . '" id="'
        . escaparVuelo($id)
        . '" name="'
        . escaparVuelo($nombre)
        . '[]" value="'
        . escaparVuelo($valor)
        . '" class="'
        . escaparVuelo(trim($clases))
        . '"'
        . $atributos
        . ' aria-invalid="'
        . ($errorCampo !== "" ? "true" : "false")
        . '"'
        . (
            $errorCampo !== ""
                ? ' aria-describedby="' . escaparVuelo($id) . '-error"'
                : ""
        )
        . ' required>';

    if ($errorCampo !== "") {

        echo '<span class="error-campo" id="'
            . escaparVuelo($id)
            . '-error">'
            . escaparVuelo($errorCampo)
            . '</span>';
    }
}


// =========================
// VARIABLES DEL FORMULARIO
// =========================

$pasoFormulario = 1;

$limitePasajeros = min(
    10,
    (int) $vuelo["asientosDisponibles"],
    $cantidadObligatoria ?? 10
);

$adultos = max(
    1,
    min(
        $cantidadBuscada ?? 1,
        $limitePasajeros
    )
);

$menores = 0;

$error = "";
$erroresAdultos = [];
$erroresMenores = [];

$reservaCreada = false;
$codReservaCreada = 0;


// =========================
// GUARDAR DATOS POR VUELO
// =========================

$claveDatosVuelo = $codVuelo
    . "_"
    . $tramo
    . "_"
    . $reservaIda;

if (!isset($_SESSION["datosPasajerosVuelo"])) {
    $_SESSION["datosPasajerosVuelo"] = [];
}

$datosGuardados =
    $_SESSION["datosPasajerosVuelo"][$claveDatosVuelo]
    ?? [];


// =========================
// RESTAURAR RESERVA TEMPORAL
// =========================

if (
    !empty($_SESSION["restaurarReservaTemporal"])
    && isset($_SESSION["reservaTemporal"])
) {

    $reservaTemporal = $_SESSION["reservaTemporal"];

    if (
        (int) ($reservaTemporal["codVuelo"] ?? 0) === $codVuelo
        && ($reservaTemporal["tramo"] ?? "ida") === $tramo
        && (int) ($reservaTemporal["reservaIda"] ?? 0) === $reservaIda
    ) {

        $adultos = (int) ($reservaTemporal["adultos"] ?? 1);
        $menores = (int) ($reservaTemporal["menores"] ?? 0);

        $cantidadBuscada = $adultos + $menores;

        $datosGuardados = [
            "nombreAdulto" => $reservaTemporal["nombreAdulto"] ?? [],
            "apellidoAdulto" => $reservaTemporal["apellidoAdulto"] ?? [],
            "emailAdulto" => $reservaTemporal["emailAdulto"] ?? [],
            "fechaAdulto" => $reservaTemporal["fechaAdulto"] ?? [],
            "nombreMenor" => $reservaTemporal["nombreMenor"] ?? [],
            "apellidoMenor" => $reservaTemporal["apellidoMenor"] ?? [],
            "emailMenor" => $reservaTemporal["emailMenor"] ?? [],
            "fechaMenor" => $reservaTemporal["fechaMenor"] ?? []
        ];

        $_SESSION["datosPasajerosVuelo"][$claveDatosVuelo] =
            $datosGuardados;

        $pasoFormulario = 3;

        unset($_SESSION["restaurarReservaTemporal"]);
    }
}

foreach ($datosGuardados as $campo => $valores) {

    if (!isset($_POST[$campo])) {
        $_POST[$campo] = $valores;
    }
}


// =========================
// PROCESAR FORMULARIOS
// =========================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    $accionesPermitidas = [
        "volverCantidad",
        "volverDatos",
        "volverResumen",
        "cantidad",
        "datos",
        "reservar"
    ];

    if (!in_array($accion, $accionesPermitidas, true)) {
        http_response_code(400);
        exit("La operación solicitada no es válida.");
    }

    $adultosIngresados = $_POST["adultos"] ?? null;
    $menoresIngresados = $_POST["menores"] ?? null;

    $errorCantidad = validarCantidadesReserva(
        $adultosIngresados,
        $menoresIngresados
    );

    if ($errorCantidad === "") {

        $adultos = (int) $adultosIngresados;
        $menores = (int) $menoresIngresados;

        $totalPasajeros = $adultos + $menores;

        if ($adultos < 1 || $menores < 0 || $totalPasajeros > 10) {

            $errorCantidad = "Debe viajar al menos un adulto y el máximo es de 10 pasajeros en total.";

        } elseif (
            $cantidadObligatoria !== null
            && $totalPasajeros !== $cantidadObligatoria
        ) {

            $errorCantidad =
                "La suma de adultos y menores debe ser de "
                . $cantidadObligatoria
                . " pasajeros.";

        } elseif (
            $totalPasajeros > (int) $vuelo["asientosDisponibles"]
        ) {

            $errorCantidad =
                "No hay suficientes asientos disponibles.";
        }

    } else {

        if (esEnteroEnRango($adultosIngresados, 0, 10)) {
            $adultos = (int) $adultosIngresados;
        }

        if (esEnteroEnRango($menoresIngresados, 0, 10)) {
            $menores = (int) $menoresIngresados;
        }
    }


    // VOLVER A CANTIDAD DE PASAJEROS

    if ($accion === "volverCantidad") {

        $pasoFormulario = 1;

    } elseif ($errorCantidad !== "") {

        $error = $errorCantidad;
        $pasoFormulario = 1;


    // VOLVER A DATOS DE PASAJEROS

    } elseif (
        $accion === "volverDatos"
        || $accion === "volverResumen"
    ) {

        foreach ($datosGuardados as $campo => $valores) {
            $_POST[$campo] = $valores;
        }

        $pasoFormulario = 2;


    // PASO 1 - CANTIDAD

    } elseif ($accion === "cantidad") {

        $pasoFormulario = 2;


    // PASO 2 - DATOS DE PASAJEROS

    } elseif ($accion === "datos") {

        $nombresAdultos = $_POST["nombreAdulto"] ?? [];
        $apellidosAdultos = $_POST["apellidoAdulto"] ?? [];
        $emailsAdultos = $_POST["emailAdulto"] ?? [];
        $fechasAdultos = $_POST["fechaAdulto"] ?? [];

        $nombresMenores = $_POST["nombreMenor"] ?? [];
        $apellidosMenores = $_POST["apellidoMenor"] ?? [];
        $emailsMenores = $_POST["emailMenor"] ?? [];
        $fechasMenores = $_POST["fechaMenor"] ?? [];

        $erroresAdultos = obtenerErroresPasajeros(
            $nombresAdultos,
            $apellidosAdultos,
            $emailsAdultos,
            $fechasAdultos,
            $adultos,
            true
        );

        $erroresMenores = obtenerErroresPasajeros(
            $nombresMenores,
            $apellidosMenores,
            $emailsMenores,
            $fechasMenores,
            $menores,
            false
        );

        $datosGuardados = [
            "nombreAdulto" => $nombresAdultos,
            "apellidoAdulto" => $apellidosAdultos,
            "emailAdulto" => $emailsAdultos,
            "fechaAdulto" => $fechasAdultos,
            "nombreMenor" => $nombresMenores,
            "apellidoMenor" => $apellidosMenores,
            "emailMenor" => $emailsMenores,
            "fechaMenor" => $fechasMenores
        ];

        $datosValidacion = array_merge(
            $_POST,
            $datosGuardados,
            [
                "codVuelo" => $codVuelo,
                "cantidadPasajeros" => $cantidadObligatoria,
                "tipoViaje" => $tipoViaje,
                "origen" => $origen,
                "destino" => $destino,
                "fechaIda" => $fechaIda,
                "fechaVuelta" => $fechaVuelta,
                "tramo" => $tramo,
                "reservaIda" => $reservaIda
            ]
        );

        $error = validarDatosReserva($datosValidacion);

        if ($error === "") {

            $error = validarDisponibilidadReserva(
                $conexion,
                $datosValidacion
            );
        }

        if ($error === "") {

            foreach ($datosGuardados as $campo => $valores) {

                $datosGuardados[$campo] = array_map(
                    "trim",
                    $valores
                );

                $_POST[$campo] = $datosGuardados[$campo];
            }

            $_SESSION["datosPasajerosVuelo"][$claveDatosVuelo] =
                $datosGuardados;

            $pasoFormulario = 3;

        } else {

            $pasoFormulario = 2;
        }


    // PASO 3 - RESERVAR

    } elseif ($accion === "reservar") {

        $camposPasajeros = [
            "nombreAdulto",
            "apellidoAdulto",
            "emailAdulto",
            "fechaAdulto",
            "nombreMenor",
            "apellidoMenor",
            "emailMenor",
            "fechaMenor"
        ];

        foreach ($camposPasajeros as $campo) {

            $_POST[$campo] = $datosGuardados[$campo] ?? [];
        }

        $error = guardarReservaTemporal(
            $conexion,
            array_merge(
                $_POST,
                [
                    "codVuelo" => $codVuelo,
                    "cantidadPasajeros" => $cantidadObligatoria,
                    "adultos" => $adultos,
                    "menores" => $menores,
                    "tipoViaje" => $tipoViaje,
                    "origen" => $origen,
                    "destino" => $destino,
                    "fechaIda" => $fechaIda,
                    "fechaVuelta" => $fechaVuelta,
                    "tramo" => $tramo,
                    "reservaIda" => $reservaIda
                ]
            )
        );

        if ($error !== "") {

            $pasoFormulario = 2;

        } else {

            if (
                !isset($_SESSION["codUsuario"])
                || !in_array(
                    $_SESSION["tipoUsuario"] ?? null,
                    ["usuario", "ceo", "administrador"],
                    true
                )
            ) {

                $_SESSION["restaurarReservaTemporal"] = true;

                $pasoFormulario = 4;

            } else {

                $_SESSION["crearReservaDesdeVuelo"] = true;

                require __DIR__ . "/usuario/reservas/crearReserva.php";

                exit();
            }
        }
    }
}


// =========================
// PRG
// =========================

extract(
    terminarFormulario(
        "vueloElegido.php",
        [
            "error" => $error,
            "cantidadBuscada" => $cantidadBuscada,
            "erroresAdultos" => $erroresAdultos,
            "erroresMenores" => $erroresMenores,
            "pasoFormulario" => $pasoFormulario,
            "adultos" => $adultos,
            "menores" => $menores,
            "tipoViaje" => $tipoViaje,
            "origen" => $origen,
            "destino" => $destino,
            "fechaIda" => $fechaIda,
            "fechaVuelta" => $fechaVuelta,
            "tramo" => $tramo,
            "reservaIda" => $reservaIda
        ],
        [
            "nombreAdulto",
            "apellidoAdulto",
            "emailAdulto",
            "fechaAdulto",
            "nombreMenor",
            "apellidoMenor",
            "emailMenor",
            "fechaMenor",
            "tipoViaje",
            "origen",
            "destino",
            "fechaIda",
            "fechaVuelta",
            "tramo",
            "reservaIda",
            "cantidadPasajeros"
        ],
        [
            "codVuelo" => $codVuelo
        ]
    ),
    EXTR_OVERWRITE
);


// =========================
// PRECIO
// =========================

$totalPasajeros = $adultos + $menores;

$precioOriginal = (float) $vuelo["precioVuelo"];

$descuento = (float) ($vuelo["descuentoPromocion"] ?? 0);

$precioConDescuento = calcularImporteReserva(
    $precioOriginal,
    $descuento
);

$precioTotal = $totalPasajeros >= 1 && $totalPasajeros <= 10
    ? calcularImporteReserva(
        $precioOriginal,
        $descuento,
        $totalPasajeros
    )
    : 0;

$usuarioIdentificado =
    isset($_SESSION["codUsuario"])
    && in_array(
        $_SESSION["tipoUsuario"] ?? null,
        ["usuario", "ceo", "administrador"],
        true
    );

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Vuelo elegido</title>

    <link
        rel="icon"
        type="image/png"
        href="imagenes/logo.png"
    >

    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/bootstrap-icons.css">

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108"
    >

    <link rel="stylesheet" href="css/estilosVueloElegido.css">
    <link rel="stylesheet" href="css/progresoReserva.css?v=4">

</head>

<body class="nuvia-vuelos nuvia-navbar nuvia-vuelo-elegido">

<?php include "includes/navbar.php"; ?>

<main id="contenido-principal" tabindex="-1" class="contenedor-vuelo-elegido">

    <div class="container">

        <!-- =========================
             BOTÓN VOLVER SUPERIOR
        ========================== -->

        <div class="mb-4">

            <?php if ($pasoFormulario === 1) { ?>

                <a href="./" class="reporte-volver">

                    <i class="bi bi-arrow-left"></i>

                    Volver al inicio

                </a>

            <?php } else { ?>

                <form
                    method="POST"
                    action="<?= $pasoFormulario === 2
                        ? '#cantidad-pasajeros'
                        : '#datos-pasajeros' ?>"
                    novalidate
                >

                    <?= campoTokenFormulario() ?>

                    <input
                        type="hidden"
                        name="accion"
                        value="<?= $pasoFormulario === 2
                            ? 'volverCantidad'
                            : 'volverDatos' ?>"
                    >

                    <?php
                    camposContextoVuelo(
                        $codVuelo,
                        $tipoViaje,
                        $origen,
                        $destino,
                        $fechaIda,
                        $fechaVuelta,
                        $tramo,
                        $reservaIda
                    );
                    ?>

                    <input
                        type="hidden"
                        name="adultos"
                        value="<?= $adultos ?>"
                    >

                    <input
                        type="hidden"
                        name="menores"
                        value="<?= $menores ?>"
                    >

                    <button
                        type="submit"
                        class="reporte-volver"
                    >

                        <i class="bi bi-arrow-left"></i>

                        Volver

                    </button>

                </form>

            <?php } ?>

        </div>


        <!-- =========================
             PROGRESO SOLO IDA
        ========================== -->

        <?php if ($tipoViaje === "soloIda") { ?>

            <div class="progreso-reserva mb-5">

                <div class="progreso-titulo">

                    <h2 class="meta-valor">
                        Obtener vuelo
                    </h2>

                </div>

                <div class="timeline-pasos">

                    <div class="timeline-paso completado">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 1
                            </span>

                            <div class="timeline-nombre">
                                Elegir vuelo de ida
                            </div>

                            <p class="timeline-detalle">
                                Vuelo seleccionado.
                            </p>

                        </div>

                    </div>

                    <div class="timeline-paso <?= $reservaCreada
                        ? 'completado'
                        : 'activo' ?>">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 2
                            </span>

                            <div class="timeline-nombre">
                                Completar la reserva
                            </div>

                            <p class="timeline-detalle">
                                Ingresá los datos de los pasajeros
                                y confirmá la reserva.
                            </p>

                        </div>

                    </div>

                    <div class="timeline-paso <?= $reservaCreada
                        ? 'activo'
                        : '' ?>">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 3
                            </span>

                            <div class="timeline-nombre">
                                Finalizar en Mis Reservas
                            </div>

                            <p class="timeline-detalle">
                                Después de reservar,
                                seguí a Mis Reservas para terminar.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


        <!-- =========================
             PROGRESO IDA Y VUELTA
        ========================== -->

        <?php } elseif ($tipoViaje === "idaVuelta") { ?>

            <div class="progreso-reserva progreso-ida-vuelta mb-5">

                <div class="progreso-titulo">

                    <h2 class="meta-valor">
                        Obtener vuelo
                    </h2>

                </div>

                <div class="timeline-pasos cinco-pasos">

                    <!-- PASO 1 -->

                    <div class="timeline-paso completado">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 1
                            </span>

                            <div class="timeline-nombre">
                                Elegir vuelo de ida
                            </div>

                            <p class="timeline-detalle">
                                Vuelo de ida seleccionado.
                            </p>

                        </div>

                    </div>


                    <!-- PASO 2 -->

                    <div class="timeline-paso <?= $tramo === 'ida'
                        ? 'activo'
                        : 'completado' ?>">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 2
                            </span>

                            <div class="timeline-nombre">
                                Completar reserva de ida
                            </div>

                            <p class="timeline-detalle">
                                Cargá los pasajeros y reservá la ida.
                            </p>

                        </div>

                    </div>


                    <!-- PASO 3 -->

                    <div class="timeline-paso <?= $tramo === 'vuelta'
                        ? 'completado'
                        : '' ?>">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 3
                            </span>

                            <div class="timeline-nombre">
                                Elegir vuelo de vuelta
                            </div>

                            <p class="timeline-detalle">
                                Seleccioná el vuelo de regreso.
                            </p>

                        </div>

                    </div>


                    <!-- PASO 4 -->

                    <div class="timeline-paso <?= $tramo === 'vuelta'
                        ? 'activo'
                        : '' ?>">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 4
                            </span>

                            <div class="timeline-nombre">
                                Completar reserva de vuelta
                            </div>

                            <p class="timeline-detalle">
                                Cargá los pasajeros y reservá la vuelta.
                            </p>

                        </div>

                    </div>


                    <!-- PASO 5 -->

                    <div class="timeline-paso">

                        <span class="timeline-punto"></span>

                        <div class="timeline-contenido">

                            <span class="timeline-etiqueta">
                                Paso 5
                            </span>

                            <div class="timeline-nombre">
                                Finalizar en Mis Reservas
                            </div>

                            <p class="timeline-detalle">
                                Confirmá las reservas
                                para completar el viaje.
                            </p>

                        </div>

                    </div>

                </div>

            </div>

        <?php } ?>


        <!-- =========================
             VUELO ELEGIDO
        ========================== -->

        <h1 class="titulo-vuelo-elegido">
            Confirmá tu vuelo
        </h1>

        <div class="card tarjeta-vuelo-elegido">

            <div class="card-body">

                <div class="row align-items-center">

                    <div class="col-md-8">

                        <div class="aerolinea-vuelo mb-3">

                            <i class="bi bi-airplane"></i>

                            <?= escaparVuelo($vuelo["nombreAerolinea"]) ?>

                        </div>

                        <div class="row align-items-center">

                            <div class="col-md-5">

                                <span class="texto-secundario">
                                    Origen
                                </span>

                                <h4 class="text-break">

                                    <?= escaparVuelo($vuelo["origenVuelo"]) ?>

                                </h4>

                            </div>

                            <div class="col-md-2 text-center">

                                <i class="bi bi-arrow-right flecha-vuelo"></i>

                            </div>

                            <div class="col-md-5">

                                <span class="texto-secundario">
                                    Destino
                                </span>

                                <h4 class="text-break">

                                    <?= escaparVuelo($vuelo["destinoVuelo"]) ?>

                                </h4>

                            </div>

                        </div>

                        <div class="datos-secundarios mt-4">

                            <span>

                                <i class="bi bi-calendar3"></i>

                                <?= escaparVuelo($vuelo["fechaSalidaVuelo"]) ?>

                            </span>

                            <span>

                                <i class="bi bi-clock"></i>

                                <?= escaparVuelo(
                                    substr($vuelo["horaSalidaVuelo"], 0, 5)
                                ) ?>

                            </span>

                            <span>

                                <i class="bi bi-person"></i>

                                <?= escaparVuelo($vuelo["asientosDisponibles"]) ?>

                                asientos disponibles

                            </span>

                        </div>

                    </div>

                    <div class="col-md-4 text-end">

                        <span class="texto-secundario">
                            Precio por pasajero
                        </span>

                        <?php if ($descuento > 0) { ?>

                            <div class="text-muted text-decoration-line-through">

                                $ <?= number_format(
                                    $precioOriginal,
                                    2,
                                    ",",
                                    "."
                                ) ?>

                            </div>

                            <span class="badge bg-success">

                                <?= escaparVuelo($descuento) ?>% OFF

                            </span>

                        <?php } ?>

                        <h2 class="precio-vuelo-elegido">

                            $ <?= number_format(
                                $precioConDescuento,
                                2,
                                ",",
                                "."
                            ) ?>

                        </h2>

                    </div>

                </div>

            </div>

        </div>


        <!-- =========================
             FORMULARIO DE RESERVA
        ========================== -->

        <div class="contenedor-reserva">


            <!-- =========================
                 PASO 1 - CANTIDAD
            ========================== -->

            <?php if ($pasoFormulario === 1) { ?>

                <div
                    class="tarjeta-reserva"
                    id="cantidad-pasajeros"
                >

                    <h2>Pasajeros</h2>

                    <p>
                        Seleccioná cuántos adultos y menores viajan.
                    </p>

                    <?php if ($cantidadObligatoria !== null) { ?>

                        <p>
                            Para el regreso, deben viajar los mismos
                            <?= $cantidadObligatoria ?>
                            pasajeros de la ida.
                        </p>

                    <?php } ?>

                    <?php if ($error !== "") { ?>

                        <p class="mensaje-error" role="alert">

                            <?= escaparVuelo($error) ?>

                        </p>

                    <?php } ?>

                    <form
                        method="POST"
                        action="#datos-pasajeros"
                        id="form-cantidad-pasajeros"
                        data-limite="<?= $limitePasajeros ?>"
                        data-obligatoria="<?= $cantidadObligatoria ?? '' ?>"
                    >

                        <?= campoTokenFormulario() ?>

                        <input
                            type="hidden"
                            name="accion"
                            value="cantidad"
                        >

                        <?php
                        camposContextoVuelo(
                            $codVuelo,
                            $tipoViaje,
                            $origen,
                            $destino,
                            $fechaIda,
                            $fechaVuelta,
                            $tramo,
                            $reservaIda
                        );
                        ?>

                        <div class="fila-pasajeros">

                            <div class="campo-pasajero">

                                <label for="adultos">
                                    Adultos
                                </label>

                                <input
                                    type="number"
                                    id="adultos"
                                    name="adultos"
                                    min="1"
                                    max="<?= max(0, $limitePasajeros - max(0, $menores)) ?>"
                                    step="1"
                                    value="<?= $adultos ?>"
                                    required
                                >

                                <small>
                                    12 años o más
                                </small>

                            </div>

                            <div class="campo-pasajero">

                                <label for="menores">
                                    Menores
                                </label>

                                <input
                                    type="number"
                                    id="menores"
                                    name="menores"
                                    min="0"
                                    max="<?= max(0, $limitePasajeros - max(1, $adultos)) ?>"
                                    step="1"
                                    value="<?= $menores ?>"
                                    required
                                >

                                <small>
                                    Menores de 12 años
                                </small>

                            </div>

                        </div>

                        <p class="mt-3 mb-2">

                            <i class="bi bi-person"></i>

                            Asientos disponibles:

                            <strong>

                                <?= (int) $vuelo["asientosDisponibles"] ?>

                            </strong>

                        </p>

                        <small class="d-block mb-3">

                            Máximo 10 pasajeros por reserva.
                            Debe viajar al menos un adulto.

                        </small>

                        <p id="total-pasajeros" class="mb-2" aria-live="polite"></p>
                        <p id="error-cantidad-pasajeros" class="mensaje-error" role="alert" hidden></p>

                        <button
                            type="submit"
                            class="boton-principal"
                        >

                            Siguiente

                        </button>

                    </form>

                </div>

            <?php } ?>


            <!-- =========================
                 PASO 2 - PASAJEROS
            ========================== -->

            <?php if ($pasoFormulario === 2) { ?>

                <div
                    class="tarjeta-reserva"
                    id="datos-pasajeros"
                >

                    <h2>Datos de los pasajeros</h2>

                    <?php

                    $hayErroresIndividuales = false;

                    foreach (
                        [$erroresAdultos, $erroresMenores]
                        as $grupo
                    ) {

                        foreach ($grupo as $campos) {

                            if (is_array($campos)) {

                                foreach ($campos as $mensaje) {

                                    if ($mensaje !== "") {

                                        $hayErroresIndividuales = true;
                                    }
                                }
                            }
                        }
                    }

                    ?>

                    <?php if (
                        $error !== ""
                        && (
                            !$hayErroresIndividuales
                            || isset($erroresAdultos["general"])
                            || isset($erroresMenores["general"])
                        )
                    ) { ?>

                        <p class="mensaje-error" role="alert">

                            <?= escaparVuelo($error) ?>

                        </p>

                    <?php } ?>

                    <form
                        method="POST"
                        action="#resumen-reserva"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>

                        <input
                            type="hidden"
                            name="accion"
                            value="datos"
                        >

                        <?php
                        camposContextoVuelo(
                            $codVuelo,
                            $tipoViaje,
                            $origen,
                            $destino,
                            $fechaIda,
                            $fechaVuelta,
                            $tramo,
                            $reservaIda
                        );
                        ?>

                        <input
                            type="hidden"
                            name="adultos"
                            value="<?= $adultos ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?= $menores ?>"
                        >


                        <!-- ADULTOS -->

                        <?php for ($i = 0; $i < $adultos; $i++) { ?>

                            <div class="pasajero-card">

                                <h3>

                                    Adulto <?= $i + 1 ?>

                                </h3>

                                <div class="grid-datos">

                                    <div>

                                        <label for="nombreAdulto-<?= $i ?>">
                                            Nombre
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "nombreAdulto",
                                            $i
                                        );
                                        ?>

                                    </div>

                                    <div>

                                        <label for="apellidoAdulto-<?= $i ?>">
                                            Apellido
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "apellidoAdulto",
                                            $i
                                        );
                                        ?>

                                    </div>

                                    <div>

                                        <label for="emailAdulto-<?= $i ?>">
                                            Email
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "emailAdulto",
                                            $i,
                                            "email"
                                        );
                                        ?>

                                    </div>

                                    <div>

                                        <label for="fechaAdulto-<?= $i ?>">
                                            Fecha de nacimiento
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "fechaAdulto",
                                            $i,
                                            "date"
                                        );
                                        ?>

                                    </div>

                                </div>

                            </div>

                        <?php } ?>


                        <!-- MENORES -->

                        <?php for ($i = 0; $i < $menores; $i++) { ?>

                            <div class="pasajero-card">

                                <h3>

                                    Menor <?= $i + 1 ?>

                                </h3>

                                <div class="grid-datos">

                                    <div>

                                        <label for="nombreMenor-<?= $i ?>">
                                            Nombre
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "nombreMenor",
                                            $i
                                        );
                                        ?>

                                    </div>

                                    <div>

                                        <label for="apellidoMenor-<?= $i ?>">
                                            Apellido
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "apellidoMenor",
                                            $i
                                        );
                                        ?>

                                    </div>

                                    <div>

                                        <label for="emailMenor-<?= $i ?>">
                                            Email
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "emailMenor",
                                            $i,
                                            "email"
                                        );
                                        ?>

                                    </div>

                                    <div>

                                        <label for="fechaMenor-<?= $i ?>">
                                            Fecha de nacimiento
                                        </label>

                                        <?php
                                        campoPasajeroVuelo(
                                            "fechaMenor",
                                            $i,
                                            "date"
                                        );
                                        ?>

                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                        <button
                            type="submit"
                            class="boton-principal"
                        >

                            Siguiente

                        </button>

                    </form>

                </div>

            <?php } ?>


            <!-- =========================
                 PASO 3 - RESUMEN
            ========================== -->

            <?php if ($pasoFormulario === 3) { ?>

                <div
                    class="tarjeta-reserva"
                    id="resumen-reserva"
                >

                    <!-- VOLVER A PASAJEROS -->

                    <form
                        method="POST"
                        action="#datos-pasajeros"
                        class="mb-3"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>

                        <input
                            type="hidden"
                            name="accion"
                            value="volverDatos"
                        >

                        <?php
                        camposContextoVuelo(
                            $codVuelo,
                            $tipoViaje,
                            $origen,
                            $destino,
                            $fechaIda,
                            $fechaVuelta,
                            $tramo,
                            $reservaIda
                        );
                        ?>

                        <input
                            type="hidden"
                            name="adultos"
                            value="<?= $adultos ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?= $menores ?>"
                        >

                        <button
                            type="submit"
                            class="reporte-volver"
                        >

                            <i class="bi bi-arrow-left"></i>

                            Volver a los pasajeros

                        </button>

                    </form>

                    <h2>Datos de la reserva</h2>

                    <div class="detalle-precio">

                        <span>

                            <?= $descuento > 0
                                ? "Precio original por pasajero"
                                : "Precio por pasajero" ?>

                        </span>

                        <strong>

                            $ <?= number_format(
                                $precioOriginal,
                                2,
                                ",",
                                "."
                            ) ?>

                        </strong>

                    </div>

                    <?php if ($descuento > 0) { ?>

                        <div class="detalle-precio">

                            <span>
                                Descuento aplicado
                            </span>

                            <strong class="text-success">

                                <?= escaparVuelo($descuento) ?>%

                            </strong>

                        </div>

                        <div class="detalle-precio">

                            <span>
                                Precio con descuento por pasajero
                            </span>

                            <strong>

                                $ <?= number_format(
                                    $precioConDescuento,
                                    2,
                                    ",",
                                    "."
                                ) ?>

                            </strong>

                        </div>

                    <?php } ?>

                    <div class="detalle-precio">

                        <span>Adultos</span>

                        <strong>
                            <?= $adultos ?>
                        </strong>

                    </div>

                    <div class="detalle-precio">

                        <span>Menores</span>

                        <strong>
                            <?= $menores ?>
                        </strong>

                    </div>

                    <div class="detalle-precio">

                        <span>Total de pasajeros</span>

                        <strong>
                            <?= $totalPasajeros ?>
                        </strong>

                    </div>

                    <div class="detalle-precio total">

                        <span>Precio total</span>

                        <strong>

                            $ <?= number_format(
                                $precioTotal,
                                2,
                                ",",
                                "."
                            ) ?>

                        </strong>

                    </div>


                    <!-- RESERVAR -->

                    <form
                        method="POST"
                        action="<?= !$usuarioIdentificado
                            ? '#necesitas-registrarte'
                            : '' ?>"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>

                        <input
                            type="hidden"
                            name="accion"
                            value="reservar"
                        >

                        <?php
                        camposContextoVuelo(
                            $codVuelo,
                            $tipoViaje,
                            $origen,
                            $destino,
                            $fechaIda,
                            $fechaVuelta,
                            $tramo,
                            $reservaIda
                        );
                        ?>

                        <input
                            type="hidden"
                            name="adultos"
                            value="<?= $adultos ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?= $menores ?>"
                        >

                        <button
                            type="submit"
                            class="boton-pagar"
                        >

                            Reservar

                        </button>

                        <p class="mensaje-reserva">

                            <i class="bi bi-clock"></i>

                            Una vez realizada la reserva,
                            tendrás 30 minutos para completar el pago.
                            Pasado ese tiempo, la reserva
                            se cancelará automáticamente.

                        </p>

                    </form>

                </div>

            <?php } ?>


            <!-- =========================
                 PASO 4 - REGISTRO
            ========================== -->

            <?php if ($pasoFormulario === 4) { ?>

                <div
                    class="tarjeta-reserva tarjeta-registro"
                    id="necesitas-registrarte"
                >

                    <form
                        method="POST"
                        action="#datos-pasajeros"
                        class="form-volver-registro"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>

                        <input
                            type="hidden"
                            name="accion"
                            value="volverDatos"
                        >

                        <?php
                        camposContextoVuelo(
                            $codVuelo,
                            $tipoViaje,
                            $origen,
                            $destino,
                            $fechaIda,
                            $fechaVuelta,
                            $tramo,
                            $reservaIda
                        );
                        ?>

                        <input
                            type="hidden"
                            name="adultos"
                            value="<?= $adultos ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?= $menores ?>"
                        >

                        <button
                            type="submit"
                            class="reporte-volver"
                        >

                            <i class="bi bi-arrow-left"></i>

                            Volver a los pasajeros

                        </button>

                    </form>

                    <div class="icono-registro">

                        <i class="bi bi-person-circle"></i>

                    </div>

                    <h2>Necesitás registrarte</h2>

                    <p>

                        Para continuar con la reserva
                        tenés que crear una cuenta.

                    </p>

                    <p>

                        No vas a perder los datos de tu vuelo
                        ni los pasajeros ingresados.

                    </p>

                    <div class="modal-botones">

                        <a
                            href="registro.php"
                            class="btn-ir-registro"
                        >

                            Ir al registro

                        </a>

                        <a
                            href="inicioSesion.php"
                            class="btn-cancelar"
                        >

                            Ya tengo cuenta

                        </a>

                    </div>

                </div>

            <?php } ?>

        </div>

    </div>

</main>

<?php include "includes/footer.php"; ?>

<script src="js/bootstrap.bundle.min.js"></script>

<script>
(() => {
    const formulario = document.getElementById('form-cantidad-pasajeros');
    if (!formulario) return;

    const adultos = document.getElementById('adultos');
    const menores = document.getElementById('menores');
    const totalTexto = document.getElementById('total-pasajeros');
    const errorTexto = document.getElementById('error-cantidad-pasajeros');
    const siguiente = formulario.querySelector('button[type="submit"]');
    const limite = Number(formulario.dataset.limite);
    const obligatoria = formulario.dataset.obligatoria === ''
        ? null : Number(formulario.dataset.obligatoria);

    function validarCantidad() {
        const a = adultos.valueAsNumber;
        const m = menores.valueAsNumber;
        const adultosValidos = Number.isInteger(a) && a >= 1;
        const menoresValidos = Number.isInteger(m) && m >= 0;
        adultos.max = Math.max(0, limite - (menoresValidos ? m : 0));
        menores.max = Math.max(0, limite - (adultosValidos ? a : 1));

        let error = '';
        if (!adultosValidos || !menoresValidos) {
            error = 'Ingresá cantidades enteras. Debe viajar al menos un adulto.';
        } else if (a + m > limite) {
            error = 'No podés superar los ' + limite + ' pasajeros en total.';
        } else if (obligatoria !== null && a + m !== obligatoria) {
            error = 'Para el regreso deben viajar ' + obligatoria + ' pasajeros.';
        }

        totalTexto.textContent = 'Total de pasajeros: ' +
            (adultosValidos && menoresValidos ? a + m : '—') + ' / ' + limite;
        errorTexto.textContent = error;
        errorTexto.hidden = error === '';
        siguiente.disabled = error !== '';
        return error === '';
    }

    adultos.addEventListener('input', validarCantidad);
    menores.addEventListener('input', validarCantidad);
    formulario.addEventListener('submit', (evento) => {
        if (!validarCantidad()) evento.preventDefault();
    });
    validarCantidad();
})();
</script>

</body>

</html>