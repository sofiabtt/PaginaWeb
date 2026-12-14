<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";


// =====================================
// VALIDAR IDENTIFICADOR
// =====================================

$codReserva = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1,
            "max_range" => 2147483647
        ]
    ]
);

if ($codReserva === false || $codReserva === null) {

    header("Location: gestionReservas.php");
    exit();

}

$codUsuario = (int) $_SESSION["codUsuario"];


// =====================================
// OBTENER RESERVA Y SUS TRAMOS
// =====================================

$reserva = obtenerDetalleReserva(
    $conexion,
    $codReserva,
    $codUsuario
);

if (!$reserva) {

    header("Location: gestionReservas.php");
    exit();

}

$tramos = obtenerTramosReserva(
    $conexion,
    $codReserva,
    $codUsuario
);

if (empty($tramos)) {

    header("Location: gestionReservas.php");
    exit();

}

usort(
    $tramos,
    fn($a, $b) =>
        (int) $a["codReserva"]
        <=> (int) $b["codReserva"]
);


// =====================================
// FUNCIONES DE PRESENTACIÓN
// =====================================

function escaparDetalle($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}


function importeDetalle($importe)
{
    return "$ " . number_format(
        (float) $importe,
        2,
        ",",
        "."
    );
}


// =====================================
// IDENTIFICAR TIPO DE VIAJE
// =====================================

$tiposTramo = array_column(
    $tramos,
    "tramoReserva"
);

$esSoloIda =
    $tiposTramo === ["soloIda"];

$esIdaVuelta =
    $tiposTramo === ["ida", "vuelta"];

$esIdaIncompleta =
    $tiposTramo === ["ida"];

$esViajeValido =
    $esSoloIda
    || $esIdaVuelta
    || $esIdaIncompleta;

$codReservaPrincipal =
    (int) $tramos[0]["codReserva"];


// =====================================
// ESTADO DEL VIAJE
// =====================================

$cantidadTramos = count($tramos);

$cantidadConfirmadas = 0;

$cantidadPendientes = 0;

$cantidadCanceladas = 0;

$totalCentavos = 0;

foreach ($tramos as $tramo) {

    $estado = strtolower(
        trim($tramo["estadoReserva"])
    );

    if ($estado === "confirmada") {

        $cantidadConfirmadas++;

    } elseif ($estado === "pendiente de pago") {

        $cantidadPendientes++;

    } elseif ($estado === "cancelada") {

        $cantidadCanceladas++;

    }

    $totalCentavos += (int) round(
        (float) $tramo["precioFinalReserva"] * 100
    );

}

$totalViaje = $totalCentavos / 100;

$esConfirmada =
    $cantidadConfirmadas === $cantidadTramos;

$esPendiente =
    $cantidadPendientes === $cantidadTramos;

$esCancelada =
    $cantidadCanceladas === $cantidadTramos;


// =====================================
// TIEMPO RESTANTE PARA PAGAR
// =====================================

$reservaVencida = false;

$minutosRestantes = 0;

if ($esPendiente) {

    $inicioPlazo =
        $tramos[0]["inicioPlazoPago"];

    $consultaTiempo = $conexion->prepare(

        "SELECT GREATEST(
            0,
            TIMESTAMPDIFF(
                SECOND,
                NOW(),
                DATE_ADD(?, INTERVAL 30 MINUTE)
            )
        ) AS segundosRestantes"

    );

    try {

        $consultaTiempo->bind_param(
            "s",
            $inicioPlazo
        );

        $consultaTiempo->execute();

        $resultadoTiempo = $consultaTiempo
            ->get_result()
            ->fetch_assoc();

        $segundosRestantes =
            (int) $resultadoTiempo["segundosRestantes"];

    } finally {

        $consultaTiempo->close();

    }

    foreach ($tramos as $tramo) {

        if (!(int) $tramo["plazoVigente"]) {

            $segundosRestantes = 0;

        }

    }

    $minutosRestantes = (int) ceil(
        $segundosRestantes / 60
    );

    $reservaVencida =
        $segundosRestantes <= 0;

}


// =====================================
// ESTADO VISUAL
// =====================================

if (!$esViajeValido) {

    $claseEstado = "bg-danger";

    $textoEstado = "No disponible";

} elseif ($esConfirmada) {

    $claseEstado = "bg-success";

    $textoEstado = "Confirmada";

} elseif ($esCancelada) {

    $claseEstado = "bg-danger";

    $textoEstado = "Cancelada";

} elseif ($reservaVencida) {

    $claseEstado = "bg-danger";

    $textoEstado = "Plazo vencido";

} elseif ($esPendiente) {

    $claseEstado = "bg-warning text-dark";

    $textoEstado = "Pendiente de pago";

} else {

    $claseEstado = "bg-secondary";

    $textoEstado = "No disponible";

}


// =====================================
// ACCIONES DISPONIBLES
// =====================================

