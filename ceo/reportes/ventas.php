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

$imprimir = ($_GET["imprimir"] ?? "") === "1";


// VALORES INICIALES

$resumen = [

    "totalReservas" => 0,

    "confirmadas" => 0,

    "pasajeros" => 0,

    "ingresos" => 0

];

$reservasVisibles = [];

$vuelosVisibles = [];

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
        $imprimir ? null : $paginacionReservas["porPagina"],
        $imprimir ? 0 : $paginacionReservas["offset"]
    );

    $reservasVisibles = $resultado->fetch_all(MYSQLI_ASSOC);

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
            $imprimir ? null : $paginacionVuelos["porPagina"],
            $imprimir ? 0 : $paginacionVuelos["offset"]
        );

        $vuelosVisibles = $resultado->fetch_all(MYSQLI_ASSOC);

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

</head>


<body class="nuvia-panel nuvia-navbar">

    <?php if (!$imprimir) { ?>

        <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>

    <?php } ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin container py-4" id="contenido">

        <?php if (!$imprimir) { ?>

            <div class="no-imprimir mb-3">

                <a href="gestionReportes.php"
                   class="btn btn-outline-secondary">

                    <i class="bi bi-arrow-left"></i>

                    Volver a reportes

                </a>

            </div>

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

                        <a
                            class="btn btn-outline-primary"
                            href="<?= enlaceVentas([
                                "imprimir" => 1,
                                "paginaReservas" => null,
                                "paginaVuelos" => null
                            ]) ?>"
                            target="_blank"
                            rel="noopener"
                        >

                            Imprimir reporte

                        </a>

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

            <div class="no-imprimir mb-3">

                <a
                    href="<?= enlaceVentas([
                        "imprimir" => null
                    ]) ?>"
                    class="btn btn-outline-secondary"
                >

                    Volver a la vista normal

                </a>

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="window.print()"
                >

                    <i class="bi bi-printer"></i>

                    Imprimir

                </button>

            </div>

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
                     aria-labelledby="tituloPorVuelo">

                <h2 id="tituloPorVuelo">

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

            <section aria-labelledby="tituloReservas">

                <h2 id="tituloReservas">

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

    </main>


    <?php if (!$imprimir) { ?>

        <?php include __DIR__ . "/../../includes/footer.php"; ?>

    <?php } ?>


    <script src="<?= hVentas(urlApp('js/bootstrap.bundle.min.js')) ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>