<?php

require_once __DIR__ . '/../../php/validaciones.php';
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasVuelos.php';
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


function datosEstadoVuelo($estado)
{
    return match ($estado) {

        'disponible' => [
            'texto' => 'Disponible',
            'clase' => 'bg-success'
        ],

        'agotado' => [
            'texto' => 'Agotado',
            'clase' => 'bg-warning text-dark'
        ],

        'finalizado' => [
            'texto' => 'Finalizado',
            'clase' => 'bg-primary'
        ],

        'baja' => [
            'texto' => 'Dado de baja',
            'clase' => 'bg-secondary'
        ],

        'no_disponible' => [
            'texto' => 'No disponible',
            'clase' => 'bg-danger'
        ],

        default => [
            'texto' => 'Desconocido',
            'clase' => 'bg-secondary'
        ]

    };
}


function formatearFechaVuelo($fecha)
{
    $fechaConvertida = DateTime::createFromFormat(
        '!Y-m-d',
        $fecha
    );

    return $fechaConvertida
        ? $fechaConvertida->format('d/m/Y')
        : $fecha;
}


// FILTROS

$busqueda = trim($_GET['busqueda'] ?? '');

$aerolinea = (int) ($_GET['aerolinea'] ?? 0);

$estado = $_GET['estadoVuelo'] ?? '';


// LISTADO DE AEROLÍNEAS

$listaAerolineas = $conexion->query("
    SELECT
        codAerolinea,
        nombreAerolinea

    FROM aerolineas

    ORDER BY nombreAerolinea
");


// CONDICIONES

$condiciones = [];

$tipos = '';

$parametros = [];

$expresionEstado = expresionEstadoVuelo();


if ($busqueda !== '') {

    $condiciones[] = "(
        v.origenVuelo LIKE ?
        OR v.destinoVuelo LIKE ?
        OR CAST(v.codVuelo AS CHAR) LIKE ?
    )";

    $tipos .= 'sss';

    $texto = '%' . $busqueda . '%';

    $parametros[] = $texto;
    $parametros[] = $texto;
    $parametros[] = $texto;

}


if ($aerolinea > 0) {

    $condiciones[] = "a.codAerolinea = ?";

    $tipos .= 'i';

    $parametros[] = $aerolinea;

}


if ($estado !== '') {

    $condiciones[] = "($expresionEstado) = ?";

    $tipos .= 's';

    $parametros[] = $estado;

}


$where = empty($condiciones)
    ? ''
    : 'WHERE ' . implode(' AND ', $condiciones);


$from = "
    FROM vuelos v

    INNER JOIN aerolineas a
        ON v.codAerolinea = a.codAerolinea
";


// CANTIDAD DE VUELOS

$sqlCantidad = "
    SELECT COUNT(*) AS cantidad

    $from

    $where
";


$stmtCantidad = ejecutarConsultaReporte(
    $conexion,
    $sqlCantidad,
    $tipos,
    $parametros
);


$cantidad = (int) $stmtCantidad
    ->get_result()
    ->fetch_assoc()['cantidad'];

$stmtCantidad->close();


// PAGINACIÓN COMPARTIDA

$paginacion = configurarPaginacion($cantidad, 10);

$pagina = $paginacion["pagina"];
$porPagina = $paginacion["porPagina"];
$totalPaginas = $paginacion["totalPaginas"];
$inicio = $paginacion["offset"];


// CONSULTA BASE

$sqlBase = "
    SELECT
        v.codVuelo,
        v.origenVuelo,
        v.destinoVuelo,
        v.fechaSalidaVuelo,
        v.horaSalidaVuelo,
        v.precioVuelo,
        v.asientosDisponibles,
        v.activoVuelo,
        a.nombreAerolinea,
        a.activoAerolinea,

        $expresionEstado AS estadoVuelo

    $from

    $where

    ORDER BY
        v.fechaSalidaVuelo DESC,
        v.horaSalidaVuelo DESC,
        v.codVuelo DESC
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


$vuelos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


// CONSULTA COMPLETA PARA IMPRESIÓN

$stmtImpresion = ejecutarConsultaReporte(
    $conexion,
    $sqlBase,
    $tipos,
    $parametros
);


