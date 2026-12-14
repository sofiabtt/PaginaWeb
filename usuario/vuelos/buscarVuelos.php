<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol("usuario");

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasVuelos.php";
require_once __DIR__ . "/../../php/paginacion.php";


// FILTROS

$origen = trim($_GET["origen"] ?? "");

$destino = trim($_GET["destino"] ?? "");

$fecha = trim($_GET["fecha"] ?? "");


// CONTAR VUELOS ENCONTRADOS

$totalVuelos = contarVuelosUsuario(
    $conexion,
    $origen,
    $destino,
    $fecha
);


// PAGINACIÓN

$paginacion = configurarPaginacion(
    $totalVuelos,
    10
);

$pagina = $paginacion["pagina"];

$porPagina = $paginacion["porPagina"];

$totalPaginas = $paginacion["totalPaginas"];

$inicio = $paginacion["offset"];


// OBTENER VUELOS

$resultado = buscarVuelosUsuario(
    $conexion,
    $origen,
    $destino,
    $fecha,
    $porPagina,
    $inicio
);


// ESCAPAR CONTENIDO

function hBuscarVuelo($valor)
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

    <title>Nuvia - Buscar vuelos</title>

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

        <section class="encabezado-contenido">

            <div>

                <h1>Buscar vuelos</h1>

                <p>Buscá por origen, destino y fecha.</p>

            </div>

        </section>


        <!-- FILTROS -->

        <section class="perfil-card mb-4">

            <form
                method="GET"
                action="buscarVuelos.php"
                class="row g-3 align-items-end"
            >


                <!-- ORIGEN -->

                <div class="col-md-3">

                    <label for="origen" class="form-label">

                        Origen

                    </label>

                    <input
                        type="text"
                        id="origen"
                        name="origen"
                        maxlength="200"
                        class="form-control"
                        value="<?= hBuscarVuelo($origen) ?>"
                    >

                </div>


                <!-- DESTINO -->

                <div class="col-md-3">

                    <label for="destino" class="form-label">

                        Destino

                    </label>

                    <input
                        type="text"
                        id="destino"
                        name="destino"
                        maxlength="200"
                        class="form-control"
                        value="<?= hBuscarVuelo($destino) ?>"
                    >

                </div>


                <!-- FECHA -->

                <div class="col-md-3">

                    <label for="fecha" class="form-label">

                        Fecha

                    </label>

                    <input
                        type="date"
                        id="fecha"
                        name="fecha"
                        class="form-control"
                        min="<?= date("Y-m-d") ?>"
                        max="9999-12-31"
                        value="<?= hBuscarVuelo($fecha) ?>"
                    >

                </div>


                <!-- BOTONES -->

                <div class="col-md-3 d-flex gap-2 flex-wrap">

                    <button
                        class="btn btn-primary"
                        type="submit"
                    >

                        <i class="bi bi-search"></i>

                        Buscar

                    </button>


                    <a
                        class="btn btn-outline-secondary"
                        href="buscarVuelos.php"
                    >

                        Limpiar

                    </a>

                </div>

            </form>

        </section>


        <!-- CANTIDAD DE RESULTADOS -->

        <div class="d-flex align-items-center gap-4 flex-wrap mb-3">

            <span class="text-black">

                Vuelos encontrados:

                <strong><?= $totalVuelos ?></strong>

            </span>

        </div>


        <!-- TABLA DE VUELOS -->

        <section class="tabla-contenedor">

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>Aerolínea</th>

                            <th>Origen</th>

                            <th>Destino</th>

                            <th>Salida</th>

                            <th>Precio</th>

                            <th>Asientos</th>

                            <th>Acciones</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($resultado->num_rows === 0) { ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted py-4"
                                >

                                    No encontramos vuelos con esos criterios.

                                </td>

                            </tr>

                        <?php } ?>


                        <?php while ($vuelo = $resultado->fetch_assoc()) { ?>

                            <?php

                            $precioOriginal =
                                (float) $vuelo["precioVuelo"];

                            $descuento =
                                (float) $vuelo["descuentoPromocion"];

                            $precioFinal =
                                (float) $vuelo["precioConDescuento"];

                            ?>


                            <tr>


                                <!-- AEROLÍNEA -->

                                <td class="text-break">

                                    <?= hBuscarVuelo(
                                        $vuelo["nombreAerolinea"]
                                    ) ?>

                                </td>


                                <!-- ORIGEN -->

                                <td class="text-break">

                                    <?= hBuscarVuelo(
                                        $vuelo["origenVuelo"]
                                    ) ?>

                                </td>


                                <!-- DESTINO -->

                                <td class="text-break">

                                    <?= hBuscarVuelo(
                                        $vuelo["destinoVuelo"]
                                    ) ?>

                                </td>


                                <!-- SALIDA -->

                                <td>

                                    <?= date(
                                        "d/m/Y",
                                        strtotime($vuelo["fechaSalidaVuelo"])
                                    ) ?>

                                    <br>

                                    <small class="text-muted">

                                        <?= hBuscarVuelo(
                                            substr(
                                                $vuelo["horaSalidaVuelo"],
                                                0,
                                                5
                                            )
                                        ) ?>

                                        hs.

                                    </small>

                                </td>


                                <!-- PRECIO -->

                                <td>

                                    <?php if ($descuento > 0) { ?>

                                        <small class="text-muted text-decoration-line-through d-block">

                                            $<?= number_format(
                                                $precioOriginal,
                                                2,
                                                ",",
                                                "."
                                            ) ?>

                                        </small>


                                        <strong>

                                            $<?= number_format(
                                                $precioFinal,
                                                2,
                                                ",",
                                                "."
                                            ) ?>

                                        </strong>


                                        <br>


                                        <span class="badge bg-success">

                                            -<?= number_format(
                                                $descuento,
                                                0,
                                                ",",
                                                "."
                                            ) ?>%

                                        </span>

                                    <?php } else { ?>

                                        <strong>

                                            $<?= number_format(
                                                $precioOriginal,
                                                2,
                                                ",",
                                                "."
                                            ) ?>

                                        </strong>

                                    <?php } ?>


                                    <small class="text-muted d-block">

                                        Por persona

                                    </small>

                                </td>


                                <!-- ASIENTOS -->

                                <td>

                                    <?= (int) $vuelo["asientosDisponibles"] ?>

                                </td>


                                <!-- ACCIONES -->

                                <td>

                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="verVuelo.php?id=<?= (int) $vuelo["codVuelo"] ?>"
                                    >

                                        Ver detalle

                                    </a>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


            <!-- PAGINACIÓN -->

            <?php

            $parametroPaginacion = "pagina";

            $anclaPaginacion = "";

            include __DIR__ . "/../../php/paginacionVista.php";

            ?>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="../../js/bootstrap.bundle.min.js"></script>

</body>

</html>