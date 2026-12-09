<?php

require_once __DIR__ . '/../includes/verificarRol.php';
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../php/consultasReservas.php";

$codUsuario = (int) $_SESSION["codUsuario"];

// CONFIGURAR PAGINACIÓN

$comprasPorPagina = 10;

$pagina = max(1, (int) ($_GET["pagina"] ?? 1));

// CONTAR COMPRAS

$totalCompras = contarHistorialCompras($conexion, $codUsuario);

$totalPaginas = max(
    1,
    (int) ceil($totalCompras / $comprasPorPagina)
);

// VALIDAR PÁGINA

$pagina = min($pagina, $totalPaginas);

$offset = ($pagina - 1) * $comprasPorPagina;

// OBTENER COMPRAS DE LA PÁGINA ACTUAL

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

    <title>Nuvia - Historial</title>

    <link rel="icon" type="image/png" href="../imagenes/logo.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261209">

</head>

<body class="nuvia-panel nuvia-navbar nuvia-historial">

    <?php include __DIR__ . "/../includes/navbar.php"; ?>

    <main class="contenido-admin">

        <section class="encabezado-contenido">
            <div>
                <h1>Historial de compras</h1>
                <p>Reservas que fueron confirmadas.</p>
            </div>
        </section>

        <section class="tabla-contenedor tabla-tarjetas tabla-historial">

            <table class="table align-middle">

                <thead>
                    <tr>
                        <th>Reserva</th>
                        <th>Aerolínea</th>
                        <th>Vuelo</th>
                        <th>Salida</th>
                        <th>Importe</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($resultado->num_rows === 0) { ?>

                        <tr class="historial-vacio">
                            <td colspan="5" class="text-center text-muted py-4">
                                Todavía no tenés compras confirmadas.
                            </td>
                        </tr>

                    <?php } ?>

                    <?php while ($compra = $resultado->fetch_assoc()) { ?>

                        <tr class="fila-historial">

                            <td data-label="Reserva">
                                <?php echo (int) $compra["codReserva"]; ?>
                            </td>

                            <td data-label="Aerolínea">
                                <?php echo htmlspecialchars($compra["nombreAerolinea"]); ?>
                            </td>

                            <td data-label="Vuelo">
                                <?php echo htmlspecialchars(
                                    $compra["origenVuelo"] . " - " . $compra["destinoVuelo"]
                                ); ?>
                            </td>

                            <td data-label="Salida">
                                <?php echo date(
                                    "d/m/Y",
                                    strtotime($compra["fechaSalidaVuelo"])
                                ); ?>
                            </td>

                            <td data-label="Importe">
                                $<?php echo number_format(
                                    (float) $compra["precioFinalReserva"],
                                    2,
                                    ",",
                                    "."
                                ); ?>
                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </section>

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