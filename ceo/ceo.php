<?php

require_once __DIR__ . '/../php/validaciones.php';
validarEstructuraSolicitud();

require_once __DIR__ . '/../includes/verificarRol.php';
verificarRol('ceo');

require_once __DIR__ . '/../php/conexionBD.php';

include "../php/consultasCeos.php";
include "../php/consultasAerolineas.php";
include "../php/consultasVuelos.php";
include "../php/consultasPromociones.php";

verificarCeo();

$nombreCEO = $_SESSION["nombreUsuario"];

$codUsuario = obtenerCodCeo();

// DATOS DE LA AEROLÍNEA

$aerolinea = obtenerAerolineaPorCeo($conexion,$codUsuario);

if (!$aerolinea) {

    echo "El CEO no tiene una aerolínea asignada.";
    exit();

}

$codAerolinea = $aerolinea["codAerolinea"];


// CANTIDAD DE VUELOS

$cantidadVuelos = cantidadVuelosProgramadosPorAerolinea(
    $conexion,
    $codAerolinea
);

// CANTIDAD DE PROMOCIONES

$cantidadPromociones = cantidadPromocionesPorAerolinea($conexion,$codAerolinea);

// CANTIDAD DE PROMOCIONES PENDIENTES

$promocionesPendientes = cantidadPromocionesPendientesPorAerolinea($conexion,$codAerolinea);

// PRÓXIMOS VUELOS

$resultadoProximosVuelos = obtenerProximosVuelos($conexion,$codAerolinea);

?>


<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>

    <link rel="icon" type="image/png" href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>"> 

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">


</head>

<body class="nuvia-panel nuvia-navbar">
    <?php include __DIR__ . "/includes/navbarCeo.php"; ?> 

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">
        <!-- BIENVENIDA -->
        <section class="bienvenida-admin">

            <h1>
                Bienvenido, <?php echo htmlspecialchars($nombreCEO); ?>
            </h1>

            <p>
                Desde este espacio puedes gestionar
                la información de
                <strong>
                    <?php echo htmlspecialchars($aerolinea["nombreAerolinea"]); ?>
                </strong>.
            </p>

        </section>

        <!-- RESUMEN -->
        <section class="resumen-admin">

            <h2>
                Resumen de mi aerolínea
            </h2>


            <div class="resumen-grid">

                <!-- VUELOS -->

                <a href="vuelos/gestionVuelos.php"
                class="text-decoration-none text-reset">

                    <article class="resumen-item h-100">

                        <i class="bi bi-airplane"></i>

                        <div>

                            <h3>Vuelos programados</h3>

                            <p class="numero-resumen">

                                <?= (int) $cantidadVuelos ?>

                            </p>

                        </div>

                    </article>

                </a>


                <!-- PROMOCIONES -->

                <a href="promociones/gestionPromocion.php"
                class="text-decoration-none text-reset">

                    <article class="resumen-item h-100">

                        <i class="bi bi-tag"></i>

                        <div>

                            <h3>Promociones activas</h3>

                            <p class="numero-resumen">

                                <?= (int) $cantidadPromociones ?>

                            </p>

                        </div>

                    </article>

                </a>


                <!-- PROMOCIONES PENDIENTES -->

                <a href="promociones/gestionPromocion.php"
                class="text-decoration-none text-reset">

                    <article class="resumen-item h-100">

                        <i class="bi bi-hourglass-split"></i>

                        <div>

                            <h3>Promociones pendientes</h3>

                            <p class="numero-resumen">

                                <?= (int) $promocionesPendientes ?>

                            </p>

                        </div>

                    </article>

                </a>


                <!-- AEROLÍNEA -->

                <article class="resumen-item">

                    <i class="bi bi-building"></i>

                    <div>

                        <h3>Aerolínea</h3>

                        <p class="numero-resumen text-break">

                            <?= htmlspecialchars(
                                $aerolinea["nombreAerolinea"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </p>

                    </div>

                </article>

            </div>

        </section>



        <!-- PRÓXIMOS VUELOS -->

        <section class="actividad-admin">

            <div class="encabezado-seccion">

                <div>

                    <h2>
                        Próximos vuelos
                    </h2>

                    <p>
                        Estos son los próximos vuelos programados
                        de tu aerolínea.
                    </p>

                </div>

            </div>


            <div class="tabla-contenedor tabla-tarjetas">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>
                                Código
                            </th>

                            <th>
                                Origen
                            </th>

                            <th>
                                Destino
                            </th>

                            <th>
                                Fecha
                            </th>

                            <th>
                                Hora
                            </th>

                            <th>
                                Asientos disponibles
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($resultadoProximosVuelos->num_rows > 0) { ?>

                            <?php while ($vuelo = $resultadoProximosVuelos->fetch_assoc()) { ?>

                                <tr>

                                    <td data-label="Código">
                                        <?php echo $vuelo["codVuelo"]; ?>
                                    </td>

                                    <td data-label="Origen" class="text-break">
                                        <?php echo htmlspecialchars($vuelo["origenVuelo"]); ?>
                                    </td>

                                    <td data-label="Destino" class="text-break">
                                        <?php echo htmlspecialchars($vuelo["destinoVuelo"]); ?>
                                    </td>

                                    <td data-label="Fecha">
                                        <?php echo date("d/m/Y", strtotime($vuelo["fechaSalidaVuelo"])); ?>
                                    </td>

                                    <td data-label="Hora">
                                        <?php echo htmlspecialchars(substr($vuelo["horaSalidaVuelo"], 0, 5)); ?>
                                    </td>

                                    <td data-label="Asientos disponibles">
                                        <?php echo $vuelo["asientosDisponibles"]; ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center"
                                >
                                    No hay vuelos próximos.
                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

            <div class="mt-3 text-end">

                <a href="vuelos/gestionVuelos.php"
                class="btn btn-outline-dark rounded-3">

                    Ver todos los vuelos

                    <i class="bi bi-arrow-right ms-2"></i>

                </a>

            </div>

        </section>


    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?> 

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>


</body>

</html>
