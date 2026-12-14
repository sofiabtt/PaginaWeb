<?php

require_once __DIR__ . '/../../php/validaciones.php';
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('ceo');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasCeos.php';
require_once __DIR__ . '/../../php/consultasAerolineas.php';
require_once __DIR__ . '/../../php/consultasVuelos.php';
require_once __DIR__ . '/../../php/paginacion.php';

verificarCeo();

$codUsuario = obtenerCodCeo();

$aerolinea = obtenerAerolineaPorCeo(
    $conexion,
    $codUsuario
);

if (!$aerolinea) {

    echo "El CEO no tiene una aerolínea asignada.";
    exit();

}

$codAerolinea = (int) $aerolinea["codAerolinea"];


// CONTADORES

$estados = contarEstadosVuelosPorAerolinea(
    $conexion,
    $codAerolinea
);

$totalVuelos = (int) $estados["total"];
$disponibles = (int) $estados["disponibles"];
$agotados = (int) $estados["agotados"];
$finalizados = (int) $estados["finalizados"];


// CONFIGURAR PAGINACIÓN

$paginacion = configurarPaginacion($totalVuelos, 10);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];
$offset = $paginacion["offset"];
$porPagina = $paginacion["porPagina"];


// OBTENER VUELOS DE LA PÁGINA ACTUAL

$resultado = obtenerVuelosPorAerolineaPaginados(
    $conexion,
    $codAerolinea,
    $porPagina,
    $offset
);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>

    <link rel="icon"
          href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>"
          type="image/png">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">

</head>


