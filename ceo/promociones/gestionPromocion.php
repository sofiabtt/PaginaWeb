<?php
require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('ceo');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasCeos.php';
require_once __DIR__ . '/../../php/consultasAerolineas.php';
require_once __DIR__ . '/../../php/consultasPromociones.php';
require_once __DIR__ . '/../../php/paginacion.php';


verificarCeo();
$codUsuario = obtenerCodCeo();

// OBTENER SU AEROLÍNEA

$aerolinea = obtenerAerolineaPorCeo($conexion, $codUsuario);

if (!$aerolinea) {

    echo "El CEO no tiene una aerolínea asignada.";
    exit();

}

$codAerolinea = $aerolinea["codAerolinea"];

// OBTENER PROMOCIONES

$resultado = obtenerPromocionesPorAerolinea($conexion, $codAerolinea);

$totalPromociones = $resultado->num_rows;

// CONFIGURAR PAGINACIÓN

$paginacion = configurarPaginacion($totalPromociones, 10);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];
$offset = $paginacion["offset"];
$porPagina = $paginacion["porPagina"];

// OBTENER PROMOCIONES DE LA PÁGINA ACTUAL

$promociones = $resultado->fetch_all(MYSQLI_ASSOC);

$promocionesPagina = array_slice($promociones, $offset, $porPagina);
?>

<!DOCTYPE html>

<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>
    <link rel="icon" href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8')?>" type="image/png">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8')?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8')?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8')?>">
   
</head>


<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?> 

    <main class="contenido-admin">

        <section class="bienvenida-admin">
            <div class="encabezado-contenido">
                <div>
                    <h1> Gestión de promociones</h1>
                    <p>
                        Administra las promociones
                        de tu aerolínea.
                    </p>
                </div>

                <div>
                    <a href="crearPromocion.php" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i>
                        Crear promoción
                    </a>
                </div>
                        </div>
        </section>

        <!-- MENSAJES DE CONFIRMACIÓN -->

        <?php if (isset($_GET["mensaje"])) { ?>

            <?php if ($_GET["mensaje"] === "creada") { ?>

                <div class="alert alert-success" role="alert">
                    La promoción se creó correctamente y está pendiente de aprobación.
                </div>

            <?php } elseif ($_GET["mensaje"] === "modificada") { ?>

                <div class="alert alert-success" role="alert">
                    La promoción se modificó correctamente.
                </div>

            <?php } elseif ($_GET["mensaje"] === "eliminada") { ?>

                <div class="alert alert-success" role="alert">
                    La promoción se eliminó correctamente.
                </div>

            <?php } ?>

        <?php } ?>

        <section class="actividad-admin">
            <div class="tabla-contenedor tabla-tarjetas tabla-cinco-columnas">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th> Código </th>
                                <th> Descripción </th>
                                <th> Descuento </th>
                                <th> Estado </th>
                                <th> Acciones </th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($totalPromociones > 0) { ?>

                            <?php foreach ($promocionesPagina as $promocion) { ?>

                                <tr>
                                    <td data-label="Código">
                                        <?php
                                        echo $promocion["codPromocion"];
                                        ?>
                                    </td>

                                    <td data-label="Descripción">
                                        <?php
                                        echo htmlspecialchars(
                                            $promocion["descripcionPromocion"]
                                        );
                                        ?>
                                    </td>

                                    <td data-label="Descuento">

                                        <?php
                                        echo $promocion["descuentoPromocion"];
                                        ?>%

                                    </td>

                                    <td data-label="Estado">
                                        <?php

                                        if (
                                            $promocion["estadoPromocion"]
                                            == "Pendiente"
                                        ) {

                                        ?>
                                            <span
                                                class="badge bg-warning text-dark"
                                            >
                                                Pendiente
                                            </span>
                                        <?php

                                        } elseif (
                                            $promocion["estadoPromocion"]
                                            == "Aprobada"
                                        ) {

                                        ?>
                                            <span
                                                class="badge bg-success"
                                            >
                                                Aprobada
                                            </span>
                                        <?php
                                        } else {
                                        ?>
                                            <span
                                                class="badge bg-danger"
                                            >
                                                <?php
                                                echo htmlspecialchars(
                                                    $promocion["estadoPromocion"]
                                                );
                                                ?>
                                            </span>
                                        <?php
                                        }
                                        ?>
                                    </td>

                                    <td class="acciones-tabla" data-label="Acciones">

                                        <a
                                            href="modificarPromocion.php?id=<?php echo $promocion["codPromocion"]; ?>"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Modificar promoción"
                                        >
                                            <i class="bi bi-pencil"></i>
                                            Modificar
                                        </a>

                                        <a
                                            href="eliminarPromocion.php?id=<?php echo $promocion["codPromocion"]; ?>"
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
                                <td
                                    colspan="5"
                                    class="text-center py-4"
                                >
                                    <i
                                        class="bi bi-percent"
                                        style="font-size: 30px;"
                                    ></i>

                                    <p>
                                        No hay promociones registradas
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