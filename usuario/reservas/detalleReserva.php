<?php
require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";


if (!isset($_GET["id"])) {

    header("Location: gestionReservas.php");
    exit();

}


$codReserva = (int) $_GET["id"];

$codUsuario = (int) $_SESSION["codUsuario"];


$reserva = obtenerDetalleReserva(
    $conexion,
    $codReserva,
    $codUsuario
);


if (!$reserva) {

    header("Location: gestionReservas.php");
    exit();

}

?>






<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Detalle de reserva</title>

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">

    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261209">

</head>


<body class="nuvia-usuario nuvia-navbar">


<?php include __DIR__ . "/../../includes/navbar.php"; ?>


<main class="contenido-admin">


    <section class="encabezado-contenido">

        <div>

            <h1>
                Detalle de la reserva
            </h1>

            <p>
                Consultá toda la información de tu reserva.
            </p>

        </div>


        <a
            href="gestionReservas.php"
            class="btn btn-outline-secondary"
        >

            <i class="bi bi-arrow-left"></i>

            Volver

        </a>

    </section>



    <section class="detalle-reserva-card">


        <div class="detalle-reserva-encabezado">

            <div>

                <span class="detalle-reserva-label">
                    Reserva
                </span>

                <h2>
                    <?php
                    echo (int) $reserva["codReserva"];
                    ?>
                </h2>

            </div>


            <span
                class="badge <?php
                $estado = strtolower(trim($reserva["estadoReserva"]));

                if ($estado === "confirmada") {
                    echo "bg-success";
                } elseif ($estado === "cancelada") {
                    echo "bg-danger";
                } else {
                    echo "bg-warning text-dark";
                }
                ?>"
            >

                <?php

                echo htmlspecialchars(
                    ucfirst(
                        $reserva["estadoReserva"]
                    )
                );

                ?>

            </span>

        </div>



        <hr>



        <div class="detalle-reserva-grid">


            <div class="detalle-item">

                <span>Aerolínea</span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $reserva["nombreAerolinea"]
                    );

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Código de vuelo</span>

                <strong>

                    <?php

                    echo (int) $reserva["codVuelo"];

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Origen</span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $reserva["origenVuelo"]
                    );

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Destino</span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $reserva["destinoVuelo"]
                    );

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Fecha de salida</span>

                <strong>

                    <?php

                    echo date(
                        "d/m/Y",
                        strtotime(
                            $reserva["fechaSalidaVuelo"]
                        )
                    );

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Hora de salida</span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        substr($reserva["horaSalidaVuelo"], 0, 5)
                    );

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Fecha de reserva</span>

                <strong>

                    <?php

                    echo date(
                        "d/m/Y H:i",
                        strtotime(
                            $reserva["fechaReserva"]
                        )
                    );

                    ?>

                </strong>

            </div>



            <div class="detalle-item">

                <span>Precio total</span>

                <strong class="precio-detalle">

                    $

                    <?php

                    echo number_format(
                        (float)
                        $reserva["precioFinalReserva"],
                        2,
                        ",",
                        "."
                    );

                    ?>

                </strong>

            </div>


        </div>


    </section>


</main>

<?php include __DIR__ . "/../../includes/footer.php"; ?>

<script src="../../js/bootstrap.bundle.min.js"></script>


</body>

</html>


<?php


$conexion->close();

?>