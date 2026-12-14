<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasVuelos.php';


// PAGINACIÓN

require_once __DIR__ . '/../../php/paginacion.php';

$cantidadVuelos = contarTodosLosVuelos($conexion);

$estadosVuelos = contarEstadosVuelos($conexion);

$paginacion = configurarPaginacion($cantidadVuelos);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];

$porPagina = $paginacion["porPagina"];
$offset = $paginacion["offset"];


// OBTENER VUELOS

$resultado = obtenerTodosLosVuelosPaginados(
    $conexion,
    $porPagina,
    $offset
);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Vuelos</title>

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">

    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido mb-3">

            <div>

                <h1>
                    Vuelos
                </h1>

                <p>
                    Consultá todos los vuelos registrados
                    en Nuvia.
                </p>

            </div>

        </section>


        <!-- CONTADORES -->

        <div class="d-flex flex-wrap gap-4 mb-3">

            <span>

                Vuelos disponibles:

                <strong>
                    <?= (int) $estadosVuelos["disponibles"] ?>
                </strong>

            </span>

            <span>

                Vuelos agotados:

                <strong>
                    <?= (int) $estadosVuelos["agotados"] ?>
                </strong>

            </span>

        </div>


        <!-- TABLA DE VUELOS -->

        <section class="tabla-contenedor tabla-tarjetas">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th scope="col">Código</th>
                        <th scope="col">Aerolínea</th>
                        <th scope="col">Origen</th>
                        <th scope="col">Destino</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Hora</th>
                        <th scope="col">Precio</th>
                        <th scope="col">Asientos</th>
                        <th scope="col">Estado</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if ($cantidadVuelos === 0) { ?>

                        <tr>

                            <td
                                colspan="9"
                                class="text-center text-muted py-4"
                            >

                                No hay vuelos registrados.

                            </td>

                        </tr>

                    <?php } ?>


                    <?php while ($vuelo = $resultado->fetch_assoc()) { ?>

                        <tr>

                            <!-- CÓDIGO -->

                            <td data-label="Código">

                                <?= (int) $vuelo["codVuelo"] ?>

                            </td>


                            <!-- AEROLÍNEA -->

                            <td data-label="Aerolínea" class="text-break">

                                <?= htmlspecialchars(
                                    $vuelo["nombreAerolinea"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                                <br>

                                <small class="text-muted">

                                    <?= htmlspecialchars(
                                        $vuelo["codigoIATA"],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </small>

                            </td>


                            <!-- ORIGEN -->

                            <td data-label="Origen" class="text-break">

                                <?= htmlspecialchars(
                                    $vuelo["origenVuelo"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </td>


                            <!-- DESTINO -->

                            <td data-label="Destino" class="text-break">

                                <?= htmlspecialchars(
                                    $vuelo["destinoVuelo"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </td>


                            <!-- FECHA -->

                            <td data-label="Fecha">

                                <?= date(
                                    "d/m/Y",
                                    strtotime($vuelo["fechaSalidaVuelo"])
                                ) ?>

                            </td>


                            <!-- HORA -->

                            <td data-label="Hora">

                                <?= htmlspecialchars(
                                    substr($vuelo["horaSalidaVuelo"], 0, 5),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </td>


                            <!-- PRECIO -->

                            <td data-label="Precio" class="precio-vuelo">

                                <?= "$ " . number_format(
                                    (float) $vuelo["precioVuelo"],
                                    0,
                                    ",",
                                    "."
                                ) ?>

                            </td>


                            <!-- ASIENTOS -->

                            <td data-label="Asientos">

                                <?= (int) $vuelo["asientosDisponibles"] ?>

                            </td>


                            <!-- ESTADO -->

                            <td data-label="Estado">

                                <?php if ($vuelo["estadoVuelo"] === "baja") { ?>

                                    <span class="badge bg-secondary">

                                        Dado de baja

                                    </span>

                                <?php } elseif ($vuelo["estadoVuelo"] === "finalizado") { ?>

                                    <span class="badge bg-primary">

                                        Finalizado

                                    </span>

                                <?php } elseif ($vuelo["estadoVuelo"] === "no_disponible") { ?>

                                    <span class="badge bg-danger">

                                        No disponible

                                    </span>

                                <?php } elseif ($vuelo["estadoVuelo"] === "agotado") { ?>

                                    <span class="badge bg-warning text-dark">

                                        Agotado

                                    </span>

                                <?php } else { ?>

                                    <span class="badge bg-success">

                                        Disponible

                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </section>

        <?php include __DIR__ . '/../../php/paginacionVista.php'; ?>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>