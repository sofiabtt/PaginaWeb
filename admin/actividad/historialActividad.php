<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasActividad.php';
require_once __DIR__ . '/../../php/paginacion.php';


// FILTROS

$busqueda = trim($_GET['buscar'] ?? '');

$fechaDesde = $_GET['desde'] ?? '';

$fechaHasta = $_GET['hasta'] ?? '';


if ($fechaDesde !== '' && validarFecha($fechaDesde) !== '') {

    $fechaDesde = '';

}


if ($fechaHasta !== '' && validarFecha($fechaHasta) !== '') {

    $fechaHasta = '';

}


// CANTIDAD DE ACTIVIDADES

$totalActividades = cantidadActividadesHistorial(
    $conexion,
    $busqueda,
    $fechaDesde,
    $fechaHasta
);


// PAGINACIÓN COMPARTIDA

$paginacion = configurarPaginacion($totalActividades);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];
$porPagina = $paginacion["porPagina"];
$inicio = $paginacion["offset"];


// OBTENER ACTIVIDADES

$resultadoActividad = obtenerHistorialActividades(
    $conexion,
    $porPagina,
    $inicio,
    $busqueda,
    $fechaDesde,
    $fechaHasta
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Historial de Actividad</title>

    <link rel="icon"
          href="../../imagenes/logo.png"
          type="image/png">

    <link rel="stylesheet"
          href="../../css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../../css/bootstrap-icons.css">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(
              urlApp('css/estilos.css'),
              ENT_QUOTES,
              'UTF-8'
          ) ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <a href="../admin.php"
               class="reporte-volver">

                <i class="bi bi-arrow-left"></i>

                Volver al Panel

            </a>

            <h1>Historial de actividad</h1>

            <p>

                Consultá todas las acciones registradas
                en el sistema.

            </p>

        </section>


        <section class="actividad-admin">

            <!-- FILTROS -->

            <section class="reporte-filtros">

                <h2 class="h4 mb-3">
                    Buscar actividades
                </h2>

                <form method="GET"
                      action="historialActividad.php"
                      class="row g-3 align-items-end">


                    <!-- USUARIO -->

                    <div class="col-12 col-md-6 col-xl-4">

                        <label for="buscar"
                               class="form-label">

                            Usuario

                        </label>

                        <input
                            type="search"
                            maxlength="200"
                            id="buscar"
                            name="buscar"
                            class="form-control"
                            placeholder="Buscar usuario"
                            value="<?= htmlspecialchars(
                                $busqueda,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                    </div>


                    <!-- FECHA DESDE -->

                    <div class="col-12 col-md-3 col-xl-3">

                        <label for="desde"
                               class="form-label">

                            Desde

                        </label>

                        <input
                            type="date"
                            id="desde"
                            name="desde"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $fechaDesde,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                    </div>


                    <!-- FECHA HASTA -->

                    <div class="col-12 col-md-3 col-xl-3">

                        <label for="hasta"
                               class="form-label">

                            Hasta

                        </label>

                        <input
                            type="date"
                            id="hasta"
                            name="hasta"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $fechaHasta,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                    </div>


                    <!-- BOTONES -->

                    <div class="col-12 col-xl-2 d-flex align-items-end flex-wrap gap-2">

                        <button type="submit"
                                class="btn btn-primary">

                            Filtrar

                        </button>

                        <a href="historialActividad.php"
                           class="btn btn-outline-secondary">

                            Limpiar

                        </a>

                    </div>

                </form>

            </section>


            <!-- TOTAL -->

            <p class="text-muted">

                Total de actividades encontradas:

                <strong>
                    <?= (int) $totalActividades ?>
                </strong>

            </p>


            <!-- TABLA -->

            <div class="tabla-contenedor tabla-tarjetas">

                <div class="table-responsive">

                    <table class="table align-middle tabla-actividad">

                        <thead>

                            <tr>

                                <th scope="col">Fecha</th>

                                <th scope="col">Usuario</th>

                                <th scope="col">Acción</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($resultadoActividad->num_rows > 0): ?>

                                <?php while ($actividad = $resultadoActividad->fetch_assoc()): ?>

                                    <tr>

                                        <td data-label="Fecha">

                                            <?= date(
                                                'd/m/Y H:i',
                                                strtotime(
                                                    $actividad['fechaActividad']
                                                )
                                            ) ?>

                                        </td>


                                        <td data-label="Usuario"
                                            class="text-break">

                                            <?= htmlspecialchars(
                                                $actividad['usuarioActividad'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>


                                        <td data-label="Acción"
                                            class="text-break">

                                            <?= htmlspecialchars(
                                                $actividad['accionActividad'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="3"
                                        class="text-center py-4">

                                        No se encontraron actividades.

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- PAGINACIÓN COMPARTIDA -->

            <?php include __DIR__ . '/../../php/paginacionVista.php'; ?>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(
        urlApp('js/bootstrap.bundle.min.js'),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>

</body>

</html>