$puedePagarViaje =
    $esViajeValido
    && $esPendiente
    && !$reservaVencida;

$puedeImprimir =
    $esViajeValido
    && $esConfirmada;

$rutaPago =
    "pagarReserva.php?id="
    . $codReservaPrincipal;


// =====================================
// BOTÓN VOLVER
// =====================================

if ($esConfirmada) {

    $rutaVolver = "../historialCompras.php";

    $textoVolver = "Volver a mis viajes";

} else {

    $rutaVolver = "gestionReservas.php";

    $textoVolver = "Volver a reservas pendientes";

}


// =====================================
// DESCRIPCIÓN DEL VIAJE
// =====================================

if ($esIdaVuelta) {

    $tipoViaje = "Ida y vuelta";

} elseif ($esIdaIncompleta) {

    $tipoViaje = "Ida y vuelta (vuelta pendiente)";

} elseif ($esSoloIda) {

    $tipoViaje = "Solo ida";

} else {

    $tipoViaje = "Viaje no disponible";

}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Detalle de reserva</title>

    <link
        rel="icon"
        type="image/png"
        href="../../imagenes/logo.png"
    >

    <link
        rel="stylesheet"
        href="../../css/bootstrap.min.css"
    >

    <link
        rel="stylesheet"
        href="../../css/bootstrap-icons.css"
    >

    <link
        rel="stylesheet"
        href="<?= escaparDetalle(urlApp('css/estilos.css')) ?>?v=20261213"
    >

</head>

