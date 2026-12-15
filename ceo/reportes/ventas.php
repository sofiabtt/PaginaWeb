<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasReportesCeo.php";
require_once __DIR__ . "/../../php/paginacion.php";


// VERIFICAR CEO

verificarCeo();

$codUsuario = obtenerCodCeo();

$aerolinea = obtenerAerolineaPorCeo(
    $conexion,
    $codUsuario
);

if (!$aerolinea) {

    exit("El CEO no tiene una aerolínea asignada.");

}

$codAerolinea = (int) $aerolinea["codAerolinea"];


// ESCAPAR CONTENIDO

function hVentas($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}


// GENERAR ENLACES

function enlaceVentas($cambios)
{
    return "?" . hVentas(
        http_build_query(
            array_merge(
                parametrosNavegacion(),
                $cambios
            )
        )
    );
}


// FILTROS

$desde = trim($_GET["desde"] ?? "");

$hasta = trim($_GET["hasta"] ?? "");

$estado = $_GET["estado"] ?? "";

$estados = [

    "confirmada",

    "pendiente de pago",

    "cancelada"

];

$error = "";

if (
    ($desde !== "" && validarFecha($desde) !== "")
    || ($hasta !== "" && validarFecha($hasta) !== "")
) {

    $error = "Ingresá fechas válidas.";

} elseif (
    $desde !== ""
    && $hasta !== ""
    && $desde > $hasta
) {

    $error = "La fecha desde no puede ser posterior a la fecha hasta.";

} elseif (
    $estado !== ""
    && !in_array($estado, $estados, true)
) {

    $error = "El estado seleccionado no es válido.";

}

// La impresión se realiza en la misma página, como en los reportes del administrador.
$imprimir = false;


// VALORES INICIALES

$resumen = [

    "totalReservas" => 0,

    "confirmadas" => 0,

    "pasajeros" => 0,

    "ingresos" => 0

];

$reservasVisibles = [];
$reservasImpresion = [];

$vuelosVisibles = [];
$vuelosImpresion = [];

$totalReservas = 0;

$totalVuelos = 0;

$paginaReservas = 1;
$paginasReservas = 1;

$paginaVuelos = 1;
$paginasVuelos = 1;


// OBTENER REPORTE

if ($error === "") {

    // RESUMEN GENERAL

    $resumen = obtenerResumenReservasAerolinea(
        $conexion,
        $codAerolinea,
        $desde,
        $hasta,
        $estado
    );

    $totalReservas = (int) $resumen["totalReservas"];


    // PAGINACIÓN DE RESERVAS

    $paginacionReservas = configurarPaginacion(
        $totalReservas,
        10,
        "paginaReservas"
    );

    $paginaReservas = $paginacionReservas["pagina"];

    $paginasReservas = $paginacionReservas["totalPaginas"];


    // DETALLE DE RESERVAS

    $resultado = obtenerReservasAerolinea(
        $conexion,
        $codAerolinea,
        $desde,
        $hasta,
        $estado,
        $paginacionReservas["porPagina"],
        $paginacionReservas["offset"]
    );

    $reservasVisibles = $resultado->fetch_all(MYSQLI_ASSOC);

    $resultado->free();

    // Consulta completa para impresión, sin paginación.
    $resultado = obtenerReservasAerolinea(
        $conexion,
        $codAerolinea,
        $desde,
        $hasta,
        $estado,
        null,
        0
    );

    $reservasImpresion = $resultado->fetch_all(MYSQLI_ASSOC);

    $resultado->free();


    // VENTAS CONFIRMADAS POR VUELO

    if ($estado === "" || $estado === "confirmada") {

        $totalVuelos = contarVentasPorVuelo(
            $conexion,
            $codAerolinea,
            $desde,
            $hasta
        );


        // PAGINACIÓN DE VUELOS

        $paginacionVuelos = configurarPaginacion(
            $totalVuelos,
            10,
            "paginaVuelos"
        );

        $paginaVuelos = $paginacionVuelos["pagina"];

        $paginasVuelos = $paginacionVuelos["totalPaginas"];


        // OBTENER VENTAS POR VUELO

        $resultado = obtenerVentasPorVuelo(
            $conexion,
            $codAerolinea,
            $desde,
            $hasta,
            $paginacionVuelos["porPagina"],
            $paginacionVuelos["offset"]
        );

        $vuelosVisibles = $resultado->fetch_all(MYSQLI_ASSOC);

        $resultado->free();

        // Consulta completa para impresión, sin paginación.
        $resultado = obtenerVentasPorVuelo(
            $conexion,
            $codAerolinea,
            $desde,
            $hasta,
            null,
            0
        );

        $vuelosImpresion = $resultado->fetch_all(MYSQLI_ASSOC);

        $resultado->free();

    }

}


