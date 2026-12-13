<?php
require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('usuario');

require_once __DIR__ . "/../../php/consultasVuelos.php";
require_once __DIR__ . "/../../php/consultasPromociones.php";


$codVuelo = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);


if (!$codVuelo) {

    header("Location: buscarVuelos.php");
    exit();
}


$codUsuario = (int) $_SESSION["codUsuario"];


$vuelo = obtenerVueloUsuario(
    $conexion,
    $codVuelo
);


if (!$vuelo) {

    header("Location: buscarVuelos.php");
    exit();
}


$descuento =
    (float) ($vuelo["descuentoPromocion"] ?? 0);


$precioFinal = calcularImporteReserva($vuelo["precioVuelo"], $descuento);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuvia - Detalle del vuelo</title>
    <link rel="stylesheet" href="../../css/bootstrap.min.css">
    <link rel="stylesheet" href="../../css/bootstrap-icons.css">
    <link rel="stylesheet" href="../../css/estilos.css">
</head>
<body class="nuvia-panel nuvia-navbar">
    <?php include __DIR__ . "/../../includes/navbar.php"; ?>
    <main class="contenido-admin">
        <section class="encabezado-contenido" style="display: block;">

                    <div>
                        <h1>
                            <?php
                            echo htmlspecialchars(
                                $vuelo["origenVuelo"] . " - " . $vuelo["destinoVuelo"]
                            );
                            ?>
                        </h1>

                        <p>
                            <?php
                            echo htmlspecialchars(
                                $vuelo["nombreAerolinea"]
                            );
                            ?>
                        </p>
                    </div>

                    <a
                        class="btn btn-secondary"
                        href="buscarVuelos.php"
                        style="min-width: 110px; white-space: nowrap; margin-top: 10px;"
                    >
                        <i class="bi bi-arrow-left"></i>
                        Volver
                    </a>

                </section>
                <section
            class="card border-0 shadow-sm mx-auto"
            style="max-width: 850px;"
        >
            <div class="card-body p-4 p-md-5">

                <h3 class="mb-4">
                    Información del viaje
                </h3>

                <div class="row g-4">

                    <div class="col-md-6">
                        <strong>Desde</strong>
                        <p>
                            <?php
                            echo htmlspecialchars(
                                $vuelo["origenVuelo"]
                            );
                            ?>
                        </p>
                    </div>

                    <div class="col-md-6">
                        <strong>Hasta</strong>
                        <p>
                            <?php
                            echo htmlspecialchars(
                                $vuelo["destinoVuelo"]
                            );
                            ?>
                        </p>
                    </div>

                    <div class="col-md-6">
                        <strong>Fecha de salida</strong>
                        <p>
                            <?php
                            echo date(
                                "d/m/Y",
                                strtotime($vuelo["fechaSalidaVuelo"])
                            );
                            ?>
                        </p>
                    </div>

                    <div class="col-md-6">
                        <strong>Hora de salida</strong>
                        <p>
                            <?php
                            echo htmlspecialchars(
                                substr($vuelo["horaSalidaVuelo"], 0, 5)
                            );
                            ?>
                        </p>
                    </div>

                    <div class="col-md-6">
                        <strong>Aerolínea</strong>
                        <p>
                            <?php
                            echo htmlspecialchars(
                                $vuelo["nombreAerolinea"]
                            );
                            ?>
                        </p>
                    </div>

                    <div class="col-md-6">
                        <strong>Precio por pasajero</strong>

                         <p class="fw-bold">
                             $
                            <?php
                            echo number_format(
                                (float) $vuelo["precioVuelo"],
                                 0,
                                ",",
                                "."
                            );
                            ?>
                        </p>
                    </div>


                    <div class="col-md-6">
                        <strong>Asientos disponibles</strong>

                        <p>
                            <?php
                            echo (int) $vuelo["asientosDisponibles"];
                            ?>
                        </p>
                    </div>

                    

        

                    <div class="col-md-12">
                        <strong>Promoción</strong>

                        <?php if ($descuento > 0) { ?>

                            <p>
                                <?php
                                echo htmlspecialchars(
                                    $vuelo["descripcionPromocion"]
                                );
                                ?>
                                (<?php echo $descuento; ?>%)
                            </p>

                            <p class="fw-bold">
                                Precio promocional:
                                $
                                <?php
                                echo number_format(
                                    $precioFinal,
                                    2,
                                    ",",
                                    "."
                                );
                                ?>
                            </p>

                        <?php } else { ?>

                            <p>Sin promoción aplicada.</p>

                        <?php } ?>

                    </div>

                    <div class="col-12 mt-4">

                    <a
                        href="../../vueloElegido.php?codVuelo=<?php echo (int) $vuelo["codVuelo"]; ?>"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-airplane"></i>
                        Reservar vuelo
                    </a>

                </div>

                </div>

            </div>
        </section>
    </main>

    <?php include __DIR__ . "/../../includes/footer.php"; ?>

    <script src="../../js/bootstrap.bundle.min.js"></script>
</body>
</html>
