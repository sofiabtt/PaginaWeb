<?php
require_once __DIR__ . "/php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/php/formularios.php';
prepararFormulario('vueloElegido.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "php/conexionBD.php";
include "php/consultasVuelos.php";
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

// La cantidad del buscador no sustituye la clasificación de pasajeros.
$cantidadBuscada = $_GET['cantidadPasajeros'] ?? $_POST['cantidadPasajeros'] ?? null;
if ($cantidadBuscada !== null) {
    $cantidadBuscada = (int) $cantidadBuscada;
}
$cantidadObligatoria = null;
// Al elegir regreso, la cantidad real de la reserva de ida prevalece.
if ($tipoViaje === 'idaVuelta' && $tramo === 'vuelta' && $reservaIda > 0 && isset($_SESSION['codUsuario'])) {
    $consultaCantidadIda = $conexion->prepare("SELECT cantidadPasajerosReserva FROM reservas WHERE codReserva = ? AND codUsuario = ?");
    $usuarioCantidadIda = (int) $_SESSION['codUsuario'];
    $consultaCantidadIda->bind_param('ii', $reservaIda, $usuarioCantidadIda);
    $consultaCantidadIda->execute();
    $cantidadIdaBD = $consultaCantidadIda->get_result()->fetch_assoc();
    $consultaCantidadIda->close();
    if ($cantidadIdaBD) {
        $cantidadBuscada = (int) $cantidadIdaBD['cantidadPasajerosReserva'];
        $cantidadObligatoria = $cantidadBuscada;
    }
}

$codVuelo = (int) (
    $_GET["codVuelo"]
    ?? $_POST["codVuelo"]
    ?? 0
);

if ($codVuelo <= 0) {
    die("No se seleccionó ningún vuelo.");
}

$vuelo = obtenerVueloElegido($conexion, $codVuelo);

if (!$vuelo) {
    die("No se encontró el vuelo seleccionado.");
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
        $campos['cantidadPasajeros'] = $cantidadBuscada;
    }
    foreach ($campos as $nombre => $valor) {
        echo '<input type="hidden" name="'
            . escaparVuelo($nombre)
            . '" value="'
            . escaparVuelo($valor)
            . '">';
    }
}

function campoPasajeroVuelo($nombre, $indice, $tipo = "text")
{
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

    $atributos = $tipo === "email"
        ? ' maxlength="254"'
        : ' maxlength="100"';

    $clases = $tipo === "date"
        ? "form-control"
        : "";

    if ($errorCampo !== "") {
        $clases .= " campo-invalido";
    }

    echo '<input type="'
        . escaparVuelo($tipo)
        . '" name="'
        . escaparVuelo($nombre)
        . '[]" value="'
        . escaparVuelo($valor)
        . '" class="'
        . escaparVuelo(trim($clases))
        . '"'
        . $atributos
        . ($errorCampo !== "" ? ' aria-invalid="true"' : '')
        . ' required>';

    if ($errorCampo !== "") {

        echo '<span class="error-campo">'
            . escaparVuelo($errorCampo)
            . '</span>';

    }
}


// =========================
// VARIABLES DEL FORMULARIO
// =========================

$pasoFormulario = 1;

$limitePasajeros = min(10, (int) $vuelo['asientosDisponibles'], $cantidadObligatoria ?? 10);
$adultos = max(1, min($cantidadBuscada ?? 1, $limitePasajeros));
$menores = 0;

$error = "";
$erroresAdultos = [];
$erroresMenores = [];

$reservaCreada = false;
$codReservaCreada = 0;


// =========================
// GUARDAR DATOS POR VUELO
// =========================

// Se usa una clave distinta por vuelo y tramo.
// Así no se mezclan pasajeros de vuelos diferentes.

$claveDatosVuelo = $codVuelo . "_" . $tramo . "_" . $reservaIda;

if (!isset($_SESSION["datosPasajerosVuelo"])) {
    $_SESSION["datosPasajerosVuelo"] = [];
}

