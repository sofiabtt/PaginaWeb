<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasReportesCeo.php";
require_once __DIR__ . "/../../php/consultasReservas.php";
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

function hReporte($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}


// FILTROS

$desde = trim($_GET["desde"] ?? "");
$hasta = trim($_GET["hasta"] ?? "");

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

}

// La impresión se realiza en la misma página, como en los reportes del administrador.
$imprimir = false;


// GENERAR ENLACES

function enlaceOcupacion($cambios)
{
    $params = array_merge(
        parametrosNavegacion(),
        $cambios
    );

    return "?" . hReporte(http_build_query($params));
}


// ACTUALIZAR RESERVAS VENCIDAS

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    exigirPostCsrf();

    $mensaje = "errorActualizar";

    if ($error === "") {

        try {

            if (cancelarReservasVencidas($conexion)) {

                $mensaje = "actualizado";

            }

        } catch (Throwable $e) {

            error_log($e->getMessage());

        }

    }

    header(
        "Location: ocupacionVuelos.php?" .
        http_build_query([
            "desde" => $desde,
            "hasta" => $hasta,
            "mensaje" => $mensaje
        ]),
        true,
        303
    );

    exit();

}


// VALORES INICIALES

$total = 0;
$confirmadosTotal = 0;
$pendientesTotal = 0;
$disponiblesTotal = 0;
$capacidadTotal = 0;
$ocupacionGlobal = 0;

$visibles = [];
$visiblesImpresion = [];

$pagina = 1;
$totalPaginas = 1;


// OBTENER REPORTE

