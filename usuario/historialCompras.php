<?php
require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../includes/verificarRol.php';
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../php/consultasReservas.php";

$codUsuario = (int) $_SESSION["codUsuario"];


// CONFIGURAR PAGINACIÓN

$comprasPorPagina = 10;

$pagina = max(1, (int) ($_GET["pagina"] ?? 1));


// CONTAR VIAJES CONFIRMADOS

$totalCompras = contarHistorialCompras(
    $conexion,
    $codUsuario
);

$totalPaginas = max(
    1,
    (int) ceil($totalCompras / $comprasPorPagina)
);


// VALIDAR PÁGINA

$pagina = min($pagina, $totalPaginas);

$offset = ($pagina - 1) * $comprasPorPagina;


// OBTENER VIAJES DE LA PÁGINA ACTUAL

$resultado = obtenerHistorialCompras(
    $conexion,
    $codUsuario,
    $comprasPorPagina,
    $offset
);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Mis viajes</title>

    <link rel="icon" type="image/png" href="../imagenes/logo.png">

    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <link rel="stylesheet" href="../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261209">

</head>

<body class="nuvia-panel nuvia-navbar nuvia-historial">

    <?php include __DIR__ . "/../includes/navbar.php"; ?>


    <main class="contenido-admin">


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Mis viajes</h1>

                <p>
                    Consultá tus vuelos confirmados y accedé a los detalles de cada reserva.
                </p>

            </div>

        </section>


        <!-- MENSAJE DE COMPRA EXITOSA -->

        <?php if (($_GET["confirmada"] ?? "") === "1") { ?>

            <div class="alert alert-success" role="status">

                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>

                ¡Pago realizado con éxito! Tu reserva está confirmada.

                Ya podés consultar los detalles de tu viaje.

            </div>

        <?php } ?>


        <!-- TABLA DE VIAJES CONFIRMADOS -->

        <section class="tabla-contenedor tabla-tarjetas tabla-historial">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>Reserva</th>

                        <th>Aerolínea</th>

                        <th>Vuelo</th>

                        <th>Salida</th>

                        <th>Importe</th>

                        <th>Estado</th>

                        <th>Acciones</th>

                    </tr>

                </thead>


                <tbody>


                    <?php if ($resultado->num_rows === 0) { ?>

                        <tr class="historial-vacio">

                            <td
                                colspan="7"
                                class="text-center text-muted py-4"
                            >

                                Todavía no tenés viajes confirmados.

                                <br>

                                Si tenés una reserva sin pagar, podés consultarla en

                                <a href="reservas/gestionReservas.php">

                                    Reservas pendientes

                                </a>.

                            </td>

                        </tr>

                    <?php } ?>


                    <?php while ($compra = $resultado->fetch_assoc()) { ?>

                        <tr class="fila-historial">


                            <!-- CÓDIGO DE RESERVA -->

                            <td data-label="Reserva">

                                <?php echo (int) $compra["codReserva"]; ?>

                            </td>


                            <!-- AEROLÍNEA -->

                            <td data-label="Aerolínea">

                                <?php echo htmlspecialchars(
                                    $compra["nombreAerolinea"]
                                ); ?>

                            </td>


                            <!-- VUELO -->

                            <td data-label="Vuelo">

                                <?php echo htmlspecialchars(
                                    $compra["origenVuelo"]
                                    . " - "
                                    . $compra["destinoVuelo"]
                                ); ?>

                            </td>


                            <!-- FECHA DE SALIDA -->

                            <td data-label="Salida">

                                <?php echo date(
                                    "d/m/Y",
                                    strtotime($compra["fechaSalidaVuelo"])
                                ); ?>

                            </td>


                            <!-- IMPORTE -->

                            <td data-label="Importe">

                                $<?php echo number_format(
                                    (float) $compra["precioFinalReserva"],
                                    2,
                                    ",",
                                    "."
                                ); ?>

                            </td>


                            <!-- ESTADO -->

                            <td data-label="Estado">

                                <span class="badge bg-success">

                                    Confirmada

                                </span>

                            </td>


                            <!-- ACCIONES -->

                            <td data-label="Acciones">

                                <a
                                    class="btn btn-sm btn-outline-secondary"
                                    href="reservas/detalleReserva.php?id=<?= (int) $compra["codReserva"] ?>"
                                >

                                    <i class="bi bi-eye" aria-hidden="true"></i>

                                    Ver detalle

                                </a>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </section>


        <!-- PAGINACIÓN -->

        <?php

            $parametroPaginacion = "pagina";

            $anclaPaginacion = "";

            include __DIR__ . "/../php/paginacionVista.php";

        ?>

    </main>


    <script src="../js/bootstrap.bundle.min.js"></script>


    <?php include __DIR__ . "/../includes/footer.php"; ?>

</body>

</html>