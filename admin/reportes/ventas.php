<?php

require_once __DIR__ . '/../../php/validaciones.php';
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/paginacion.php';


// FUNCIONES AUXILIARES

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}


function ejecutarConsultaReporte($conexion, $sql, $tipos, $parametros)
{
    $stmt = $conexion->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('Error al preparar la consulta.');
    }

    try {

        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$parametros);
        }

        $stmt->execute();

        return $stmt;

    } catch (Throwable $e) {

        $stmt->close();

        throw $e;

    }
}


// FILTROS

$busqueda = trim($_GET['busqueda'] ?? '');

$aerolinea = filter_input(
    INPUT_GET,
    'aerolinea',
    FILTER_VALIDATE_INT
) ?: 0;

$desde = $_GET['desde'] ?? '';

$hasta = $_GET['hasta'] ?? '';


// LISTADO DE AEROLÍNEAS

$listaAerolineas = $conexion->query("
    SELECT
        codAerolinea,
        nombreAerolinea

    FROM aerolineas

    ORDER BY nombreAerolinea
");


// CONDICIONES

$condiciones = [
    "LOWER(TRIM(r.estadoReserva)) = 'confirmada'"
];

$tipos = '';

$parametros = [];


if ($busqueda !== '') {

    $condiciones[] = "(
        u.nombreUsuario LIKE ?
        OR CAST(r.codReserva AS CHAR) LIKE ?
    )";

    $tipos .= 'ss';

    $texto = '%' . $busqueda . '%';

    $parametros[] = $texto;
    $parametros[] = $texto;

}


if ($aerolinea > 0) {

    $condiciones[] = "a.codAerolinea = ?";

    $tipos .= 'i';

    $parametros[] = $aerolinea;

}


if ($desde !== '' && validarFecha($desde) === '') {

    $condiciones[] = "r.fechaReserva >= ?";

    $tipos .= 's';

    $parametros[] = $desde . ' 00:00:00';

}


if ($hasta !== '' && validarFecha($hasta) === '') {

    $condiciones[] = "r.fechaReserva < DATE_ADD(?, INTERVAL 1 DAY)";

    $tipos .= 's';

    $parametros[] = $hasta;

}


$where = implode(' AND ', $condiciones);


$from = "
    FROM reservas r

    INNER JOIN usuarios u
        ON r.codUsuario = u.codUsuario

    INNER JOIN vuelos v
        ON r.codVuelo = v.codVuelo

    INNER JOIN aerolineas a
        ON v.codAerolinea = a.codAerolinea
";


// TOTALES

$sqlTotales = "
    SELECT
        COUNT(*) AS cantidad,
        COALESCE(SUM(r.precioFinalReserva), 0) AS total

    $from

    WHERE $where
";


$stmtTotales = ejecutarConsultaReporte(
    $conexion,
    $sqlTotales,
    $tipos,
    $parametros
);


$totales = $stmtTotales->get_result()->fetch_assoc();

$stmtTotales->close();


$cantidad = (int) $totales['cantidad'];

$totalVentas = (float) $totales['total'];


// PAGINACIÓN COMPARTIDA

$paginacion = configurarPaginacion($cantidad, 10);

$pagina = $paginacion["pagina"];
$porPagina = $paginacion["porPagina"];
$totalPaginas = $paginacion["totalPaginas"];
$inicio = $paginacion["offset"];


// CONSULTA BASE

$sqlBase = "
    SELECT
        r.codReserva,
        r.fechaReserva,
        r.cantidadPasajerosReserva,
        r.precioFinalReserva,
        u.nombreUsuario,
        a.nombreAerolinea,
        v.codVuelo,
        v.origenVuelo,
        v.destinoVuelo

    $from

    WHERE $where

    ORDER BY
        r.fechaReserva DESC,
        r.codReserva DESC
";


// CONSULTA PAGINADA

$sql = $sqlBase . " LIMIT ? OFFSET ?";

$tiposListado = $tipos . 'ii';

$parametrosListado = array_merge(
    $parametros,
    [$porPagina, $inicio]
);


$stmt = ejecutarConsultaReporte(
    $conexion,
    $sql,
    $tiposListado,
    $parametrosListado
);


$ventas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