if ($error === "") {

    $resumen = obtenerResumenOcupacionAerolinea(
        $conexion,
        $codAerolinea,
        $desde,
        $hasta
    );

    $total = (int) $resumen["totalVuelos"];

    $confirmadosTotal = (int) $resumen["confirmados"];

    $pendientesTotal = (int) $resumen["pendientes"];

    $disponiblesTotal = (int) $resumen["disponibles"];


    // CALCULAR CAPACIDAD Y OCUPACIÓN GENERAL

    $capacidadTotal =
        $confirmadosTotal
        + $pendientesTotal
        + $disponiblesTotal;

    $ocupacionGlobal = $capacidadTotal > 0
        ? $confirmadosTotal * 100 / $capacidadTotal
        : 0;


    // CONFIGURAR PAGINACIÓN

    $paginacion = configurarPaginacion($total, 10);

    $pagina = $paginacion["pagina"];
    $totalPaginas = $paginacion["totalPaginas"];
    $porPagina = $paginacion["porPagina"];
    $offset = $paginacion["offset"];


    // OBTENER VUELOS

    // Obtener los vuelos paginados y todos los vuelos para impresión.
    foreach ([false, true] as $paraImpresion) {
        $resultado = obtenerOcupacionVuelosAerolinea(
            $conexion,
            $codAerolinea,
            $desde,
            $hasta,
            $paraImpresion ? null : $porPagina,
            $paraImpresion ? 0 : $offset
        );

        while ($fila = $resultado->fetch_assoc()) {

            $fila["confirmados"] =
                (int) $fila["confirmados"];

            $fila["pendientes"] =
                (int) $fila["pendientes"];

            $fila["asientosDisponibles"] =
                (int) $fila["asientosDisponibles"];

            $fila["capacidad"] =
                $fila["confirmados"]
                + $fila["pendientes"]
                + $fila["asientosDisponibles"];

            $fila["ocupacion"] = $fila["capacidad"] > 0
                ? $fila["confirmados"] * 100 / $fila["capacidad"]
                : 0;

            if ($paraImpresion) {
                $visiblesImpresion[] = $fila;
            } else {
                $visibles[] = $fila;
            }

        }

        $resultado->free();
    }

}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Ocupación de vuelos</title>

    <link rel="icon"
          href="<?= hReporte(urlApp('imagenes/logo.png')) ?>"
          type="image/png">

    <link rel="stylesheet"
          href="<?= hReporte(urlApp('css/bootstrap.min.css')) ?>">

    <link rel="stylesheet"
          href="<?= hReporte(urlApp('css/bootstrap-icons.css')) ?>">

    <link rel="stylesheet"
          href="<?= hReporte(urlApp('css/estilos.css')) ?>">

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
                $visibles = $visiblesImpresion;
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

                <h1>Reporte de ocupación de vuelos</h1>

                <p>

                    Aerolínea:

                    <strong>

                        <?= hReporte($aerolinea["nombreAerolinea"]) ?>

                    </strong>

                </p>

                <p>

                    La ocupación cuenta únicamente pasajeros con
                    reserva confirmada. Las reservas pendientes
                    bloquean asientos, pero se muestran aparte.

                </p>


                <!-- MENSAJES -->

                <?php if (!$imprimir) { ?>

                    <?php if (($_GET["mensaje"] ?? "") === "actualizado") { ?>

                        <div class="alert alert-success no-imprimir">

                            La ocupación se actualizó correctamente.

                        </div>

                    <?php } elseif (($_GET["mensaje"] ?? "") === "errorActualizar") { ?>

                        <div class="alert alert-danger no-imprimir">

                            No se pudo actualizar la ocupación.

                        </div>

                    <?php } ?>

                <?php } ?>


                <!-- FILTROS -->

                <?php if (!$imprimir) { ?>

                    <form method="GET"
                          class="row g-3 align-items-end no-imprimir mb-4">

                        <div class="col-md-4">

                            <label for="desde" class="form-label">

                                Salida desde

                            </label>

                            <input
                                type="date"
                                class="form-control"
                                id="desde"
                                name="desde"
                                value="<?= hReporte($desde) ?>"
                            >

                        </div>


                        <div class="col-md-4">

                            <label for="hasta" class="form-label">

                                Salida hasta

                            </label>

                            <input
                                type="date"
                                class="form-control"
                                id="hasta"
                                name="hasta"
                                value="<?= hReporte($hasta) ?>"
                            >

                        </div>


                        <div class="col-md-4 d-flex gap-2 flex-wrap">

                            <button class="btn btn-primary" type="submit">

                                Filtrar

                            </button>

                            <a class="btn btn-outline-secondary"
                               href="ocupacionVuelos.php">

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


                    <?php if ($error === "") { ?>

                        <form
                            method="POST"
                            action="<?= enlaceOcupacion([
                                "imprimir" => null
                            ]) ?>"
                            class="no-imprimir mb-4"
                        >

                            <?= campoTokenFormulario() ?>

                            <button type="submit"
                                    class="btn btn-outline-secondary">

                                <i class="bi bi-arrow-clockwise"></i>

                                Actualizar ocupación

                            </button>

                            <small class="text-muted d-block mt-2">

                                Libera los asientos correspondientes
                                a reservas pendientes de pago vencidas.

                            </small>

                        </form>

                    <?php } ?>


                <?php } else { ?>

                    <p>

                        Período de salida:

                        <?= hReporte($desde !== "" ? $desde : "Sin inicio") ?>

                        al

                        <?= hReporte($hasta !== "" ? $hasta : "Sin fin") ?>

                    </p>

                    <p>

                        Fecha de emisión: <?= date("d/m/Y H:i") ?>

                    </p>



                <?php } ?>


                <!-- ERROR -->

                <?php if ($error !== "") { ?>

                    <div class="alert alert-danger" role="alert">

                        <?= hReporte($error) ?>

                    </div>

                <?php } else { ?>


                    <!-- RESUMEN GENERAL -->

                    <section class="row g-3 mb-4"
                             aria-label="Resumen de ocupación">

                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Vuelos</strong>

                                <span><?= $total ?></span>

                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Asientos confirmados</strong>

                                <span><?= $confirmadosTotal ?></span>

                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Asientos pendientes</strong>

                                <span><?= $pendientesTotal ?></span>

                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="card p-3">

                                <strong>Ocupación global</strong>

                                <span>

                                    <?= number_format(
                                        $ocupacionGlobal,
                                        1,
                                        ",",
                                        "."
                                    ) ?> %

                                </span>

                            </div>

                        </div>

                    </section>


                    <p>

                        <strong>Capacidad total estimada:</strong>

                        <?= $capacidadTotal ?> asientos

                        ·

                        <strong>Disponibles:</strong>

                        <?= $disponiblesTotal ?>

                    </p>


                    <!-- TABLA DE OCUPACIÓN -->

                    <section aria-labelledby="tituloTabla<?= $imprimir ? "-impresion" : "" ?>">

                        <h2 id="tituloTabla<?= $imprimir ? "-impresion" : "" ?>">

                            Ocupación por vuelo

                        </h2>


                        <?php if (empty($visibles)) { ?>

                            <p>

                                No se encontraron vuelos
                                para los filtros seleccionados.

                            </p>

                        <?php } else { ?>

                            <div class="tabla-contenedor tabla-tarjetas tabla-ocupacion">

                                <div class="table-responsive">

                                    <table class="table table-striped align-middle">

                                        <thead>

                                            <tr>

                                                <th scope="col">Vuelo</th>
                                                <th scope="col">Ruta</th>
                                                <th scope="col">Salida</th>
                                                <th scope="col">Capacidad</th>
                                                <th scope="col">Confirmados</th>
                                                <th scope="col">Pendientes</th>
                                                <th scope="col">Disponibles</th>
                                                <th scope="col">Ocupación</th>

                                            </tr>

                                        </thead>


                                        <tbody>

                                            <?php foreach ($visibles as $vuelo) { ?>

                                                <tr>

                                                    <td data-label="Vuelo">

                                                        <?= (int) $vuelo["codVuelo"] ?>

                                                    </td>


                                                    <td data-label="Ruta"
                                                        class="text-break">

                                                        <?= hReporte($vuelo["origenVuelo"]) ?>

                                                        →

                                                        <?= hReporte($vuelo["destinoVuelo"]) ?>

                                                    </td>


                                                    <td data-label="Salida">

                                                        <?= hReporte(
                                                            date(
                                                                "d/m/Y",
                                                                strtotime($vuelo["fechaSalidaVuelo"])
                                                            )
                                                        ) ?>

                                                        <?= hReporte(
                                                            substr(
                                                                $vuelo["horaSalidaVuelo"],
                                                                0,
                                                                5
                                                            )
                                                        ) ?>

                                                    </td>


                                                    <td data-label="Capacidad">

                                                        <?= $vuelo["capacidad"] ?>

                                                    </td>


                                                    <td data-label="Confirmados">

                                                        <?= $vuelo["confirmados"] ?>

                                                    </td>


                                                    <td data-label="Pendientes">

                                                        <?= $vuelo["pendientes"] ?>

                                                    </td>


                                                    <td data-label="Disponibles">

                                                        <?= $vuelo["asientosDisponibles"] ?>

                                                    </td>


                                                    <td data-label="Ocupación">

                                                        <?= number_format(
                                                            $vuelo["ocupacion"],
                                                            1,
                                                            ",",
                                                            "."
                                                        ) ?> %

                                                    </td>

                                                </tr>

                                            <?php } ?>

                                        </tbody>

                                    </table>

                                </div>

                            </div>


                            <!-- PAGINACIÓN CENTRALIZADA -->

                            <?php if (!$imprimir) { ?>

                                <?php

                                $parametroPaginacion = "pagina";

                                $anclaPaginacion = "tituloTabla";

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


    <script src="<?= hReporte(urlApp('js/bootstrap.bundle.min.js')) ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>