<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol("usuario");

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasVuelos.php";
require_once __DIR__ . "/../../php/consultasPromociones.php";


// OBTENER CÓDIGO DEL VUELO

$codVuelo = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);


if (!$codVuelo) {

    header("Location: buscarVuelos.php");
    exit();

}


// OBTENER VUELO DISPONIBLE

$vuelo = obtenerVueloUsuario(
    $conexion,
    $codVuelo
);


if (!$vuelo) {

    header("Location: buscarVuelos.php");
    exit();

}


// CALCULAR PRECIO

$precioOriginal = (float) $vuelo["precioVuelo"];

$descuento = (float) ($vuelo["descuentoPromocion"] ?? 0);

$precioFinal = calcularImporteReserva(
    $precioOriginal,
    $descuento
);


// ESCAPAR CONTENIDO

function hDetalleVuelo($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Detalle del vuelo</title>

    <link rel="stylesheet"
          href="../../css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../../css/bootstrap-icons.css">

    <link rel="stylesheet"
          href="../../css/estilos.css">

    <link rel="icon"
          href="../../imagenes/logo.png"
          type="image/png">

</head>


<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . "/../../includes/navbar.php"; ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin">


        <!-- ENCABEZADO -->

        <section
            class="encabezado-contenido"
            style="display: block;"
        >

            <div>

                <h1 class="text-break">

                    <?= hDetalleVuelo(
                        $vuelo["origenVuelo"]
                        . " - "
                        . $vuelo["destinoVuelo"]
                    ) ?>

                </h1>


                <p class="text-break">

                    <?= hDetalleVuelo(
                        $vuelo["nombreAerolinea"]
                    ) ?>

                </p>

            </div>


            <a
                class="btn btn-secondary"
                href="buscarVuelos.php"
                style="min-width: 110px; white-space: nowrap; margin-top: 10px;"
            >

                <i class="bi bi-arrow-left"></i>

                Volver

            </a>

        </section>


        <!-- DETALLE DEL VUELO -->

        <section
            class="card border-0 shadow-sm mx-auto"
            style="max-width: 850px;"
        >

            <div class="card-body p-4 p-md-5">

                <h3 class="mb-4">

                    Información del viaje

                </h3>


                <div class="row g-4">


                    <!-- ORIGEN -->

                    <div class="col-md-6">

                        <strong>Desde</strong>

                        <p class="text-break">

                            <?= hDetalleVuelo(
                                $vuelo["origenVuelo"]
                            ) ?>

                        </p>

                    </div>


                    <!-- DESTINO -->

                    <div class="col-md-6">

                        <strong>Hasta</strong>

                        <p class="text-break">

                            <?= hDetalleVuelo(
                                $vuelo["destinoVuelo"]
                            ) ?>

                        </p>

                    </div>


                    <!-- FECHA -->

                    <div class="col-md-6">

                        <strong>Fecha de salida</strong>

                        <p>

                            <?= date(
                                "d/m/Y",
                                strtotime($vuelo["fechaSalidaVuelo"])
                            ) ?>

                        </p>

                    </div>


                    <!-- HORA -->

                    <div class="col-md-6">

                        <strong>Hora de salida</strong>

                        <p>

                            <?= hDetalleVuelo(
                                substr(
                                    $vuelo["horaSalidaVuelo"],
                                    0,
                                    5
                                )
                            ) ?> hs.

                        </p>

                    </div>


                    <!-- AEROLÍNEA -->

                    <div class="col-md-6">

                        <strong>Aerolínea</strong>

                        <p class="text-break">

                            <?= hDetalleVuelo(
                                $vuelo["nombreAerolinea"]
                            ) ?>

                        </p>

                    </div>


                    <!-- PRECIO -->

                    <div class="col-md-6">

                        <strong>Precio por pasajero</strong>


                        <?php if ($descuento > 0) { ?>

                            <div class="text-muted text-decoration-line-through">

                                $<?= number_format(
                                    $precioOriginal,
                                    2,
                                    ",",
                                    "."
                                ) ?>

                            </div>


                            <div class="fw-bold">

                                $<?= number_format(
                                    $precioFinal,
                                    2,
                                    ",",
                                    "."
                                ) ?>

                            </div>


                            <span class="badge bg-success">

                                -<?= number_format(
                                    $descuento,
                                    0,
                                    ",",
                                    "."
                                ) ?>%

                            </span>


                        <?php } else { ?>

                            <p class="fw-bold">

                                $<?= number_format(
                                    $precioFinal,
                                    2,
                                    ",",
                                    "."
                                ) ?>

                            </p>

                        <?php } ?>

                    </div>


                    <!-- ASIENTOS -->

                    <div class="col-md-6">

                        <strong>Asientos disponibles</strong>

                        <p>

                            <?= (int) $vuelo["asientosDisponibles"] ?>

                        </p>

                    </div>


                    <!-- PROMOCIÓN -->

                    <div class="col-12">

                        <strong>Promoción</strong>


                        <?php if ($descuento > 0) { ?>

                            <p class="text-break">

                                <?= hDetalleVuelo(
                                    $vuelo["descripcionPromocion"] ?? ""
                                ) ?>

                                (<?= number_format(
                                    $descuento,
                                    0,
                                    ",",
                                    "."
                                ) ?>% de descuento)

                            </p>

                        <?php } else { ?>

                            <p>Sin promoción aplicada.</p>

                        <?php } ?>

                    </div>


                    <!-- RESERVAR -->

                    <div class="col-12 mt-4">

                        <a
                            href="../../vueloElegido.php?codVuelo=<?= (int) $vuelo["codVuelo"] ?>"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-airplane"></i>

                            Reservar vuelo

                        </a>

                    </div>

                </div>

            </div>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="../../js/bootstrap.bundle.min.js"></script>

</body>

</html>