<body class="nuvia-usuario nuvia-navbar nuvia-detalle-reserva">

    <?php include __DIR__ . "/../../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>

                    <?= $esConfirmada
                        ? "Detalle del viaje"
                        : "Detalle de la reserva" ?>

                </h1>

                <p>

                    <?= $esConfirmada
                        ? "Consultá toda la información de tu viaje confirmado."
                        : "Consultá toda la información de tu reserva." ?>

                </p>

            </div>

            <a
                href="<?= escaparDetalle($rutaVolver) ?>"
                class="btn btn-outline-secondary no-imprimir"
            >

                <i class="bi bi-arrow-left"></i>

                <?= escaparDetalle($textoVolver) ?>

            </a>

        </section>


        <!-- AVISO DE PAGO PENDIENTE -->

        <?php if ($puedePagarViaje): ?>

            <div
                class="alert alert-warning no-imprimir"
                role="status"
            >

                <i class="bi bi-clock"></i>

                Tenés <?= $minutosRestantes ?> minutos
                aproximadamente para completar el pago
                de tu viaje.

            </div>

        <?php endif; ?>


        <!-- AVISO DE RESERVA VENCIDA -->

        <?php if ($reservaVencida): ?>

            <div
                class="alert alert-danger no-imprimir"
                role="alert"
            >

                <i class="bi bi-exclamation-triangle-fill"></i>

                El plazo de 30 minutos para realizar
                el pago finalizó.

                Esta reserva ya no está disponible
                para pagar.

            </div>

        <?php endif; ?>


        <!-- AVISO DE IDA INCOMPLETA -->

        <?php if ($esIdaIncompleta && $puedePagarViaje): ?>

            <div class="alert alert-info no-imprimir">

                Todavía no seleccionaste el vuelo de vuelta.

                Podés completar el viaje o confirmar
                únicamente la ida.

            </div>

        <?php endif; ?>


        <!-- DETALLE DE CADA TRAMO -->

        <?php foreach ($tramos as $tramo): ?>

            <section class="detalle-reserva-card">

                <div class="detalle-reserva-encabezado">

                    <div>

                        <span class="detalle-reserva-label">

                            <?php if ($tramo["tramoReserva"] === "ida"): ?>

                                Reserva de ida

                            <?php elseif ($tramo["tramoReserva"] === "vuelta"): ?>

                                Reserva de vuelta

                            <?php else: ?>

                                Reserva

                            <?php endif; ?>

                        </span>

                        <h2>

                            <?= (int) $tramo["codReserva"] ?>

                        </h2>

                    </div>

                    <span class="badge <?= escaparDetalle($claseEstado) ?>">

                        <?= escaparDetalle($textoEstado) ?>

                    </span>

                </div>

                <hr>

                <div class="detalle-reserva-grid">


                    <!-- AEROLÍNEA -->

                    <div class="detalle-item">

                        <span>Aerolínea</span>

                        <strong class="text-break">

                            <?= escaparDetalle(
                                $tramo["nombreAerolinea"]
                            ) ?>

                        </strong>

                    </div>


                    <!-- CÓDIGO DE VUELO -->

                    <div class="detalle-item">

                        <span>Código de vuelo</span>

                        <strong>

                            <?= (int) $tramo["codVuelo"] ?>

                        </strong>

                    </div>


                    <!-- ORIGEN -->

                    <div class="detalle-item">

                        <span>Origen</span>

                        <strong class="text-break">

                            <?= escaparDetalle(
                                $tramo["origenVuelo"]
                            ) ?>

                        </strong>

                    </div>


                    <!-- DESTINO -->

                    <div class="detalle-item">

                        <span>Destino</span>

                        <strong class="text-break">

                            <?= escaparDetalle(
                                $tramo["destinoVuelo"]
                            ) ?>

                        </strong>

                    </div>


                    <!-- FECHA DE SALIDA -->

                    <div class="detalle-item">

                        <span>Fecha de salida</span>

                        <strong>

                            <?= date(
                                "d/m/Y",
                                strtotime(
                                    $tramo["fechaSalidaVuelo"]
                                )
                            ) ?>

                        </strong>

                    </div>


                    <!-- HORA DE SALIDA -->

                    <div class="detalle-item">

                        <span>Hora de salida</span>

                        <strong>

                            <?= escaparDetalle(
                                substr(
                                    $tramo["horaSalidaVuelo"],
                                    0,
                                    5
                                )
                            ) ?>

                        </strong>

                    </div>


                    <!-- CANTIDAD DE PASAJEROS -->

                    <div class="detalle-item">

                        <span>Cantidad de pasajeros</span>

                        <strong>

                            <?= (int) $tramo["cantidadPasajerosReserva"] ?>

                        </strong>

                    </div>


                    <!-- FECHA DE RESERVA -->

                    <div class="detalle-item">

                        <span>Fecha de reserva</span>

                        <strong>

                            <?= date(
                                "d/m/Y H:i",
                                strtotime(
                                    $tramo["fechaReserva"]
                                )
                            ) ?>

                        </strong>

                    </div>


                    <!-- PRECIO DEL TRAMO -->

                    <div class="detalle-item">

                        <span>

                            <?= $esIdaVuelta
                                ? "Precio del tramo"
                                : "Precio de la reserva" ?>

                        </span>

                        <strong class="precio-detalle">

                            <?= importeDetalle(
                                $tramo["precioFinalReserva"]
                            ) ?>

                        </strong>

                    </div>

                </div>

            </section>

        <?php endforeach; ?>


        <!-- RESUMEN DEL VIAJE -->

        <section class="detalle-reserva-card">

            <div class="detalle-reserva-encabezado">

                <h2 class="h4 mb-0">

                    Resumen del viaje

                </h2>

                <span class="badge <?= escaparDetalle($claseEstado) ?>">

                    <?= escaparDetalle($textoEstado) ?>

                </span>

            </div>

            <hr>

            <div class="detalle-reserva-grid">


                <!-- TIPO DE VIAJE -->

                <div class="detalle-item">

                    <span>Tipo de viaje</span>

                    <strong>

                        <?= escaparDetalle($tipoViaje) ?>

                    </strong>

                </div>


                <!-- IMPORTE TOTAL -->

                <div class="detalle-item">

                    <span>

                        <?= $esConfirmada
                            ? "Importe total abonado"
                            : "Importe total del viaje" ?>

                    </span>

                    <strong class="precio-detalle">

                        <?= importeDetalle($totalViaje) ?>

                    </strong>

                </div>

            </div>


            <!-- ACCIONES -->

            <?php if ($puedeImprimir || $puedePagarViaje): ?>

                <hr>

                <div class="acciones-detalle no-imprimir d-flex justify-content-end gap-2 flex-wrap">


                    <!-- IMPRIMIR COMPROBANTE -->

                    <?php if ($puedeImprimir): ?>

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            onclick="window.print()"
                        >

                            <i class="bi bi-printer"></i>

                            Imprimir comprobante

                        </button>

                    <?php endif; ?>


                    <!-- COMPLETAR VUELTA -->

                    <?php if ($esIdaIncompleta && $puedePagarViaje): ?>

                        <?php

                        $paramsVuelta = [

                            "tipoViaje" => "idaVuelta",

                            "etapa" => "vuelta",

                            "reservaIda" => $codReservaPrincipal

                        ];

                        ?>

                        <a
                            href="../../resultadosVuelos.php?<?= escaparDetalle(http_build_query($paramsVuelta)) ?>#vuelo-vuelta"
                            class="btn btn-outline-secondary"
                        >

                            Elegir vuelta

                        </a>

                    <?php endif; ?>


                    <!-- PAGAR VIAJE -->

                    <?php if ($puedePagarViaje): ?>

                        <a
                            href="<?= escaparDetalle($rutaPago) ?>"
                            class="btn btn-success"
                        >

                            <i class="bi bi-credit-card"></i>

                            <?php if ($esIdaVuelta): ?>

                                Pagar ida y vuelta

                            <?php elseif ($esIdaIncompleta): ?>

                                Pagar solo ida

                            <?php else: ?>

                                Pagar y confirmar

                            <?php endif; ?>

                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php include __DIR__ . "/../../includes/footer.php"; ?>

    <script src="../../js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php

$conexion->close();

?>