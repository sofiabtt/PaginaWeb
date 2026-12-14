<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasPromociones.php";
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


// CONTAR PROMOCIONES POR ESTADO

$estadosPromociones = contarEstadosPromocionesPorAerolinea(
    $conexion,
    $codAerolinea
);

$totalPromociones = $estadosPromociones["total"];

$pendientes = $estadosPromociones["pendientes"];

$aprobadas = $estadosPromociones["aprobadas"];

$rechazadas = $estadosPromociones["rechazadas"];


// CONFIGURAR PAGINACIÓN

$paginacion = configurarPaginacion(
    $totalPromociones,
    10
);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];
$offset = $paginacion["offset"];
$porPagina = $paginacion["porPagina"];


// OBTENER PROMOCIONES DE LA PÁGINA ACTUAL

$resultado = obtenerPromocionesPorAerolineaPaginadas(
    $conexion,
    $codAerolinea,
    $porPagina,
    $offset
);


// MENSAJES DE CONFIRMACIÓN

$mensaje = $_GET["mensaje"] ?? "";

$mensajesPromociones = [

    "creada" => [
        "success",
        "La promoción se creó correctamente y está pendiente de aprobación."
    ],

    "modificada" => [
        "success",
        "La promoción se modificó correctamente y está pendiente de aprobación."
    ],

    "eliminada" => [
        "success",
        "La promoción se eliminó correctamente."
    ],

    "promocionInvalida" => [
        "danger",
        "La promoción no existe o no pertenece a tu aerolínea."
    ],

    "errorEliminar" => [
        "danger",
        "No se pudo eliminar la promoción."
    ]

];

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Gestión de promociones</title>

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

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <div class="encabezado-contenido">

                <div>

                    <h1>Gestión de promociones</h1>

                    <p>
                        Administra las promociones
                        de tu aerolínea.
                    </p>

                </div>

                <div>

                    <a href="crearPromocion.php"
                       class="btn btn-primary">

                        <i class="bi bi-plus-lg"></i>

                        Crear promoción

                    </a>

                </div>

            </div>

        </section>


        <!-- MENSAJES DE CONFIRMACIÓN -->

        <?php if (isset($mensajesPromociones[$mensaje])) { ?>

            <div
                class="alert alert-<?= $mensajesPromociones[$mensaje][0] ?>"
                role="alert"
            >

                <?= htmlspecialchars(
                    $mensajesPromociones[$mensaje][1],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </div>

        <?php } ?>


        <!-- CONTADORES -->

        <div class="d-flex flex-wrap gap-4 mb-3 text-black">

            <div>

                <strong>Total:</strong>

                <?= $totalPromociones ?>

            </div>

            <div>

                <strong>Pendientes:</strong>

                <?= $pendientes ?>

            </div>

            <div>

                <strong>Aprobadas:</strong>

                <?= $aprobadas ?>

            </div>

            <div>

                <strong>Rechazadas:</strong>

                <?= $rechazadas ?>

            </div>

        </div>


        <!-- TABLA -->

        <section class="actividad-admin">

            <div class="tabla-contenedor tabla-tarjetas tabla-cinco-columnas">

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>

                            <tr>

                                <th>Código</th>

                                <th>Descripción</th>

                                <th>Descuento</th>

                                <th>Estado</th>

                                <th>Acciones</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php if ($resultado->num_rows > 0) { ?>

                                <?php while ($promocion = $resultado->fetch_assoc()) { ?>

                                    <tr>

                                        <!-- CÓDIGO -->

                                        <td data-label="Código">

                                            <?= (int) $promocion["codPromocion"] ?>

                                        </td>


                                        <!-- DESCRIPCIÓN -->

                                        <td data-label="Descripción"
                                            class="text-break">

                                            <?= htmlspecialchars(
                                                $promocion["descripcionPromocion"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </td>


                                        <!-- DESCUENTO -->

                                        <td data-label="Descuento">

                                            <?= (int) $promocion["descuentoPromocion"] ?>%

                                        </td>


                                        <!-- ESTADO -->

                                        <td data-label="Estado">

                                            <?php if ($promocion["estadoPromocion"] === "Pendiente") { ?>

                                                <span class="badge bg-warning text-dark">

                                                    Pendiente

                                                </span>

                                            <?php } elseif ($promocion["estadoPromocion"] === "Aprobada") { ?>

                                                <span class="badge bg-success">

                                                    Aprobada

                                                </span>

                                            <?php } elseif ($promocion["estadoPromocion"] === "Rechazada") { ?>

                                                <span class="badge bg-danger">

                                                    Rechazada

                                                </span>

                                            <?php } else { ?>

                                                <span class="badge bg-secondary">

                                                    <?= htmlspecialchars(
                                                        $promocion["estadoPromocion"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>

                                                </span>

                                            <?php } ?>

                                        </td>


                                        <!-- ACCIONES -->

                                        <td class="acciones-tabla"
                                            data-label="Acciones">

                                            <a
                                                href="modificarPromocion.php?id=<?= (int) $promocion["codPromocion"] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Modificar promoción"
                                            >

                                                <i class="bi bi-pencil"></i>

                                                Modificar

                                            </a>


                                            <a
                                                href="eliminarPromocion.php?id=<?= (int) $promocion["codPromocion"] ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Eliminar promoción"
                                            >

                                                <i class="bi bi-trash"></i>

                                                Eliminar

                                            </a>

                                        </td>

                                    </tr>

                                <?php } ?>


                            <?php } else { ?>

                                <tr>

                                    <td colspan="5"
                                        class="text-center py-4">

                                        <i class="bi bi-percent"
                                           style="font-size: 30px;">
                                        </i>

                                        <p class="mb-0">

                                            No hay promociones registradas
                                            para tu aerolínea.

                                        </p>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- PAGINACIÓN -->

            <?php include __DIR__ . "/../../php/paginacionVista.php"; ?>


        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>

<?php

$resultado->free();

$conexion->close();

?>