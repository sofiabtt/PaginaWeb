<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";


if (!isset($_GET["id"])) {

    header("Location: gestionReservas.php");
    exit();
}


$codReserva = (int) $_GET["id"];

$codUsuario = (int) $_SESSION["codUsuario"];


$reserva = obtenerDetalleReserva(
    $conexion,
    $codReserva,
    $codUsuario
);


if (!$reserva) {

    header("Location: gestionReservas.php");
    exit();
}


// ESTADO DE LA RESERVA

$estado = strtolower(trim($reserva["estadoReserva"]));

$esConfirmada = $estado === "confirmada";

$esPendiente = $estado === "pendiente de pago";

$esCancelada = $estado === "cancelada";


// CONSERVAR EL CONTEXTO DE IDA Y VUELTA

$contexto = [];

if (
    ($_GET["desdeReserva"] ?? "") === "1"
    && ($_GET["tipoViaje"] ?? "") === "idaVuelta"
) {

    $reservaIda = (int) ($_GET["reservaIda"] ?? 0);

    $reservaVuelta = (int) ($_GET["reserva"] ?? 0);

    if (
        $reservaIda > 0
        && $reservaVuelta > 0
        && $reservaIda !== $reservaVuelta
        && in_array(
            $codReserva,
            [$reservaIda, $reservaVuelta],
            true
        )
        && obtenerDetalleReserva($conexion, $reservaIda, $codUsuario)
        && obtenerDetalleReserva($conexion, $reservaVuelta, $codUsuario)
    ) {

        $contexto = [

            "desdeReserva" => "1",

            "tipoViaje" => "idaVuelta",

            "tramo" => "vuelta",

            "reservaIda" => $reservaIda,

            "reserva" => $reservaVuelta

        ];
    }
}


// DEFINIR BOTÓN VOLVER SEGÚN EL ESTADO

if ($esConfirmada) {

    $rutaVolver = "../historialCompras.php";

    $textoVolver = "Volver a mis viajes";

} else {

    $rutaVolver = "gestionReservas.php";

    if (!empty($contexto)) {

        $rutaVolver .= "?" . http_build_query($contexto);
    }

    $textoVolver = "Volver a reservas pendientes";
}


// VERIFICAR TIEMPO RESTANTE PARA PAGAR

$reservaVencida = false;

$minutosRestantes = 0;

if ($esPendiente) {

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

    $consultaTiempo->bind_param(
        "s",
        $reserva["inicioPlazoPago"]
    );

    $consultaTiempo->execute();

    $resultadoTiempo = $consultaTiempo
        ->get_result()
        ->fetch_assoc();

    $segundosRestantes =
        (int) $resultadoTiempo["segundosRestantes"];

    $minutosRestantes =
        (int) ceil($segundosRestantes / 60);

    $reservaVencida = $segundosRestantes <= 0;

    $consultaTiempo->close();
}


// DEFINIR CLASE Y TEXTO DEL ESTADO

if ($esConfirmada) {

    $claseEstado = "bg-success";

    $textoEstado = "Confirmada";

} elseif ($esCancelada) {

    $claseEstado = "bg-danger";

    $textoEstado = "Cancelada";

} elseif ($reservaVencida) {

    $claseEstado = "bg-danger";

    $textoEstado = "Plazo vencido";

} else {

    $claseEstado = "bg-warning text-dark";

    $textoEstado = ucfirst($estado);
}


// CONSTRUIR ENLACE DE PAGO

$paramsPago = [

    "id" => $codReserva

] + $contexto;

$tramosDetalle = obtenerTramosReserva($conexion, $codReserva, $codUsuario);
$puedePagarViaje = !empty($tramosDetalle) && (count($tramosDetalle) === 2 || (count($tramosDetalle) === 1 && $reserva["tramoReserva"] !== "vuelta")) && count(array_filter($tramosDetalle, fn($r) => $r["estadoReserva"] === "pendiente de pago" && $r["plazoVigente"])) === count($tramosDetalle);
$rutaPago = "pagarReserva.php?"
    . http_build_query($paramsPago);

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

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">

    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261209">


    <!-- ESTILOS PARA IMPRIMIR EL COMPROBANTE -->

    <style>

        @media print {

            .navbar,
            footer,
            .acciones-detalle,
            .boton-volver-detalle,
            .alert {

                display: none !important;

            }

            body {

                background: white !important;

            }

            .contenido-admin {

                width: 100% !important;

                max-width: none !important;

                margin: 0 !important;

                padding: 20px !important;

            }

            .detalle-reserva-card {

                box-shadow: none !important;

                break-inside: avoid;

            }

        }

    </style>

</head>


<body class="nuvia-usuario nuvia-navbar">


<?php include __DIR__ . "/../../includes/navbar.php"; ?>