$vuelosImpresion = $stmtImpresion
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

    <title>Nuvia - Reporte de Vuelos</title>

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

                <h1>Reporte de Vuelos</h1>

                <p class="reporte-descripcion">

                    Consultá los vuelos registrados en Nuvia.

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
                  action="vuelos.php"
                  class="row g-3 align-items-end">

                <div class="col-12 col-md-6 col-lg-4">

                    <label for="busqueda" class="form-label">
                        Buscar vuelo
                    </label>

                    <input type="search"
                           maxlength="200"
                           id="busqueda"
                           name="busqueda"
                           class="form-control"
                           placeholder="Origen, destino o código"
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


                <div class="col-12 col-md-6 col-lg-3">

                    <label for="estadoVuelo" class="form-label">
                        Estado
                    </label>

                    <select id="estadoVuelo"
                            name="estadoVuelo"
                            class="form-select">

                        <option value=""
                            <?= $estado === '' ? 'selected' : '' ?>>
                            Todos
                        </option>

                        <option value="disponible"
                            <?= $estado === 'disponible' ? 'selected' : '' ?>>
                            Disponibles
                        </option>

                        <option value="agotado"
                            <?= $estado === 'agotado' ? 'selected' : '' ?>>
                            Agotados
                        </option>

                        <option value="finalizado"
                            <?= $estado === 'finalizado' ? 'selected' : '' ?>>
                            Finalizados
                        </option>

                        <option value="baja"
                            <?= $estado === 'baja' ? 'selected' : '' ?>>
                            Dados de baja
                        </option>

                        <option value="no_disponible"
                            <?= $estado === 'no_disponible' ? 'selected' : '' ?>>
                            No disponibles
                        </option>

                    </select>

                </div>


                <div class="col-12 col-lg-2 d-flex flex-wrap gap-2">

                    <button type="submit"
                            class="btn btn-primary">

                        Filtrar

                    </button>

                    <a href="vuelos.php"
                       class="btn btn-outline-secondary">

                        Limpiar

                    </a>

                </div>

            </form>

        </section>


        <!-- TOTAL -->

        <section class="my-4">

            <div class="card">

                <div class="card-body">

                    <h2 class="h6">
                        Vuelos encontrados
                    </h2>

                    <p class="fs-3 fw-bold mb-0">

                        <?= $cantidad ?>

                    </p>

                </div>

            </div>

        </section>


        <!-- TABLA EN PANTALLA -->

        <section class="tabla-contenedor tabla-tarjetas reporte-tabla reporte-tabla-pantalla">

            <div class="table-responsive">

                <table class="table table-striped align-middle">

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

                        <?php if (empty($vuelos)): ?>

                            <tr>

                                <td colspan="9"
                                    class="text-center py-4">

                                    No se encontraron vuelos.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($vuelos as $vuelo): ?>

                                <?php

                                $datosEstado = datosEstadoVuelo(
                                    $vuelo['estadoVuelo']
                                );

                                ?>

                                <tr>

                                    <td data-label="Código">

                                        <?= (int) $vuelo['codVuelo'] ?>

                                    </td>

                                    <td data-label="Aerolínea"
                                        class="text-break">

                                        <?= escapar($vuelo['nombreAerolinea']) ?>

                                    </td>

                                    <td data-label="Origen"
                                        class="text-break">

                                        <?= escapar($vuelo['origenVuelo']) ?>

                                    </td>

                                    <td data-label="Destino"
                                        class="text-break">

                                        <?= escapar($vuelo['destinoVuelo']) ?>

                                    </td>

                                    <td data-label="Fecha">

                                        <?= escapar(
                                            formatearFechaVuelo(
                                                $vuelo['fechaSalidaVuelo']
                                            )
                                        ) ?>

                                    </td>

                                    <td data-label="Hora">

                                        <?= escapar(
                                            substr(
                                                $vuelo['horaSalidaVuelo'],
                                                0,
                                                5
                                            )
                                        ) ?>

                                    </td>

                                    <td data-label="Precio">

                                        $<?= number_format(
                                            (float) $vuelo['precioVuelo'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                    </td>

                                    <td data-label="Asientos">

                                        <?= (int) $vuelo['asientosDisponibles'] ?>

                                    </td>

                                    <td data-label="Estado">

                                        <span class="badge <?= escapar($datosEstado['clase']) ?>">

                                            <?= escapar($datosEstado['texto']) ?>

                                        </span>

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
                    Vuelos registrados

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

                    <strong>Total de vuelos:</strong>
                    <?= $cantidad ?>

                </p>

            </div>


            <table class="table table-bordered align-middle">

                <thead>

                    <tr>

                        <th>Código</th>
                        <th>Aerolínea</th>
                        <th>Origen</th>
                        <th>Destino</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Precio</th>
                        <th>Asientos</th>
                        <th>Estado</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($vuelosImpresion)): ?>

                        <tr>

                            <td colspan="9">

                                No se encontraron vuelos.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($vuelosImpresion as $vuelo): ?>

                            <?php

                            $datosEstado = datosEstadoVuelo(
                                $vuelo['estadoVuelo']
                            );

                            ?>

                            <tr>

                                <td>

                                    <?= (int) $vuelo['codVuelo'] ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($vuelo['nombreAerolinea']) ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($vuelo['origenVuelo']) ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($vuelo['destinoVuelo']) ?>

                                </td>

                                <td>

                                    <?= escapar(
                                        formatearFechaVuelo(
                                            $vuelo['fechaSalidaVuelo']
                                        )
                                    ) ?>

                                </td>

                                <td>

                                    <?= escapar(
                                        substr(
                                            $vuelo['horaSalidaVuelo'],
                                            0,
                                            5
                                        )
                                    ) ?>

                                </td>

                                <td>

                                    $<?= number_format(
                                        (float) $vuelo['precioVuelo'],
                                        2,
                                        ',',
                                        '.'
                                    ) ?>

                                </td>

                                <td>

                                    <?= (int) $vuelo['asientosDisponibles'] ?>

                                </td>

                                <td>

                                    <?= escapar($datosEstado['texto']) ?>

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