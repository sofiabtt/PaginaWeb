<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasVuelos.php";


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


// OBTENER VUELO

$codVuelo = obtenerCodVuelo();

$vuelo = obtenerVuelo(
    $conexion,
    $codVuelo,
    $codAerolinea
);


// DETERMINAR PÁGINA DE REGRESO

$origen = $_GET["origen"] ?? "";

$paginaVolver = $origen === "inactivas"
    ? "vuelosInactivos.php"
    : "gestionVuelos.php";


// ESTADOS DEL VUELO

$estadosVuelo = [

    "disponible" => [
        "bg-success",
        "Disponible"
    ],

    "agotado" => [
        "bg-warning text-dark",
        "Agotado"
    ],

    "finalizado" => [
        "bg-primary",
        "Finalizado"
    ],

    "baja" => [
        "bg-danger",
        "Dado de baja"
    ],

    "no_disponible" => [
        "bg-secondary",
        "No disponible"
    ]

];

if ($vuelo) {

    $estado = $estadosVuelo[$vuelo["estadoVuelo"]]
        ?? ["bg-secondary", "No disponible"];

}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Información del vuelo</title>

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">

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

                <h1>Información del vuelo</h1>

            </div>

        </section>


        <!-- INFORMACIÓN -->

        <section class="tabla-contenedor tarjeta-detalle-vuelo">

            <?php if ($vuelo) { ?>

                <div class="p-4">

                    <h2 class="mb-4">

                        Vuelo <?= (int) $vuelo["codVuelo"] ?>

                    </h2>


                    <!-- ESTADO -->

                    <p>

                        <strong>Estado:</strong>

                        <span class="badge <?= htmlspecialchars($estado[0]) ?>">

                            <?= htmlspecialchars($estado[1]) ?>

                        </span>

                    </p>


                    <!-- FECHA DE BAJA -->

                    <?php if (
                        (int) $vuelo["activoVuelo"] === 0
                        && !empty($vuelo["fechaEliminacion"])
                    ) { ?>

                        <p>

                            <strong>Fecha de baja:</strong>

                            <?= date(
                                "d/m/Y H:i",
                                strtotime($vuelo["fechaEliminacion"])
                            ) ?>

                        </p>

                    <?php } ?>


                    <!-- CÓDIGO -->

                    <p>

                        <strong>Código del vuelo:</strong>

                        <?= (int) $vuelo["codVuelo"] ?>

                    </p>


                    <!-- ORIGEN -->

                    <p class="text-break">

                        <strong>Origen:</strong>

                        <?= htmlspecialchars(
                            $vuelo["origenVuelo"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </p>


                    <!-- DESTINO -->

                    <p class="text-break">

                        <strong>Destino:</strong>

                        <?= htmlspecialchars(
                            $vuelo["destinoVuelo"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </p>


                    <!-- FECHA DE SALIDA -->

                    <p>

                        <strong>Fecha de salida:</strong>

                        <?= date(
                            "d/m/Y",
                            strtotime($vuelo["fechaSalidaVuelo"])
                        ) ?>

                    </p>


                    <!-- HORA DE SALIDA -->

                    <p>

                        <strong>Hora de salida:</strong>

                        <?= htmlspecialchars(
                            substr($vuelo["horaSalidaVuelo"], 0, 5),
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </p>


                    <!-- PRECIO -->

                    <p>

                        <strong>Precio:</strong>

                        $<?= number_format(
                            $vuelo["precioVuelo"],
                            0,
                            ",",
                            "."
                        ) ?>

                    </p>


                    <!-- ASIENTOS -->

                    <p>

                        <strong>Asientos disponibles:</strong>

                        <?= (int) $vuelo["asientosDisponibles"] ?>

                    </p>


                    <!-- VOLVER -->

                    <div class="mt-4">

                        <a href="<?= htmlspecialchars($paginaVolver) ?>"
                           class="btn btn-secondary">

                            <i class="bi bi-arrow-left"></i>

                            Volver

                        </a>

                    </div>

                </div>

            <?php } else { ?>

                <div class="alert alert-danger m-4">

                    No se encontró el vuelo o no pertenece
                    a tu aerolínea.

                </div>

                <div class="m-4">

                    <a href="<?= htmlspecialchars($paginaVolver) ?>"
                       class="btn btn-secondary">

                        <i class="bi bi-arrow-left"></i>

                        Volver

                    </a>

                </div>

            <?php } ?>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>