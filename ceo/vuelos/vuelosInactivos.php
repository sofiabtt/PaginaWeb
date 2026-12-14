<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasVuelos.php";
require_once __DIR__ . "/../../php/paginacion.php";


// VERIFICAR CEO

verificarCeo();

$codUsuario = obtenerCodCeo();


// OBTENER AEROLÍNEA

$aerolinea = obtenerAerolineaPorCeo(
    $conexion,
    $codUsuario
);

if (!$aerolinea) {

    exit("El CEO no tiene una aerolínea asignada.");

}

$codAerolinea = (int) $aerolinea["codAerolinea"];


// CONTAR VUELOS DADOS DE BAJA

$totalRegistros = cantidadVuelosInactivosPorAerolinea(
    $conexion,
    $codAerolinea
);


// CONFIGURAR PAGINACIÓN

$paginacion = configurarPaginacion(
    $totalRegistros,
    10
);

$pagina = $paginacion["pagina"];
$porPagina = $paginacion["porPagina"];
$totalPaginas = $paginacion["totalPaginas"];
$inicio = $paginacion["offset"];


// OBTENER VUELOS DADOS DE BAJA

$resultado = obtenerVuelosInactivosPaginados(
    $conexion,
    $codAerolinea,
    $porPagina,
    $inicio
);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Vuelos dados de baja</title>


    <!-- Bootstrap -->

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">


    <!-- Bootstrap Icons -->

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">


    <!-- CSS -->

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">


    <!-- Favicon -->

    <link rel="icon"
          type="image/png"
          href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>">

</head>


<body class="nuvia-panel nuvia-navbar">

    <!-- NAVBAR -->

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin">


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Vuelos dados de baja</h1>

                <p>
                    Consulta los vuelos que fueron dados
                    de baja de tu aerolínea.
                </p>

            </div>


            <a href="gestionVuelos.php"
               class="btn btn-secondary">

                <i class="bi bi-arrow-left"></i>

                Volver a vuelos

            </a>

        </section>


        <!-- CONTADOR -->

        <div class="mb-3 text-black">

            <strong>Vuelos dados de baja:</strong>

            <?= $totalRegistros ?>

        </div>


        <!-- TABLA -->

        <section class="tabla-contenedor tabla-tarjetas">

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>Código</th>

                            <th>Origen</th>

                            <th>Destino</th>

                            <th>Fecha de salida</th>

                            <th>Hora</th>

                            <th>Fecha de baja</th>

                            <th>Acciones</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($resultado->num_rows > 0) { ?>

                            <?php while ($vuelo = $resultado->fetch_assoc()) { ?>

                                <tr>

                                    <td data-label="Código">

                                        <?= (int) $vuelo["codVuelo"] ?>

                                    </td>


                                    <td data-label="Origen"
                                        class="text-break">

                                        <?= htmlspecialchars(
                                            $vuelo["origenVuelo"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <td data-label="Destino"
                                        class="text-break">

                                        <?= htmlspecialchars(
                                            $vuelo["destinoVuelo"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <td data-label="Fecha de salida">

                                        <?= date(
                                            "d/m/Y",
                                            strtotime($vuelo["fechaSalidaVuelo"])
                                        ) ?>

                                    </td>


                                    <td data-label="Hora">

                                        <?= htmlspecialchars(
                                            substr($vuelo["horaSalidaVuelo"], 0, 5),
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <td data-label="Fecha de baja">

                                        <?php if (!empty($vuelo["fechaEliminacion"])) { ?>

                                            <?= date(
                                                "d/m/Y H:i",
                                                strtotime($vuelo["fechaEliminacion"])
                                            ) ?>

                                        <?php } else { ?>

                                            —

                                        <?php } ?>

                                    </td>


                                    <td data-label="Acciones">

                                        <a
                                            href="verVuelo.php?id=<?= (int) $vuelo["codVuelo"] ?>&amp;origen=inactivas"
                                            class="btn btn-sm btn-outline-secondary"
                                        >

                                            <i class="bi bi-eye"></i>

                                            Ver

                                        </a>

                                    </td>

                                </tr>

                            <?php } ?>


                        <?php } else { ?>

                            <tr>

                                <td colspan="7"
                                    class="text-center py-4">

                                    No hay vuelos dados de baja.

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- PAGINACIÓN -->

        <?php include __DIR__ . "/../../php/paginacionVista.php"; ?>


    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>

<?php

$resultado->free();

$conexion->close();

?>