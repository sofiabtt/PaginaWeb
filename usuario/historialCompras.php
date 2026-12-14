<?php

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../php/consultasReservas.php";
require_once __DIR__ . "/../php/paginacion.php";

$codUsuario = (int) $_SESSION["codUsuario"];


// FUNCIONES DE PRESENTACIÓN

function escaparHistorial($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}


// OBTENER RESERVAS CONFIRMADAS

$totalCompras = contarHistorialCompras(
    $conexion,
    $codUsuario
);

$grupos = [];

if ($totalCompras > 0) {

    $resultado = obtenerHistorialCompras(
        $conexion,
        $codUsuario,
        $totalCompras,
        0
    );

    while ($compra = $resultado->fetch_assoc()) {

        $clave = $compra["codReservaIda"] === null

            ? "s" . $compra["codReserva"]

            : "g" . $compra["codReservaIda"];

        $grupos[$clave][] = $compra;

    }

    $resultado->free();

}


// AGRUPAR LOS TRAMOS DE CADA VIAJE

$viajes = [];

foreach ($grupos as $grupo) {

    usort(
        $grupo,
        fn($a, $b) =>
            (int) $a["codReserva"]
            <=> (int) $b["codReserva"]
    );

    $tiposTramo = array_column(
        $grupo,
        "tramoReserva"
    );

    $esIdaVuelta =
        $tiposTramo === ["ida", "vuelta"];

    $esSoloIda =
        $tiposTramo === ["soloIda"];

    $totalCentavos = 0;

    foreach ($grupo as $tramo) {

        $totalCentavos += (int) round(
            (float) $tramo["precioFinalReserva"] * 100
        );

    }

    if ($esIdaVuelta) {

        $tipoViaje = "Ida y vuelta";

    } elseif ($esSoloIda) {

        $tipoViaje = "Solo ida";

    } else {

        $tipoViaje = "Reserva individual";

    }

    $viajes[] = [

        "id" => (int) $grupo[0]["codReserva"],

        "tramos" => $grupo,

        "tipoViaje" => $tipoViaje,

        "esIdaVuelta" => $esIdaVuelta,

        "total" => $totalCentavos / 100

    ];

}


// PAGINACIÓN COMPARTIDA

$totalViajes = count($viajes);

$paginacion = configurarPaginacion(
    $totalViajes,
    10
);

$pagina = $paginacion["pagina"];

$porPagina = $paginacion["porPagina"];

$totalPaginas = $paginacion["totalPaginas"];

$offset = $paginacion["offset"];