<main class="contenido-admin">


    <!-- ENCABEZADO -->

    <section class="encabezado-contenido">

        <div>

            <h1>

                Detalle de la reserva

            </h1>

            <p>

                <?php if ($esConfirmada) { ?>

                    Consultá toda la información de tu viaje confirmado.

                <?php } else { ?>

                    Consultá toda la información de tu reserva.

                <?php } ?>

            </p>

        </div>


        <a

            href="<?= htmlspecialchars($rutaVolver, ENT_QUOTES, 'UTF-8') ?>"

            class="btn btn-outline-secondary boton-volver-detalle"

        >

            <i class="bi bi-arrow-left"></i>

            <?= htmlspecialchars($textoVolver) ?>

        </a>

    </section>


    <!-- AVISO DE PAGO PENDIENTE -->

    <?php if ($esPendiente && !$reservaVencida) { ?>

        <div class="alert alert-warning" role="status">

            <i class="bi bi-clock"></i>

            Tenés <?= $minutosRestantes ?> minutos aproximadamente

            para completar el pago de esta reserva.

        </div>

    <?php } ?>


    <!-- AVISO DE RESERVA VENCIDA -->

    <?php if ($reservaVencida) { ?>

        <div class="alert alert-danger" role="alert">

            <i class="bi bi-exclamation-triangle-fill"></i>

            El plazo de 30 minutos para realizar el pago finalizó.

            Esta reserva ya no está disponible para pagar.

        </div>

    <?php } ?>


    <!-- DETALLE DE LA RESERVA -->

    <section class="detalle-reserva-card">


        <div class="detalle-reserva-encabezado">

            <div>

                <span class="detalle-reserva-label">

                    Reserva

                </span>

                <h2>

                    <?= (int) $reserva["codReserva"] ?>

                </h2>

            </div>


            <span class="badge <?= htmlspecialchars($claseEstado) ?>">

                <?= htmlspecialchars($textoEstado) ?>

            </span>

        </div>


        <hr>


        <div class="detalle-reserva-grid">


            <!-- AEROLÍNEA -->

            <div class="detalle-item">

                <span>Aerolínea</span>

                <strong>

                    <?= htmlspecialchars($reserva["nombreAerolinea"]) ?>

                </strong>

            </div>


            <!-- CÓDIGO DE VUELO -->

            <div class="detalle-item">

                <span>Código de vuelo</span>

                <strong>

                    <?= (int) $reserva["codVuelo"] ?>

                </strong>

            </div>


            <!-- ORIGEN -->

            <div class="detalle-item">

                <span>Origen</span>

                <strong>

                    <?= htmlspecialchars($reserva["origenVuelo"]) ?>

                </strong>

            </div>


            <!-- DESTINO -->

            <div class="detalle-item">

                <span>Destino</span>

                <strong>

                    <?= htmlspecialchars($reserva["destinoVuelo"]) ?>

                </strong>

            </div>


            <!-- FECHA DE SALIDA -->

            <div class="detalle-item">

                <span>Fecha de salida</span>

                <strong>

                    <?= date(
                        "d/m/Y",
                        strtotime($reserva["fechaSalidaVuelo"])
                    ) ?>

                </strong>

            </div>


            <!-- HORA DE SALIDA -->

            <div class="detalle-item">

                <span>Hora de salida</span>

                <strong>

                    <?= htmlspecialchars(
                        substr($reserva["horaSalidaVuelo"], 0, 5)
                    ) ?>

                </strong>

            </div>


            <!-- FECHA DE RESERVA -->

            <div class="detalle-item">

                <span>Fecha de reserva</span>

                <strong>

                    <?= date(
                        "d/m/Y H:i",
                        strtotime($reserva["fechaReserva"])
                    ) ?>

                </strong>

            </div>


            <!-- PRECIO TOTAL -->

            <div class="detalle-item">

                <span>

                    <?= $esConfirmada ? "Importe abonado" : "Precio total" ?>

                </span>

                <strong class="precio-detalle">

                    $<?= number_format(
                        (float) $reserva["precioFinalReserva"],
                        2,
                        ",",
                        "."
                    ) ?>

                </strong>

            </div>


        </div>


        <!-- ACCIONES SEGÚN EL ESTADO -->

        <?php if ($esConfirmada || ($esPendiente && !$reservaVencida && $puedePagarViaje)) { ?>

            <hr>

            <div class="acciones-detalle d-flex justify-content-end gap-2 flex-wrap">


                <?php if ($esConfirmada) { ?>


                    <!-- IMPRIMIR COMPROBANTE -->

                    <button

                        type="button"

                        class="btn btn-outline-secondary"

                        onclick="window.print()"

                    >

                        <i class="bi bi-printer"></i>

                        Imprimir comprobante

                    </button>


                <?php } elseif ($esPendiente && !$reservaVencida) { ?>


                    <!-- PAGAR RESERVA -->

                    <a

                        href="<?= htmlspecialchars($rutaPago, ENT_QUOTES, 'UTF-8') ?>"

                        class="btn btn-success"

                    >

                        <i class="bi bi-credit-card"></i>

                        <?= count($tramosDetalle) === 2 ? "Pagar y confirmar ida y vuelta" : "Pagar y confirmar" ?>

                    </a>


                <?php } ?>


            </div>

        <?php } ?>


    </section>


</main>


<?php include __DIR__ . "/../../includes/footer.php"; ?>


<script src="../../js/bootstrap.bundle.min.js"></script>


</body>

</html>


<?php

$conexion->close();

?>