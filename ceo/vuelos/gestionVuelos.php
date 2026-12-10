<?php

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('ceo');

include "../../php/consultasCeos.php";
include "../../php/consultasAerolineas.php";
include "../../php/consultasVuelos.php";

require_once __DIR__ . '/../../php/paginacion.php';

verificarCeo();
$codUsuario = obtenerCodCeo();

$aerolinea = obtenerAerolineaPorCeo($conexion,$codUsuario);

if (!$aerolinea) {

    echo "El CEO no tiene una aerolínea asignada.";
    exit();

}

$codAerolinea = $aerolinea["codAerolinea"];

// OBTENER VUELOS
$resultado = obtenerVuelosPorAerolinea($conexion, $codAerolinea);

// CONFIGURAR PAGINACIÓN
$totalVuelos = $resultado->num_rows;

$paginacion = configurarPaginacion($totalVuelos, 10);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];
$offset = $paginacion["offset"];
$porPagina = $paginacion["porPagina"];

// OBTENER VUELOS DE LA PÁGINA ACTUAL
$vuelos = $resultado->fetch_all(MYSQLI_ASSOC);

$vuelosPagina = array_slice($vuelos, $offset, $porPagina);

require_once __DIR__ . '/../../php/conexionBD.php';
?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>

    <link rel="icon" href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>" type="image/png">

    <!-- Bootstrap -->
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">
   

</head>


<body class="nuvia-panel nuvia-navbar">

    <!-- NAVBAR -->

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>

    <main class="contenido-admin">

        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <div class="encabezado-contenido">

                <div>

                    <h1>
                        Gestión de vuelos
                    </h1>

                    <p>
                        Administra los vuelos de tu aerolínea.
                    </p>

                </div>


                <div class="d-flex gap-2">

                    <!-- VUELOS DADOS DE BAJA -->

                    <a href="vuelosInactivos.php" class="btn btn-outline-secondary">

                        <i class="bi bi-archive"></i>

                        Vuelos dados de baja

                    </a>


                    <!-- CREAR VUELO -->

                    <a href="crearVuelo.php" class="btn btn-primary">

                        <i class="bi bi-plus-lg"></i>

                        Crear vuelo

                    </a>

                </div>

            </div>

        </section>



        <!-- TABLA -->

        <section class="actividad-admin">

            <div class="tabla-contenedor tabla-tarjetas">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>
                                Código
                            </th>

                            <th class="columna-aeropuerto">
                                Origen
                            </th>

                            <th class="columna-aeropuerto">
                                Destino
                            </th>

                            <th>
                                Fecha
                            </th>

                            <th>
                                Hora
                            </th>

                            <th>
                                Precio
                            </th>

                            <th>
                                Asientos disponibles
                            </th>

                            <th>
                                Acciones
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php if ($totalVuelos > 0) { ?>

                            <?php foreach ($vuelosPagina as $vuelo) { ?>


                                <tr>


                                    <!-- CÓDIGO -->

                                    <td data-label="Código">

                                        <?php echo $vuelo["codVuelo"]; ?>

                                    </td>


                                    <!-- ORIGEN -->

                                    <td data-label="Origen" class="columna-aeropuerto">

                                        <?php echo htmlspecialchars($vuelo["origenVuelo"]);?>

                                    </td>


                                    <!-- DESTINO -->

                                    <td data-label="Destino" class="columna-aeropuerto">

                                        <?php echo htmlspecialchars($vuelo["destinoVuelo"]); ?>

                                    </td>


                                    <!-- FECHA -->

                                    <td data-label="Fecha">

                                        <?php echo date("d/m/Y", strtotime($vuelo["fechaSalidaVuelo"]));?>

                                    </td>


                                    <!-- HORA -->

                                    <td data-label="Hora">

                                        <?php echo htmlspecialchars(substr($vuelo["horaSalidaVuelo"], 0, 5)); ?>

                                    </td>


                                    <!-- PRECIO -->

                                    <td data-label="Precio">

                                        $

                                        <?php echo number_format($vuelo["precioVuelo"],0,",","."); ?>

                                    </td>


                                    <!-- ASIENTOS -->

                                    <td data-label="Asientos disponibles">

                                        <?php echo $vuelo["asientosDisponibles"]; ?>

                                    </td>


                                    <!-- ACCIONES -->

                                    <td data-label="Acciones" class="acciones-tabla">

                                        <!-- VER -->

                                        <a
                                            href="verVuelo.php?id=<?php echo $vuelo["codVuelo"]; ?>"
                                            class="btn btn-sm btn-outline-secondary"
                                            title="Ver vuelo"
                                        >
                                            <i class="bi bi-eye"></i>
                                            Ver
                                        </a>


                                        <!-- MODIFICAR -->

                                        <a
                                            href="modificarVuelo.php?id=<?php echo $vuelo["codVuelo"]; ?>"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Modificar vuelo"
                                        >
                                            <i class="bi bi-pencil"></i>
                                            Modificar
                                        </a>


                                        <!-- ELIMINAR -->

                                        <a
                                            href="eliminarVuelo.php?id=<?php echo $vuelo["codVuelo"]; ?>"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Eliminar vuelo"
                                        >
                                            <i class="bi bi-trash"></i>
                                            Eliminar
                                        </a>

                                    </td>


                                </tr>


                            <?php } ?>


                        <?php } else { ?>


                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center py-4"
                                >

                                    <i
                                        class="bi bi-airplane"
                                        style="font-size: 30px;"
                                    ></i>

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