$datosGuardados =
    $_SESSION["datosPasajerosVuelo"][$claveDatosVuelo] ?? [];


// =========================
// RESTAURAR RESERVA TEMPORAL
// =========================

if (
    !empty($_SESSION["restaurarReservaTemporal"])
    && isset($_SESSION["reservaTemporal"])
) {
    $reservaTemporal = $_SESSION["reservaTemporal"];

    if ((int) ($reservaTemporal["codVuelo"] ?? 0) === $codVuelo) {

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
    foreach (["adultos", "menores"] as $campoCantidad) {
        if (isset($_POST[$campoCantidad]) && !preg_match('/^(?:[0-9]|10)$/D', $_POST[$campoCantidad])) {
            http_response_code(400);
            exit('<p style="color:red">Cantidad de pasajeros inválida.</p>');
        }
    }


    // VOLVER A CANTIDAD DE PASAJEROS

    if ($accion === "volverCantidad") {

        $adultos = (int) ($_POST["adultos"] ?? 1);
        $menores = (int) ($_POST["menores"] ?? 0);

        $pasoFormulario = 1;
    }


    // VOLVER A DATOS DE PASAJEROS

    if (
        $accion === "volverDatos"
        || $accion === "volverResumen"
    ) {

        $adultos = (int) ($_POST["adultos"] ?? 1);
        $menores = (int) ($_POST["menores"] ?? 0);

        if (isset($_SESSION["reservaTemporal"])) {

            $temporal = $_SESSION["reservaTemporal"];

            if ((int) ($temporal["codVuelo"] ?? 0) === $codVuelo) {

                $adultos = (int) ($temporal["adultos"] ?? $adultos);
                $menores = (int) ($temporal["menores"] ?? $menores);
            }
        }

        foreach ($datosGuardados as $campo => $valores) {
            $_POST[$campo] = $valores;
        }

        $pasoFormulario = 2;
    }


    // PASO 1 - CANTIDAD

    if ($accion === "cantidad") {

        $adultos = (int) ($_POST["adultos"] ?? 0);
        $menores = (int) ($_POST["menores"] ?? 0);

        $totalPasajeros = $adultos + $menores;

        if ($adultos < 1) {

            $error = "Debe viajar al menos un adulto.";
            $pasoFormulario = 1;

        } elseif ($menores < 0) {

            $error = "La cantidad de menores no es válida.";
            $pasoFormulario = 1;

        } elseif ($cantidadObligatoria !== null && $totalPasajeros !== $cantidadObligatoria) {

            $error = "La suma de adultos y menores debe ser de " . $cantidadObligatoria . " pasajeros.";
            $pasoFormulario = 1;

        } elseif ($totalPasajeros > (int) $vuelo['asientosDisponibles']) {

            $error = "No hay suficientes asientos disponibles.";
            $pasoFormulario = 1;

        } elseif ($totalPasajeros > 10) {

            $error = "La reserva puede tener como máximo 10 pasajeros.";
            $pasoFormulario = 1;

        } else {

            $pasoFormulario = 2;
        }
    }


    // PASO 2 - DATOS DE PASAJEROS

    if ($accion === "datos") {

        $adultos = (int) ($_POST["adultos"] ?? 0);
        $menores = (int) ($_POST["menores"] ?? 0);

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


        // CONSERVAR LOS DATOS INGRESADOS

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

        // La validación común incluye cantidades, todos los pasajeros y contexto.
        $error = '';

        if ($error === "") {
            $error = validarDatosReserva(array_merge($_POST, $datosGuardados, ['codVuelo' => $codVuelo, 'cantidadPasajeros' => $cantidadObligatoria]));
        }
        if ($error === "") {
            $error = validarDisponibilidadReserva($conexion, array_merge($_POST, ['codVuelo' => $codVuelo]));
        }
        if ($error === "") {
            foreach ($datosGuardados as $campo => $valores) {
                $datosGuardados[$campo] = array_map('trim', $valores);
                $_POST[$campo] = $datosGuardados[$campo];
            }
            $_SESSION["datosPasajerosVuelo"][$claveDatosVuelo] = $datosGuardados;
            $pasoFormulario = 3;
        } else {
            $pasoFormulario = 2;
        }
    }


        // PASO 3 - RESERVAR

    if ($accion === "reservar") {

        $adultos = (int) ($_POST["adultos"] ?? 0);
        $menores = (int) ($_POST["menores"] ?? 0);

        foreach ($datosGuardados as $campo => $valores) {
            $_POST[$campo] = $valores;
        }

        $error = guardarReservaTemporal(
            $conexion,
            array_merge($_POST, [
                'codVuelo' => $codVuelo,
                'cantidadPasajeros' => $cantidadObligatoria,
                'adultos' => $_POST['adultos'] ?? null,
                'menores' => $_POST['menores'] ?? null,
                'tipoViaje' => $tipoViaje,
                'origen' => $origen,
                'destino' => $destino,
                'fechaIda' => $fechaIda,
                'fechaVuelta' => $fechaVuelta,
                'tramo' => $tramo,
                'reservaIda' => $reservaIda
            ])
        );

        if ($error !== "") {

            $pasoFormulario = 2;

        } else {

            // SI NECESITA INICIAR SESIÓN

            if (
                !isset($_SESSION["codUsuario"])
                || !isset($_SESSION["tipoUsuario"])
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

// PRG: recuperar sólo presentación y valores no sensibles.
extract(terminarFormulario('vueloElegido.php', [
    'error' => $error ?? '',
    'cantidadBuscada' => $cantidadBuscada,
    'erroresAdultos' => $erroresAdultos,
    'erroresMenores' => $erroresMenores,
    'pasoFormulario' => $pasoFormulario ?? '',
    'adultos' => $adultos ?? '',
    'menores' => $menores ?? '',
    'tipoViaje' => $tipoViaje ?? '',
    'origen' => $origen ?? '',
    'destino' => $destino ?? '',
    'fechaIda' => $fechaIda ?? '',
    'fechaVuelta' => $fechaVuelta ?? '',
    'tramo' => $tramo ?? '',
    'reservaIda' => $reservaIda ?? ''
], ['nombreAdulto', 'apellidoAdulto', 'emailAdulto', 'fechaAdulto', 'nombreMenor', 'apellidoMenor', 'emailMenor', 'fechaMenor', 'tipoViaje', 'origen', 'destino', 'fechaIda', 'fechaVuelta', 'tramo', 'reservaIda', 'cantidadPasajeros'], ['codVuelo' => $codVuelo]), EXTR_OVERWRITE);

// PRECIO
// =========================

$totalPasajeros = $adultos + $menores;

$precioOriginal = (float) $vuelo["precioVuelo"];
$descuento = (float) ($vuelo["descuentoPromocion"] ?? 0);
$precioConDescuento = calcularImporteReserva($precioOriginal, $descuento);
$precioTotal = $totalPasajeros >= 1 && $totalPasajeros <= 10
    ? calcularImporteReserva($precioOriginal, $descuento, $totalPasajeros)
    : 0;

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

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">
    <link rel="stylesheet" href="css/estilosVueloElegido.css">
    <link rel="stylesheet" href="css/progresoReserva.css?v=4">


    <!-- AJUSTES DE LOS BOTONES VOLVER Y REGISTRO -->

    <style>
        #datos-pasajeros .error-campo {
            display: block;
            color: #b00020;
            font-size: 13px;
            margin-top: 6px;
        }
        #datos-pasajeros input.campo-invalido {
            border-color: #b00020 !important;
        }
        #datos-pasajeros .error-campo:empty { display: none; }
    </style>

</head>

<body class="nuvia-vuelos nuvia-navbar nuvia-vuelo-elegido">

<?php include "includes/navbar.php"; ?>

<main class="contenedor-vuelo-elegido">

    <div class="container">


        <!-- =========================
             BOTÓN VOLVER SUPERIOR
        ========================= -->

        <div class="mb-4">

            <?php if ($pasoFormulario === 1) { ?>

                <a href="./" class="reporte-volver">
                    <i class="bi bi-arrow-left"></i>
                    Volver al inicio
                </a>

            <?php } else { ?>

                <form
                    method="POST"
                    action="<?php
                        echo $pasoFormulario === 2
                            ? '#cantidad-pasajeros'
                            : '#datos-pasajeros';
                    ?>"
                >
                    <?= campoTokenFormulario() ?>

                    <input
                        type="hidden"
                        name="accion"
                        value="<?php
                            echo $pasoFormulario === 2
                                ? 'volverCantidad'
                                : 'volverDatos';
                        ?>"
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
                        value="<?php echo $adultos; ?>"
                    >

                    <input
                        type="hidden"
                        name="menores"
                        value="<?php echo $menores; ?>"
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
        ========================= -->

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


                    <div class="timeline-paso <?php
                        echo $reservaCreada
                            ? 'completado'
                            : 'activo';
                    ?>">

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


                    <div class="timeline-paso <?php
                        echo $reservaCreada ? 'activo' : '';
                    ?>">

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
        ========================= -->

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

                    <div class="timeline-paso <?php
                        echo $tramo === 'ida'
                            ? 'activo'
                            : 'completado';
                    ?>">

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

                    <div class="timeline-paso <?php
                        echo $tramo === 'vuelta'
                            ? 'completado'
                            : '';
                    ?>">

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

                    <div class="timeline-paso <?php
                        echo $tramo === 'vuelta'
                            ? 'activo'
                            : '';
                    ?>">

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
        ========================= -->

        <h1 class="titulo-vuelo-elegido">
            Confirmá tu vuelo
        </h1>

        <div class="card tarjeta-vuelo-elegido">

            <div class="card-body">

                <div class="row align-items-center">

                    <div class="col-md-8">

                        <div class="aerolinea-vuelo mb-3">

                            <i class="bi bi-airplane"></i>

                            <?php
                            echo escaparVuelo(
                                $vuelo["nombreAerolinea"]
                            );
                            ?>

                        </div>


                        <div class="row align-items-center">

                            <div class="col-md-5">

                                <span class="texto-secundario">
                                    Origen
                                </span>

                                <h4>
                                    <?php
                                    echo escaparVuelo(
                                        $vuelo["origenVuelo"]
                                    );
                                    ?>
                                </h4>

                            </div>


                            <div class="col-md-2 text-center">

                                <i class="bi bi-arrow-right flecha-vuelo"></i>

                            </div>


                            <div class="col-md-5">

                                <span class="texto-secundario">
                                    Destino
                                </span>

                                <h4>
                                    <?php
                                    echo escaparVuelo(
                                        $vuelo["destinoVuelo"]
                                    );
                                    ?>
                                </h4>

                            </div>

                        </div>


                        <div class="datos-secundarios mt-4">

                            <span>
                                <i class="bi bi-calendar3"></i>

                                <?php
                                echo escaparVuelo(
                                    $vuelo["fechaSalidaVuelo"]
                                );
                                ?>
                            </span>

                            <span>
                                <i class="bi bi-clock"></i>

                                <?php
                                echo escaparVuelo(
                                    substr($vuelo["horaSalidaVuelo"], 0, 5)
                                );
                                ?>
                            </span>

                            <span>
                                <i class="bi bi-person"></i>

                                <?php
                                echo escaparVuelo(
                                    $vuelo["asientosDisponibles"]
                                );
                                ?>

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
                                $ <?php echo number_format($precioOriginal, 2, ",", "."); ?>
                            </div>
                            <span class="badge bg-success">
                                <?php echo escaparVuelo($descuento); ?>% OFF
                            </span>
                        <?php } ?>

                        <h2 class="precio-vuelo-elegido">
                            $ <?php echo number_format($precioConDescuento, 2, ",", "."); ?>
                        </h2>

                    </div>

                </div>

            </div>

        </div>


        <!-- =========================
             FORMULARIO DE RESERVA
        ========================= -->

        <div class="contenedor-reserva">


            <!-- =========================
                 PASO 1 - CANTIDAD
            ========================= -->

            <?php if ($pasoFormulario === 1) { ?>

                <div
                    class="tarjeta-reserva"
                    id="cantidad-pasajeros"
                >

                    <h2>Pasajeros</h2>
                    <p>Seleccioná cuántos adultos y menores viajan.</p>
                    <?php if ($cantidadObligatoria !== null) { ?>
                        <p>Para el regreso, deben viajar los mismos <?= $cantidadObligatoria ?> pasajeros de la ida.</p>
                    <?php } ?>

                    <?php if ($error !== "") { ?>

                        <p class="mensaje-error">
                            <?php echo escaparVuelo($error); ?>
                        </p>

                    <?php } ?>


                    <form
                        method="POST"
                        action="#datos-pasajeros"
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
                                    max="<?= max(1, $limitePasajeros - $menores) ?>"
                                    value="<?php echo $adultos; ?>"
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
                                    max="<?= max(0, $limitePasajeros - $adultos) ?>"
                                    value="<?php echo $menores; ?>"
                                    required
                                >

                                <small>
                                    Menores de 12 años
                                </small>

                            </div>

                        </div>


                        <p class="mt-3 mb-2" aria-live="polite">
                            <i class="bi bi-person"></i>
                            Asientos restantes después de tu selección:
                            <strong id="asientos-restantes"><?= max(0, (int) $vuelo['asientosDisponibles'] - $adultos - $menores) ?></strong>
                        </p>
                        <p id="aviso-cantidad" class="mensaje-error" aria-live="polite" hidden></p>
                        <small class="d-block mb-3">Máximo 10 pasajeros por reserva.</small>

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
            ========================= -->

            <?php if ($pasoFormulario === 2) { ?>

                <div
                    class="tarjeta-reserva"
                    id="datos-pasajeros"
                >

                    <h2>Datos de los pasajeros</h2>

                    <?php
                    $hayErroresIndividuales = false;

                    foreach ([$erroresAdultos, $erroresMenores] as $grupo) {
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

                    <?php if ($error !== "" && !$hayErroresIndividuales) { ?>

                        <p class="mensaje-error">
                            <?= escaparVuelo($error) ?>
                        </p>

                    <?php } ?>


                    <form
                        method="POST"
                        action="#resumen-reserva"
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
                            value="<?php echo $adultos; ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?php echo $menores; ?>"
                        >


                        <!-- ADULTOS -->

                        <?php for ($i = 0; $i < $adultos; $i++) { ?>

                            <div class="pasajero-card">

                                <h3>
                                    Adulto <?php echo $i + 1; ?>
                                </h3>

                                <div class="grid-datos">

                                    <div>

                                        <label>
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

                                        <label>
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

                                        <label>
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

                                        <label>
                                            Fecha de nacimiento
                                        </label>

                                        <input
                                            type="date"
                                            name="fechaAdulto[]"
                                            class="form-control <?= !empty($erroresAdultos[$i]['fecha']) ? 'campo-invalido' : '' ?>"

                                            value="<?php
                                                echo escaparVuelo(
                                                    $_POST["fechaAdulto"][$i] ?? ""
                                                );
                                            ?>"

                                            max="<?= date('Y-m-d', strtotime($i === 0 ? '-18 years' : '-12 years')) ?>"

                                            min="<?php
                                                echo date(
                                                    'Y-m-d',
                                                    strtotime('-116 years +1 day')
                                                );
                                            ?>"

                                            required
                                        >

                                        <?php if (!empty($erroresAdultos[$i]["fecha"])) { ?>

                                            <span class="error-campo">
                                                <?= escaparVuelo($erroresAdultos[$i]["fecha"]) ?>
                                            </span>

                                        <?php } ?>

                                    </div>

                                </div>

                            </div>

                        <?php } ?>


                        <!-- MENORES -->

                        <?php for ($i = 0; $i < $menores; $i++) { ?>

                            <div class="pasajero-card">

                                <h3>
                                    Menor <?php echo $i + 1; ?>
                                </h3>

                                <div class="grid-datos">

                                    <div>

                                        <label>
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

                                        <label>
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

                                        <label>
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

                                        <label>
                                            Fecha de nacimiento
                                        </label>

                                        <input
                                            type="date"
                                            name="fechaMenor[]"
                                            class="form-control <?= !empty($erroresMenores[$i]['fecha']) ? 'campo-invalido' : '' ?>"

                                            value="<?php
                                                echo escaparVuelo(
                                                    $_POST["fechaMenor"][$i] ?? ""
                                                );
                                            ?>"

                                            max="<?php echo date('Y-m-d'); ?>"

                                            min="<?php
                                                echo date(
                                                    'Y-m-d',
                                                    strtotime('-12 years +1 day')
                                                );
                                            ?>"

                                            required
                                        >
                                        <?php if (!empty($erroresMenores[$i]["fecha"])) { ?>

                                            <span class="error-campo">
                                                <?= escaparVuelo($erroresMenores[$i]["fecha"]) ?>
                                            </span>

                                        <?php } ?>

                                    </div>

                                </div>

                            </div>

                        <?php } ?>


                        <button
                            type="submit"
                            class="boton-principal"
                        >
                            Continuar al pago
                        </button>

                    </form>

                </div>

            <?php } ?>


            <!-- =========================
                 PASO 3 - RESUMEN
            ========================= -->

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
                            value="<?php echo $adultos; ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?php echo $menores; ?>"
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
                        <span><?php echo $descuento > 0 ? 'Precio original por pasajero' : 'Precio por pasajero'; ?></span>
                        <strong>
                            $ <?php echo number_format($precioOriginal, 2, ",", "."); ?>
                        </strong>
                    </div>

                    <?php if ($descuento > 0) { ?>
                        <div class="detalle-precio">
                            <span>Descuento aplicado</span>
                            <strong class="text-success">
                                <?php echo escaparVuelo($descuento); ?>%
                            </strong>
                        </div>
                        <div class="detalle-precio">
                            <span>Precio con descuento por pasajero</span>
                            <strong>
                                $ <?php echo number_format($precioConDescuento, 2, ",", "."); ?>
                            </strong>
                        </div>
                    <?php } ?>


                    <div class="detalle-precio">

                        <span>Adultos</span>

                        <strong>
                            <?php echo $adultos; ?>
                        </strong>

                    </div>


                    <div class="detalle-precio">

                        <span>Menores</span>

                        <strong>
                            <?php echo $menores; ?>
                        </strong>

                    </div>


                    <div class="detalle-precio">

                        <span>Total de pasajeros</span>

                        <strong>
                            <?php echo $totalPasajeros; ?>
                        </strong>

                    </div>


                    <div class="detalle-precio total">

                        <span>Precio total</span>

                        <strong>
                            $
                            <?php
                            echo number_format(
                                $precioTotal,
                                2,
                                ",",
                                "."
                            );
                            ?>
                        </strong>

                    </div>


                    <!-- RESERVAR -->

                    <form
                        method="POST"
                        action="<?php
                            echo (
                                !isset($_SESSION["codUsuario"])
                                || !isset($_SESSION["tipoUsuario"])
                                || !in_array(
                                $_SESSION["tipoUsuario"] ?? null,
                                ["usuario", "ceo", "administrador"],
                                true
                            )
                            )
                                ? '#necesitas-registrarte'
                                : '';
                        ?>"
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
                            value="<?php echo $adultos; ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?php echo $menores; ?>"
                        >


                        <!-- CONSERVAR ADULTOS -->

                        <?php for ($i = 0; $i < $adultos; $i++) { ?>

                            <?php foreach (
                                [
                                    "nombreAdulto",
                                    "apellidoAdulto",
                                    "emailAdulto",
                                    "fechaAdulto"
                                ] as $campo
                            ) { ?>

                                <input
                                    type="hidden"
                                    name="<?php echo escaparVuelo($campo); ?>[]"
                                    value="<?php
                                        echo escaparVuelo(
                                            $_POST[$campo][$i] ?? ""
                                        );
                                    ?>"
                                >

                            <?php } ?>

                        <?php } ?>


                        <!-- CONSERVAR MENORES -->

                        <?php for ($i = 0; $i < $menores; $i++) { ?>

                            <?php foreach (
                                [
                                    "nombreMenor",
                                    "apellidoMenor",
                                    "emailMenor",
                                    "fechaMenor"
                                ] as $campo
                            ) { ?>

                                <input
                                    type="hidden"
                                    name="<?php echo escaparVuelo($campo); ?>[]"
                                    value="<?php
                                        echo escaparVuelo(
                                            $_POST[$campo][$i] ?? ""
                                        );
                                    ?>"
                                >

                            <?php } ?>

                        <?php } ?>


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
            ========================= -->

            <?php if ($pasoFormulario === 4) { ?>

                <div
                    class="tarjeta-reserva tarjeta-registro"
                    id="necesitas-registrarte"
                >

                    <!-- VOLVER A LOS PASAJEROS -->

                    <form
                        method="POST"
                        action="#datos-pasajeros"
                        class="form-volver-registro"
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
                            value="<?php echo $adultos; ?>"
                        >

                        <input
                            type="hidden"
                            name="menores"
                            value="<?php echo $menores; ?>"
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
    const formulario = document.querySelector('#datos-pasajeros form');
    if (!formulario) return;

    const campos = [...formulario.querySelectorAll('.grid-datos input')];
    const principal = formulario.querySelector('input[name="fechaAdulto[]"]');

    function validarCampo(campo) {
        const mensaje = document.getElementById(campo.id + '-error');
        if (campo.dataset.errorServidor === 'true') return false;
        let error = '';
        const valor = campo.value.trim();
        const estado = campo.validity;

        if (estado.badInput) {
            error = 'Fecha de nacimiento inválida.';
        } else if (!valor) {
            error = 'Este campo es obligatorio.';
        } else if (campo.type === 'email' &&
                   (estado.typeMismatch || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor))) {
            error = 'Correo electrónico inválido.';
        } else if (campo.type === 'date') {
            if (valor > '<?= date('Y-m-d') ?>') {
                error = 'La fecha no puede ser futura.';
            } else if (estado.rangeOverflow) {
                error = campo === principal
                    ? 'El pasajero principal debe tener al menos 18 años.'
                    : 'El pasajero adulto debe tener al menos 12 años.';
            } else if (estado.rangeUnderflow) {
                error = campo.name === 'fechaMenor[]'
                    ? 'El pasajero menor debe tener menos de 12 años.'
                    : 'Fecha de nacimiento fuera del rango permitido.';
            }
        }
        if (!error && !estado.valid) error = 'Dato inválido.';

        mensaje.textContent = error ? '* ' + error : '';
        campo.classList.toggle('campo-invalido', Boolean(error));
        campo.setAttribute('aria-invalid', String(Boolean(error)));
        return !error;
    }

    campos.forEach((campo, indice) => {
        campo.id = 'pasajero-campo-' + indice;
        const etiqueta = campo.parentElement.querySelector('label');
        if (etiqueta) etiqueta.htmlFor = campo.id;
        // Reutilizar el mensaje generado por PHP, si existe.
        let mensaje = campo.nextElementSibling;
        if (!mensaje || !mensaje.classList.contains('error-campo')) {
            mensaje = document.createElement('span');
            mensaje.className = 'error-campo';
            campo.after(mensaje);
        }
        mensaje.id = campo.id + '-error';
        mensaje.setAttribute('aria-live', 'polite');
        campo.setAttribute('aria-describedby', mensaje.id);
        if (mensaje.textContent.trim()) {
            campo.dataset.errorServidor = 'true';
            campo.classList.add('campo-invalido');
            campo.setAttribute('aria-invalid', 'true');
        }

        if (campo.type === 'email' || campo.type === 'date') {
            campo.addEventListener('blur', () => validarCampo(campo));
            campo.addEventListener('change', () => {
                delete campo.dataset.errorServidor;
                validarCampo(campo);
            });
        }
        campo.addEventListener('input', () => {
            delete campo.dataset.errorServidor;
            if (campo.classList.contains('campo-invalido')) validarCampo(campo);
        });
    });

    formulario.addEventListener('submit', evento => {
        const invalidos = campos.filter(campo => !validarCampo(campo));
        if (invalidos.length) {
            evento.preventDefault();
            invalidos[0].focus();
        }
    });

    // Desactivar los avisos nativos solo cuando la validación propia está lista.
    formulario.noValidate = true;
})();
</script>

<script>
(() => {
    const adultos = document.getElementById('adultos');
    const menores = document.getElementById('menores');
    if (!adultos || !menores) return;
    const formulario = adultos.form;
    const restantes = document.getElementById('asientos-restantes');
    const aviso = document.getElementById('aviso-cantidad');
    const disponibles = <?= (int) $vuelo['asientosDisponibles'] ?>;
    const obligatorio = <?= json_encode($cantidadObligatoria) ?>;
    const limite = Math.min(10, disponibles, obligatorio ?? 10);
    const boton = formulario.querySelector('button[type="submit"]');

    function actualizar(campo) {
        const otro = campo === adultos ? menores : adultos;
        const minimo = campo === adultos ? 1 : 0;
        const minimoOtro = otro === adultos ? 1 : 0;
        if (campo && campo.value !== '' && Number.isInteger(campo.valueAsNumber)) {
            const maximo = Math.max(minimo, limite - Math.max(minimoOtro, Number(otro.value) || 0));
            campo.value = Math.max(minimo, Math.min(maximo, campo.valueAsNumber));
        }
        const a = adultos.valueAsNumber;
        const m = menores.valueAsNumber;
        adultos.max = Math.max(1, limite - (Number.isInteger(m) ? m : 0));
        menores.max = Math.max(0, limite - (Number.isInteger(a) ? a : 1));
        const total = (Number.isInteger(a) ? a : 0) + (Number.isInteger(m) ? m : 0);
        restantes.textContent = Math.max(0, disponibles - total);
        let error = '';
        if (!Number.isInteger(a) || !Number.isInteger(m) || a < 1 || m < 0) {
            error = 'Ingresá cantidades válidas. Debe viajar al menos un adulto.';
        } else if (total > disponibles) {
            error = 'No hay suficientes asientos disponibles.';
        } else if (total > 10) {
            error = 'La reserva admite como máximo 10 pasajeros.';
        } else if (obligatorio !== null && total !== obligatorio) {
            error = 'La cantidad debe coincidir con la reserva de ida.';
        }
        aviso.textContent = error || (total === limite ? (total === disponibles ? 'No quedan más asientos para agregar.' : 'Alcanzaste el máximo de pasajeros permitido.') : '');
        aviso.hidden = !aviso.textContent;
        boton.disabled = Boolean(error);
        return !error;
    }
    [adultos, menores].forEach(campo => {
        campo.addEventListener('input', () => actualizar(campo));
        campo.addEventListener('change', () => actualizar(campo));
    });
    formulario.addEventListener('submit', evento => {
        if (!actualizar(null)) evento.preventDefault();
    });
    actualizar(null);
})();
</script>

</body>
</html>