// COLORES DE LOS ESTADOS

$clasesEstado = [

    "confirmada" => "bg-success",

    "pendiente de pago" => "bg-warning text-dark",

    "cancelada" => "bg-danger"

];

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Reporte de ventas</title>

    <link rel="icon"
          href="<?= hVentas(urlApp('imagenes/logo.png')) ?>"
          type="image/png">

    <link rel="stylesheet"
          href="<?= hVentas(urlApp('css/bootstrap.min.css')) ?>">

    <link rel="stylesheet"
          href="<?= hVentas(urlApp('css/bootstrap-icons.css')) ?>">

    <link rel="stylesheet"
          href="<?= hVentas(urlApp('css/estilos.css')) ?>">

    <style>
        .ceo-reporte-impresion { display: none; }

        @media print {
            .ceo-reporte-pantalla { display: none !important; }
            .ceo-reporte-impresion { display: block !important; }
            body.nuvia-panel { background: #fff !important; color: #000 !important; padding: 0 !important; margin: 0 !important; }
            main#contenido-principal { width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
            .ceo-reporte-impresion .row { display: flex !important; flex-wrap: wrap !important; }
            .ceo-reporte-impresion .row > .col-md-3 { width: 25% !important; flex: 0 0 25% !important; }
            .ceo-reporte-impresion .card { break-inside: avoid; height: 100%; }
            .ceo-reporte-impresion h2 { break-after: avoid; }
            .ceo-reporte-impresion .tabla-contenedor,
            .ceo-reporte-impresion .table-responsive { overflow: visible !important; padding: 0 !important; box-shadow: none !important; }
            .ceo-reporte-impresion table { display: table !important; width: 100% !important; table-layout: auto !important; border-collapse: collapse !important; font-size: 9pt; }
            .ceo-reporte-impresion thead { display: table-header-group !important; }
            .ceo-reporte-impresion tbody { display: table-row-group !important; }
            .ceo-reporte-impresion tr { display: table-row !important; break-inside: avoid; }
            .ceo-reporte-impresion th, .ceo-reporte-impresion td { display: table-cell !important; border: 1px solid #aaa !important; padding: 4px !important; color: #000 !important; text-align: left !important; }
            .ceo-reporte-impresion td::before { display: none !important; content: none !important; }
            .ceo-reporte-impresion .badge { color: #000 !important; background: transparent !important; white-space: normal !important; }
        }
    </style>

</head>


<body class="nuvia-panel nuvia-navbar">

    <?php if (!$imprimir) { ?>

        <div class="ceo-reporte-pantalla">
            <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>
        </div>

    <?php } ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin container py-4">
        <?php foreach ([false, true] as $imprimir) { ?>
            <?php if ($imprimir) {
                $reservasVisibles = $reservasImpresion;
                $vuelosVisibles = $vuelosImpresion;
            } ?>
            <div class="<?= $imprimir ? 'ceo-reporte-impresion' : 'ceo-reporte-pantalla' ?>">


                <?php if (!$imprimir) { ?>

                    <div class="no-imprimir mb-3">

                        <a href="gestionReportes.php"
                           class="btn btn-outline-secondary">

                            <i class="bi bi-arrow-left"></i>

                            Volver a reportes

                        </a>

                    </div>

                <?php } ?>


                <?php if ($imprimir) { ?>
                    <p class="fw-bold mb-2">Nuvia - Sistema de Reservas de Vuelos</p>
                <?php } ?>

                <h1>Reporte de ventas</h1>

                <p>

                    Aerolínea:

                    <strong>

                        <?= hVentas($aerolinea["nombreAerolinea"]) ?>

                    </strong>

                </p>

                <p>

                    Los ingresos se calculan a partir
                    de las reservas confirmadas.

                </p>


                <!-- FILTROS -->

                <?php if (!$imprimir) { ?>

                    <form method="GET"
                          class="row g-3 align-items-end mb-4 no-imprimir">

                        <div class="col-md-3">

                            <label class="form-label" for="desde">

                                Reserva desde

                            </label>

                            <input
                                class="form-control"
                                type="date"
                                name="desde"
                                id="desde"
                                value="<?= hVentas($desde) ?>"
                            >

                        </div>


                        <div class="col-md-3">

                            <label class="form-label" for="hasta">

                                Reserva hasta

                            </label>

                            <input
                                class="form-control"
                                type="date"
                                name="hasta"
                                id="hasta"
                                value="<?= hVentas($hasta) ?>"
                            >

                        </div>


                        <div class="col-md-3">

                            <label class="form-label" for="estado">

                                Estado

                            </label>

                            <select class="form-select"
                                    id="estado"
                                    name="estado">

                                <option value="">Todos</option>

                                <?php foreach ($estados as $opcion) { ?>

                                    <option
                                        value="<?= hVentas($opcion) ?>"
                                        <?= $estado === $opcion ? "selected" : "" ?>
                                    >

                                        <?= hVentas(ucfirst($opcion)) ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                        <div class="col-md-3 d-flex gap-2 flex-wrap">

                            <button class="btn btn-primary"
                                    type="submit">

                                Filtrar

                            </button>

                            <a class="btn btn-outline-secondary"
                               href="ventas.php">

                                Limpiar

                            </a>

                            <?php if ($error === "") { ?>

                                <button type="button"
                                        class="btn btn-primary reporte-btn-imprimir"
                                        onclick="window.print()">
                                    <i class="bi bi-printer"></i>
                                    Imprimir reporte
                                </button>

                            <?php } ?>

                        </div>

                    </form>


                <?php } else { ?>

                    <p>

                        Período de reservas:

                        <?= hVentas($desde !== "" ? $desde : "Sin inicio") ?>

                        al

                        <?= hVentas($hasta !== "" ? $hasta : "Sin fin") ?>

                        ·

                        Estado:

                        <?= hVentas($estado !== "" ? ucfirst($estado) : "Todos") ?>

                    </p>

                    <p>

                        Fecha de emisión: <?= date("d/m/Y H:i") ?>

                    </p>



                <?php } ?>


                <!-- ERROR -->

                <?php if ($error !== "") { ?>

                    <div class="alert alert-danger" role="alert">

                        <?= hVentas($error) ?>

                    </div>

                <?php } else { ?>


                    <!-- RESUMEN GENERAL -->

                    <section class="row g-3 mb-4"
                             aria-label="Resumen de ventas">

                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Reservas</strong>

                                <span>

                                    <?= (int) $resumen["totalReservas"] ?>

                                </span>

                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Confirmadas</strong>

                                <span>

                                    <?= (int) $resumen["confirmadas"] ?>

                                </span>

                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Pasajeros confirmados</strong>

                                <span>

                                    <?= (int) $resumen["pasajeros"] ?>

                                </span>

                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Ingresos</strong>

                                <span>

                                    $<?= number_format(
                                        (float) $resumen["ingresos"],
                                        2,
                                        ",",
                                        "."
                                    ) ?>

                                </span>

                            </div>

                        </div>

                    </section>


                    <!-- VENTAS CONFIRMADAS POR VUELO -->

                    <section class="mb-5"
                             aria-labelledby="tituloPorVuelo<?= $imprimir ? "-impresion" : "" ?>">

                        <h2 id="tituloPorVuelo<?= $imprimir ? "-impresion" : "" ?>">

                            Ventas confirmadas por vuelo

                        </h2>

                        <?php if (empty($vuelosVisibles)) { ?>

                            <p>

                                No hay ventas confirmadas
                                para los filtros seleccionados.

                            </p>

                        <?php } else { ?>

                            <div class="tabla-contenedor tabla-tarjetas tabla-reporte-ventas">

                                <div class="table-responsive">

                                    <table class="table table-striped align-middle">

                                        <thead>

                                            <tr>

                                                <th scope="col">Vuelo</th>
                                                <th scope="col">Ruta</th>
                                                <th scope="col">Salida</th>
                                                <th scope="col">Reservas</th>
                                                <th scope="col">Pasajeros</th>
                                                <th scope="col">Ingresos</th>

                                            </tr>

                                        </thead>


                                        <tbody>

                                            <?php foreach ($vuelosVisibles as $vuelo) { ?>

                                                <tr>

                                                    <td data-label="Vuelo">

                                                        #<?= (int) $vuelo["codVuelo"] ?>

                                                    </td>


                                                    <td data-label="Ruta"
                                                        class="text-break">

                                                        <?= hVentas($vuelo["origenVuelo"]) ?>

                                                        →

                                                        <?= hVentas($vuelo["destinoVuelo"]) ?>

                                                    </td>


                                                    <td data-label="Salida">

                                                        <?= hVentas(
                                                            date(
                                                                "d/m/Y",
                                                                strtotime($vuelo["fechaSalidaVuelo"])
                                                            )
                                                        ) ?>

                                                    </td>


                                                    <td data-label="Reservas">

                                                        <?= (int) $vuelo["reservas"] ?>

                                                    </td>


                                                    <td data-label="Pasajeros">

                                                        <?= (int) $vuelo["pasajeros"] ?>

                                                    </td>


                                                    <td data-label="Ingresos">

                                                        $<?= number_format(
                                                            (float) $vuelo["ingresos"],
                                                            2,
                                                            ",",
                                                            "."
                                                        ) ?>

                                                    </td>

                                                </tr>

                                            <?php } ?>

                                        </tbody>

                                    </table>

                                </div>

                            </div>


                            <!-- PAGINACIÓN DE VUELOS -->

                            <?php if (!$imprimir) { ?>

                                <?php

                                $pagina = $paginaVuelos;

                                $totalPaginas = $paginasVuelos;

                                $parametroPaginacion = "paginaVuelos";

                                $anclaPaginacion = "tituloPorVuelo";

                                include __DIR__ . "/../../php/paginacionVista.php";

                                ?>

                            <?php } ?>

                        <?php } ?>

                    </section>


                    <!-- DETALLE DE RESERVAS -->

                    <section aria-labelledby="tituloReservas<?= $imprimir ? "-impresion" : "" ?>">

                        <h2 id="tituloReservas<?= $imprimir ? "-impresion" : "" ?>">

                            Detalle de reservas

                        </h2>

                        <?php if (empty($reservasVisibles)) { ?>

                            <p>

                                No hay reservas para los filtros seleccionados.

                            </p>

                        <?php } else { ?>

                            <div class="tabla-contenedor tabla-tarjetas tabla-reporte-ventas">

                                <div class="table-responsive">

                                    <table class="table table-striped align-middle">

                                        <thead>

                                            <tr>

                                                <th scope="col">Reserva</th>
                                                <th scope="col">Fecha de reserva</th>
                                                <th scope="col">Vuelo</th>
                                                <th scope="col">Pasajeros</th>
                                                <th scope="col">Estado</th>
                                                <th scope="col">Importe</th>

                                            </tr>

                                        </thead>


                                        <tbody>

                                            <?php foreach ($reservasVisibles as $reserva) { ?>

                                                <tr>

                                                    <td data-label="Reserva">

                                                        #<?= (int) $reserva["codReserva"] ?>

                                                    </td>


                                                    <td data-label="Fecha de reserva">

                                                        <?= hVentas(
                                                            date(
                                                                "d/m/Y H:i",
                                                                strtotime($reserva["fechaReserva"])
                                                            )
                                                        ) ?>

                                                    </td>


                                                    <td data-label="Vuelo"
                                                        class="text-break">

                                                        #<?= (int) $reserva["codVuelo"] ?>

                                                        ·

                                                        <?= hVentas($reserva["origenVuelo"]) ?>

                                                        →

                                                        <?= hVentas($reserva["destinoVuelo"]) ?>

                                                    </td>


                                                    <td data-label="Pasajeros">

                                                        <?= (int) $reserva["cantidadPasajerosReserva"] ?>

                                                    </td>


                                                    <td data-label="Estado">

                                                        <span class="badge <?= hVentas(
                                                            $clasesEstado[$reserva["estadoReserva"]]
                                                            ?? "bg-secondary"
                                                        ) ?>">

                                                            <?= hVentas(
                                                                ucfirst($reserva["estadoReserva"])
                                                            ) ?>

                                                        </span>

                                                    </td>


                                                    <td data-label="Importe">

                                                        $<?= number_format(
                                                            (float) $reserva["precioFinalReserva"],
                                                            2,
                                                            ",",
                                                            "."
                                                        ) ?>

                                                    </td>

                                                </tr>

                                            <?php } ?>

                                        </tbody>

                                    </table>

                                </div>

                            </div>


                            <!-- PAGINACIÓN DE RESERVAS -->

                            <?php if (!$imprimir) { ?>

                                <?php

                                $pagina = $paginaReservas;

                                $totalPaginas = $paginasReservas;

                                $parametroPaginacion = "paginaReservas";

                                $anclaPaginacion = "tituloReservas";

                                include __DIR__ . "/../../php/paginacionVista.php";

                                ?>

                            <?php } ?>

                        <?php } ?>

                    </section>

                <?php } ?>

            </div>
        <?php } ?>
        <?php $imprimir = false; ?>
    </main>


    <?php if (!$imprimir) { ?>

        <div class="ceo-reporte-pantalla">
            <?php include __DIR__ . "/../../includes/footer.php"; ?>
        </div>

    <?php } ?>


    <script src="<?= hVentas(urlApp('js/bootstrap.bundle.min.js')) ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>