<body class="nuvia-panel nuvia-navbar">

    <!-- NAVBAR -->

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <div class="encabezado-contenido">

                <div>

                    <h1>Gestión de vuelos</h1>

                    <p>
                        Administra los vuelos de tu aerolínea.
                    </p>

                </div>


                <div class="d-flex gap-2 flex-wrap">

                    <a href="vuelosInactivos.php"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-archive"></i>

                        Vuelos dados de baja

                    </a>


                    <a href="crearVuelo.php"
                       class="btn btn-primary">

                        <i class="bi bi-plus-lg"></i>

                        Crear vuelo

                    </a>

                </div>

            </div>

        </section>


        <!-- TABLA -->

        <section class="actividad-admin">

        <?php

        $mensaje = $_GET["mensaje"] ?? "";

        $mensajesVuelos = [

            "creado" => [
                "success",
                "El vuelo se creó correctamente."
            ],

            "modificado" => [
                "success",
                "El vuelo se modificó correctamente."
            ],

            "eliminado" => [
                "success",
                "El vuelo se eliminó correctamente."
            ],

            "finalizado" => [
                "warning",
                "No se puede modificar ni eliminar un vuelo finalizado."
            ],

            "reservasVigentes" => [
                "warning",
                "No se puede modificar ni eliminar un vuelo que tiene reservas vigentes."
            ],

            "vueloInvalido" => [
                "danger",
                "El vuelo no existe o no pertenece a tu aerolínea."
            ],

            "errorEliminar" => [
                "danger",
                "No se pudo eliminar el vuelo. Es posible que su estado haya cambiado o que tenga reservas asociadas."
            ]

        ];

        ?>

        <?php if (isset($mensajesVuelos[$mensaje])) { ?>

            <div class="alert alert-<?= $mensajesVuelos[$mensaje][0] ?>"
                role="alert">

                <?= htmlspecialchars($mensajesVuelos[$mensaje][1]) ?>

            </div>

        <?php } ?>

            <!-- CONTADORES -->

            <div class="d-flex flex-wrap gap-4 mb-3">

                <div>

                    <strong>Disponibles:</strong>

                    <span class="text-black">
                        <?= $disponibles ?>
                    </span>

                </div>

                <div>

                    <strong>Agotados:</strong>

                    <span class="text-black">
                        <?= $agotados ?>
                    </span>

                </div>

                <div>

                    <strong>Finalizados:</strong>

                    <span class="text-black">
                        <?= $finalizados ?>
                    </span>

                </div>

            </div>


            <div class="tabla-contenedor tabla-tarjetas">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>Código</th>

                            <th class="columna-aeropuerto">
                                Origen
                            </th>

                            <th class="columna-aeropuerto">
                                Destino
                            </th>

                            <th>Fecha</th>

                            <th>Hora</th>

                            <th>Precio</th>

                            <th>Asientos disponibles</th>

                            <th>Estado</th>

                            <th>Acciones</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($resultado->num_rows > 0) { ?>

                            <?php while ($vuelo = $resultado->fetch_assoc()) { ?>

                                <tr>

                                    <!-- CÓDIGO -->

                                    <td data-label="Código">

                                        <?= (int) $vuelo["codVuelo"] ?>

                                    </td>


                                    <!-- ORIGEN -->

                                    <td data-label="Origen"
                                        class="columna-aeropuerto text-break">

                                        <?= htmlspecialchars(
                                            $vuelo["origenVuelo"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <!-- DESTINO -->

                                    <td data-label="Destino"
                                        class="columna-aeropuerto text-break">

                                        <?= htmlspecialchars(
                                            $vuelo["destinoVuelo"],
                                            ENT_QUOTES,
                                            "UTF-8"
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
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <!-- PRECIO -->

                                    <td data-label="Precio">

                                        $ <?= number_format(
                                            $vuelo["precioVuelo"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>

                                    </td>


                                    <!-- ASIENTOS -->

                                    <td data-label="Asientos disponibles">

                                        <?= (int) $vuelo["asientosDisponibles"] ?>

                                    </td>


                                    <!-- ESTADO -->

                                    <td data-label="Estado">

                                        <?php if ($vuelo["estadoVuelo"] === "disponible") { ?>

                                            <span class="badge bg-success">
                                                Disponible
                                            </span>

                                        <?php } elseif ($vuelo["estadoVuelo"] === "agotado") { ?>

                                            <span class="badge bg-warning text-dark">
                                                Agotado
                                            </span>

                                        <?php } elseif ($vuelo["estadoVuelo"] === "finalizado") { ?>

                                            <span class="badge bg-primary">
                                                Finalizado
                                            </span>

                                        <?php } ?>

                                    </td>


                                    <!-- ACCIONES -->

                                    <td data-label="Acciones"
                                        class="acciones-tabla">

                                        <!-- VER -->

                                        <a href="verVuelo.php?id=<?= (int) $vuelo["codVuelo"] ?>"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="Ver vuelo">

                                            <i class="bi bi-eye"></i>

                                            Ver

                                        </a>


                                        <?php if (
                                            in_array(
                                                $vuelo["estadoVuelo"],
                                                ["disponible", "agotado"],
                                                true
                                            )
                                        ) { ?>

                                            <!-- MODIFICAR -->

                                            <a href="modificarVuelo.php?id=<?= (int) $vuelo["codVuelo"] ?>"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Modificar vuelo">

                                                <i class="bi bi-pencil"></i>

                                                Modificar

                                            </a>


                                            <!-- ELIMINAR -->

                                            <a href="eliminarVuelo.php?id=<?= (int) $vuelo["codVuelo"] ?>"
                                               class="btn btn-sm btn-outline-danger"
                                               title="Eliminar vuelo">

                                                <i class="bi bi-trash"></i>

                                                Eliminar

                                            </a>

                                        <?php } ?>

                                    </td>

                                </tr>

                            <?php } ?>


                        <?php } else { ?>

                            <tr>

                                <td colspan="9"
                                    class="text-center py-4">

                                    <i class="bi bi-airplane"
                                       style="font-size: 30px;">
                                    </i>

                                    <p class="mt-2 mb-0">

                                        No hay vuelos registrados
                                        para tu aerolínea.

                                    </p>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


            <!-- PAGINACIÓN -->

            <?php include __DIR__ . '/../../php/paginacionVista.php'; ?>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>