$viajesPaginados = array_slice(
    $viajes,
    $offset,
    $porPagina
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

    <title>Nuvia - Mis viajes</title>

    <link
        rel="icon"
        type="image/png"
        href="../imagenes/logo.png"
    >

    <link
        rel="stylesheet"
        href="../css/bootstrap.min.css"
    >

    <link
        rel="stylesheet"
        href="../css/bootstrap-icons.css"
    >

    <link
        rel="stylesheet"
        href="<?= escaparHistorial(urlApp('css/estilos.css')) ?>?v=20261213"
    >

</head>

<body class="nuvia-panel nuvia-navbar nuvia-historial">

    <?php include __DIR__ . "/../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Mis viajes</h1>

                <p>

                    Consultá tus viajes confirmados y accedé
                    a los detalles y comprobantes de tus reservas.

                </p>

            </div>

        </section>


        <!-- MENSAJE DE COMPRA EXITOSA -->

        <?php if (($_GET["confirmada"] ?? "") === "1"): ?>

            <div class="alert alert-success" role="status">

                <i
                    class="bi bi-check-circle-fill"
                    aria-hidden="true"
                ></i>

                ¡Pago realizado con éxito!
                Tu viaje está confirmado.

                Ya podés consultar sus detalles.

            </div>

        <?php endif; ?>


        <!-- CANTIDAD DE VIAJES -->

        <p class="mb-3">

            <strong>Viajes confirmados:</strong>

            <?= $totalViajes ?>

        </p>


        <!-- TABLA DE VIAJES CONFIRMADOS -->

        <section class="tabla-contenedor tabla-tarjetas tabla-historial">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>Reserva</th>

                        <th>Aerolínea</th>

                        <th>Vuelo</th>

                        <th>Salida</th>

                        <th>Importe</th>

                        <th>Estado</th>

                        <th>Acciones</th>

                    </tr>

                </thead>

                <tbody>


                    <!-- HISTORIAL VACÍO -->

                    <?php if ($totalViajes === 0): ?>

                        <tr class="historial-vacio">

                            <td
                                colspan="7"
                                class="text-center text-muted py-4"
                            >

                                Todavía no tenés viajes confirmados.

                                <br>

                                Si tenés una reserva sin pagar,
                                podés consultarla en

                                <a href="reservas/gestionReservas.php">

                                    Reservas pendientes

                                </a>.

                            </td>

                        </tr>

                    <?php endif; ?>


                    <!-- VIAJES CONFIRMADOS -->

                    <?php foreach ($viajesPaginados as $viaje): ?>

                        <tr class="fila-historial">


                            <!-- CÓDIGOS DE RESERVA -->

                            <td data-label="Reserva">

                                <?php foreach ($viaje["tramos"] as $indice => $tramo): ?>

                                    <?php if ($indice > 0): ?>

                                        <hr class="my-2">

                                    <?php endif; ?>

                                    <div>

                                        <?= (int) $tramo["codReserva"] ?>

                                        <?php if ($viaje["esIdaVuelta"]): ?>

                                            <small class="d-block text-muted">

                                                <?= $tramo["tramoReserva"] === "ida"
                                                    ? "Ida"
                                                    : "Vuelta" ?>

                                            </small>

                                        <?php endif; ?>

                                    </div>

                                <?php endforeach; ?>

                            </td>


                            <!-- AEROLÍNEAS -->

                            <td
                                data-label="Aerolínea"
                                class="text-break"
                            >

                                <?php foreach ($viaje["tramos"] as $indice => $tramo): ?>

                                    <?php if ($indice > 0): ?>

                                        <hr class="my-2">

                                    <?php endif; ?>

                                    <div>

                                        <?php if ($viaje["esIdaVuelta"]): ?>

                                            <small class="d-block text-muted">

                                                <?= $tramo["tramoReserva"] === "ida"
                                                    ? "Ida"
                                                    : "Vuelta" ?>

                                            </small>

                                        <?php endif; ?>

                                        <?= escaparHistorial(
                                            $tramo["nombreAerolinea"]
                                        ) ?>

                                    </div>

                                <?php endforeach; ?>

                            </td>


                            <!-- VUELOS -->

                            <td
                                data-label="Vuelo"
                                class="text-break"
                            >

                                <?php foreach ($viaje["tramos"] as $indice => $tramo): ?>

                                    <?php if ($indice > 0): ?>

                                        <hr class="my-2">

                                    <?php endif; ?>

                                    <div>

                                        <?php if ($viaje["esIdaVuelta"]): ?>

                                            <small class="d-block text-muted">

                                                <?= $tramo["tramoReserva"] === "ida"
                                                    ? "Ida"
                                                    : "Vuelta" ?>

                                            </small>

                                        <?php endif; ?>

                                        <?= escaparHistorial(
                                            $tramo["origenVuelo"]
                                        ) ?>

                                        <i
                                            class="bi bi-arrow-right mx-1"
                                            aria-hidden="true"
                                        ></i>

                                        <?= escaparHistorial(
                                            $tramo["destinoVuelo"]
                                        ) ?>

                                    </div>

                                <?php endforeach; ?>

                            </td>


                            <!-- FECHAS DE SALIDA -->

                            <td data-label="Salida">

                                <?php foreach ($viaje["tramos"] as $indice => $tramo): ?>

                                    <?php if ($indice > 0): ?>

                                        <hr class="my-2">

                                    <?php endif; ?>

                                    <div>

                                        <?php if ($viaje["esIdaVuelta"]): ?>

                                            <small class="d-block text-muted">

                                                <?= $tramo["tramoReserva"] === "ida"
                                                    ? "Ida"
                                                    : "Vuelta" ?>

                                            </small>

                                        <?php endif; ?>

                                        <?= date(
                                            "d/m/Y",
                                            strtotime(
                                                $tramo["fechaSalidaVuelo"]
                                            )
                                        ) ?>

                                    </div>

                                <?php endforeach; ?>

                            </td>


                            <!-- IMPORTE TOTAL -->

                            <td data-label="Importe">

                                <strong class="text-nowrap">

                                    $ <?= number_format(
                                        $viaje["total"],
                                        2,
                                        ",",
                                        "."
                                    ) ?>

                                </strong>

                                <small class="d-block text-muted">

                                    <?= escaparHistorial(
                                        $viaje["tipoViaje"]
                                    ) ?>

                                </small>

                            </td>


                            <!-- ESTADO -->

                            <td data-label="Estado">

                                <span class="badge bg-success">

                                    Confirmada

                                </span>

                            </td>


                            <!-- ACCIONES -->

                            <td data-label="Acciones">

                                <a
                                    class="btn btn-sm btn-outline-secondary"
                                    href="reservas/detalleReserva.php?id=<?= $viaje["id"] ?>"
                                >

                                    <i
                                        class="bi bi-eye"
                                        aria-hidden="true"
                                    ></i>

                                    Ver detalle

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </section>


        <!-- PAGINACIÓN COMPARTIDA -->

        <?php

        $parametroPaginacion = "pagina";

        $anclaPaginacion = "";

        require __DIR__ . "/../php/paginacionVista.php";

        ?>

    </main>

    <script src="../js/bootstrap.bundle.min.js"></script>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

</body>

</html>

<?php

$conexion->close();

?>