// CONSULTA COMPLETA PARA IMPRESIÓN

$stmtImpresion = ejecutarConsultaReporte(
    $conexion,
    $sqlBase,
    $tipos,
    $parametros
);


$ventasImpresion = $stmtImpresion
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmtImpresion->close();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Reporte de Ventas</title>

    <link rel="icon"
          type="image/png"
          href="../../imagenes/logo.png">

    <link rel="stylesheet"
          href="../../css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../../css/bootstrap-icons.css">

    <link rel="stylesheet"
          href="<?= escapar(urlApp('css/estilos.css')) ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="container reporte-contenido">

        <!-- ENCABEZADO -->

        <section class="reporte-encabezado">

            <div>

                <a href="gestionReportes.php"
                   class="reporte-volver">

                    <i class="bi bi-arrow-left"></i>
                    Volver a reportes

                </a>

                <h1>Reporte de Ventas</h1>

                <p class="reporte-descripcion">

                    Consultá las reservas confirmadas y los ingresos generados.

                </p>

            </div>

            <button type="button"
                    class="btn btn-primary reporte-btn-imprimir"
                    onclick="window.print()">

                <i class="bi bi-printer"></i>
                Imprimir

            </button>

        </section>


        <!-- FILTROS -->

        <section class="reporte-filtros">

            <form method="GET"
                  action="ventas.php"
                  class="row g-3 align-items-end">

                <div class="col-12 col-md-6 col-lg-3">

                    <label for="busqueda" class="form-label">
                        Buscar
                    </label>

                    <input type="search"
                           maxlength="200"
                           id="busqueda"
                           name="busqueda"
                           class="form-control"
                           placeholder="Usuario o reserva"
                           value="<?= escapar($busqueda) ?>">

                </div>


                <div class="col-12 col-md-6 col-lg-3">

                    <label for="aerolinea" class="form-label">
                        Aerolínea
                    </label>

                    <select id="aerolinea"
                            name="aerolinea"
                            class="form-select">

                        <option value="0">
                            Todas
                        </option>

                        <?php while ($a = $listaAerolineas->fetch_assoc()): ?>

                            <option
                                value="<?= (int) $a['codAerolinea'] ?>"
                                <?= $aerolinea === (int) $a['codAerolinea']
                                    ? 'selected' : '' ?>>

                                <?= escapar($a['nombreAerolinea']) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <div class="col-12 col-md-6 col-lg-2">

                    <label for="desde" class="form-label">
                        Fecha de reserva desde
                    </label>

                    <input type="date"
                           id="desde"
                           name="desde"
                           class="form-control"
                           value="<?= escapar($desde) ?>">

                </div>


                <div class="col-12 col-md-6 col-lg-2">

                    <label for="hasta" class="form-label">
                        Fecha de reserva hasta
                    </label>

                    <input type="date"
                           id="hasta"
                           name="hasta"
                           class="form-control"
                           value="<?= escapar($hasta) ?>">

                </div>


                <div class="col-12 col-lg-2 d-flex flex-wrap gap-2">

                    <button type="submit"
                            class="btn btn-primary">

                        Filtrar

                    </button>

                    <a href="ventas.php"
                       class="btn btn-outline-secondary">

                        Limpiar

                    </a>

                </div>

            </form>

        </section>


        <!-- RESUMEN -->

        <section class="row g-3 my-3"
                 aria-label="Resumen de ventas">

            <div class="col-12 col-md-6">

                <div class="card h-100">

                    <div class="card-body">

                        <h2 class="h6">
                            Reservas confirmadas
                        </h2>

                        <p class="fs-3 fw-bold mb-0">

                            <?= $cantidad ?>

                        </p>

                    </div>

                </div>

            </div>


            <div class="col-12 col-md-6">

                <div class="card h-100">

                    <div class="card-body">

                        <h2 class="h6">
                            Importe total vendido
                        </h2>

                        <p class="fs-3 fw-bold mb-0 text-break">

                            $<?= number_format(
                                $totalVentas,
                                2,
                                ',',
                                '.'
                            ) ?>

                        </p>

                    </div>

                </div>

            </div>

        </section>


        <!-- TABLA EN PANTALLA -->

        <section class="tabla-contenedor tabla-tarjetas reporte-tabla reporte-tabla-pantalla">

            <div class="table-responsive">

                <table class="table table-striped align-middle">

                    <thead>

                        <tr>

                            <th scope="col">Reserva</th>
                            <th scope="col">Fecha de reserva</th>
                            <th scope="col">Usuario</th>
                            <th scope="col">Aerolínea</th>
                            <th scope="col">Vuelo</th>
                            <th scope="col">Pasajeros</th>
                            <th scope="col">Importe</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($ventas)): ?>

                            <tr>

                                <td colspan="7"
                                    class="text-center py-4">

                                    No se encontraron ventas confirmadas.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($ventas as $venta): ?>

                                <tr>

                                    <td data-label="Reserva">

                                        <?= (int) $venta['codReserva'] ?>

                                    </td>

                                    <td data-label="Fecha de reserva">

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime($venta['fechaReserva'])
                                        ) ?>

                                    </td>

                                    <td data-label="Usuario"
                                        class="text-break">

                                        <?= escapar($venta['nombreUsuario']) ?>

                                    </td>

                                    <td data-label="Aerolínea"
                                        class="text-break">

                                        <?= escapar($venta['nombreAerolinea']) ?>

                                    </td>

                                    <td data-label="Vuelo"
                                        class="text-break">

                                        <?= (int) $venta['codVuelo'] ?>

                                        <br>

                                        <?= escapar($venta['origenVuelo']) ?>

                                        →

                                        <?= escapar($venta['destinoVuelo']) ?>

                                    </td>

                                    <td data-label="Pasajeros">

                                        <?= (int) $venta['cantidadPasajerosReserva'] ?>

                                    </td>

                                    <td data-label="Importe">

                                        $<?= number_format(
                                            (float) $venta['precioFinalReserva'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- PAGINACIÓN COMPARTIDA -->

        <?php include __DIR__ . '/../../php/paginacionVista.php'; ?>


        <!-- REPORTE COMPLETO PARA IMPRESIÓN -->

        <section class="reporte-tabla reporte-tabla-impresion">

            <div class="reporte-membrete">

                <h2>Nuvia - Sistema de Reservas de Vuelos</h2>

                <p>

                    <strong>Reporte:</strong>
                    Ventas confirmadas

                </p>

                <p>

                    <strong>Fecha de emisión:</strong>
                    <?= date('d/m/Y H:i') ?> hs

                </p>

                <p>

                    <strong>Emitido por:</strong>
                    Administrador

                </p>

                <p>

                    <strong>Reservas confirmadas:</strong>
                    <?= $cantidad ?>

                </p>

                <p>

                    <strong>Importe total vendido:</strong>

                    $<?= number_format(
                        $totalVentas,
                        2,
                        ',',
                        '.'
                    ) ?>

                </p>

            </div>


            <table class="table table-bordered align-middle">

                <thead>

                    <tr>

                        <th>Reserva</th>
                        <th>Fecha de reserva</th>
                        <th>Usuario</th>
                        <th>Aerolínea</th>
                        <th>Vuelo</th>
                        <th>Pasajeros</th>
                        <th>Importe</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($ventasImpresion)): ?>

                        <tr>

                            <td colspan="7">

                                No se encontraron ventas confirmadas.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($ventasImpresion as $venta): ?>

                            <tr>

                                <td>

                                    <?= (int) $venta['codReserva'] ?>

                                </td>

                                <td>

                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime($venta['fechaReserva'])
                                    ) ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($venta['nombreUsuario']) ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($venta['nombreAerolinea']) ?>

                                </td>

                                <td class="text-break">

                                    <?= (int) $venta['codVuelo'] ?>

                                    <br>

                                    <?= escapar($venta['origenVuelo']) ?>

                                    →

                                    <?= escapar($venta['destinoVuelo']) ?>

                                </td>

                                <td>

                                    <?= (int) $venta['cantidadPasajerosReserva'] ?>

                                </td>

                                <td>

                                    $<?= number_format(
                                        (float) $venta['precioFinalReserva'],
                                        2,
                                        ',',
                                        '.'
                                    ) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= escapar(urlApp('js/bootstrap.bundle.min.js')) ?>"></script>

</body>

</html>