<?php

require_once __DIR__ . "/../../php/controlEnvios.php";

controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";

validarEstructuraSolicitud();

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../includes/verificarRol.php';

verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";


$codUsuario = (int) $_SESSION["codUsuario"];


$desdeReserva =
    isset($_GET["desdeReserva"])
    && $_GET["desdeReserva"] === "1";

$reservaDestacada =
    isset($_GET["reserva"])
    ? (int) $_GET["reserva"]
    : 0;

$tipoViajeProceso =
    $_GET["tipoViaje"]
    ?? "soloIda";

$tramoProceso =
    $_GET["tramo"]
    ?? "";

$reservaIda =
    isset($_GET["reservaIda"])
    ? (int) $_GET["reservaIda"]
    : 0;


// OBTENER RESERVAS PENDIENTES DE PAGO

$resultado = obtenerReservasPendientes(
    $conexion,
    $codUsuario
);

$reservas = [];

while ($filaReserva = $resultado->fetch_assoc()) {

    $reservas[] = $filaReserva;
}

$cantidadReservas = count($reservas);


// VERIFICAR EL ESTADO DEL PROCESO DE IDA Y VUELTA

$idaConfirmada = false;

$vueltaConfirmada = false;

$reservaIdaProceso = null;

$reservaVueltaProceso = null;

if ($desdeReserva && $tipoViajeProceso === "idaVuelta") {

    if ($reservaIda > 0) {

        $reservaIdaProceso = obtenerDetalleReserva(
            $conexion,
            $reservaIda,
            $codUsuario
        );

        $idaConfirmada =
            $reservaIdaProceso
            && $reservaIdaProceso["estadoReserva"] === "confirmada";
    }

    if ($reservaDestacada > 0) {

        $reservaVueltaProceso = obtenerDetalleReserva(
            $conexion,
            $reservaDestacada,
            $codUsuario
        );

        $vueltaConfirmada =
            $reservaVueltaProceso
            && $reservaVueltaProceso["estadoReserva"] === "confirmada";
    }
}


$viajeIdaVueltaFinalizado =
    $tipoViajeProceso === "idaVuelta"
    && $idaConfirmada
    && $vueltaConfirmada;


// DESTACAR LAS RESERVAS DEL PROCESO ACTUAL

if ($desdeReserva && $reservaDestacada > 0) {

    usort(

        $reservas,

        function ($a, $b) use (
            $reservaDestacada,
            $reservaIda,
            $tipoViajeProceso
        ) {

            $ordenDestacadas = [];

            if (
                $tipoViajeProceso === "idaVuelta"
                && $reservaIda > 0
            ) {

                $ordenDestacadas[] = $reservaIda;
            }

            $ordenDestacadas[] = $reservaDestacada;

            $codA = (int) $a["codReserva"];

            $codB = (int) $b["codReserva"];

            $posA = array_search(
                $codA,
                $ordenDestacadas,
                true
            );

            $posB = array_search(
                $codB,
                $ordenDestacadas,
                true
            );

            $aDestacada = $posA !== false;

            $bDestacada = $posB !== false;

            if ($aDestacada && !$bDestacada) {

                return -1;
            }

            if (!$aDestacada && $bDestacada) {

                return 1;
            }

            if ($aDestacada && $bDestacada) {

                return $posA <=> $posB;
            }

            return 0;
        }
    );
}


// PAGINACIÓN

$grupos = [];
foreach ($reservas as $r) {
    $clave = $r['codReservaIda'] === null ? 's'.$r['codReserva'] : 'g'.$r['codReservaIda'];
    $grupos[$clave][] = $r;
}
foreach ($grupos as &$grupo) {
    usort($grupo, fn($a,$b) => (int)$a['codReserva'] <=> (int)$b['codReserva']);
}
unset($grupo);
$porPagina = 10;
$totalPaginas = max(1, (int)ceil(count($grupos)/$porPagina));
$pagina = max(1, min($totalPaginas, (int)($_GET['pagina'] ?? 1)));
$gruposPagina = array_slice($grupos, ($pagina-1)*$porPagina, $porPagina);
$reservasPaginadas = [];
foreach ($gruposPagina as $grupo) {
    foreach ($grupo as $indice => $r) {
        $r['primeraFila'] = $indice === 0;
        $r['ultimaFila'] = $indice === count($grupo) - 1;
        $r['filasGrupo'] = count($grupo);
        $r['totalGrupo'] = array_sum(array_column($grupo, 'precioFinalReserva'));
        $r['cancelableGrupo'] = count(array_filter($grupo, fn($t) => strtotime($t['fechaSalidaVuelo'].' '.$t['horaSalidaVuelo']) - time() >= 72*3600)) === count($grupo);
        $reservasPaginadas[] = $r;
    }
}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Reservas pendientes</title>

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">

    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261207">

    <link rel="stylesheet" href="../../css/progresoReserva.css?v=6">

    <style>
        /* Cada viaje ocupa un tbody independiente. */
        .gestion-reservas .table > tbody.grupo-reserva > tr > td {
            transition: background-color .15s ease;
        }
        .gestion-reservas .table > tbody.grupo-ida-vuelta:hover > tr > td,
        .gestion-reservas .table > tbody.grupo-ida-vuelta:focus-within > tr > td {
            --bs-table-accent-bg: #f5eee7;
            --bs-table-bg-state: #f5eee7;
            background-color: #f5eee7 !important;
            box-shadow: none !important;
        }
        .gestion-reservas .table > tbody.grupo-reserva + tbody.grupo-reserva {
            border-top: 2px solid #dcd5ce;
        }
        .gestion-reservas .table > tbody.grupo-ida-vuelta > tr:first-child > td:not([rowspan]) {
            border-bottom: 1px dashed #ded8d1;
        }
        .gestion-reservas .table .estado-grupo,
        .gestion-reservas .table .acciones-grupo {
            vertical-align: middle;
            text-align: center;
        }
        .gestion-reservas .total-viaje-conjunto {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            margin-bottom: 6px;
            color: #684028;
        }
        .gestion-reservas .total-viaje-conjunto span { font-size: 12px; }
        .gestion-reservas .total-viaje-conjunto strong { font-size: 16px; }
        .gestion-reservas .marca-reserva-nueva {
            display: inline-block;
            max-width: 100%;
            white-space: normal !important;
            overflow-wrap: normal;
            word-break: normal;
            text-align: center;
        }
        .gestion-reservas .grupo-ida-vuelta .marca-reserva-nueva {
            padding: 3px 7px;
        }
    </style>

</head>

<body class="nuvia-usuario nuvia-navbar">

    <?php include __DIR__ . "/../../includes/navbar.php"; ?>

    <main class="contenido-admin gestion-reservas">


        <?php if ($desdeReserva && $reservaDestacada > 0) { ?>

            <?php if ($tipoViajeProceso === "idaVuelta") { ?>

                <section class="progreso-reserva progreso-ida-vuelta">

                    <div class="progreso-titulo">

                        <h2 class="meta-valor">

                            Obtener vuelo

                        </h2>

                    </div>


                    <div class="timeline-pasos cinco-pasos">


                        <div class="timeline-paso completado">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 1

                                </span>

                                <div class="timeline-nombre">

                                    Elegir vuelo de ida

                                </div>

                                <p class="timeline-detalle">

                                    Vuelo de ida seleccionado.

                                </p>

                            </div>

                        </div>


                        <div class="timeline-paso completado">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 2

                                </span>

                                <div class="timeline-nombre">

                                    Completar reserva de ida

                                </div>

                                <p class="timeline-detalle">

                                    Reserva de ida creada.

                                </p>

                            </div>

                        </div>


                        <div class="timeline-paso <?php echo $tramoProceso === 'vuelta' ? 'completado' : 'activo'; ?>">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 3

                                </span>

                                <div class="timeline-nombre">

                                    Elegir vuelo de vuelta

                                </div>

                                <p class="timeline-detalle">

                                    Seleccioná el vuelo de regreso.

                                </p>

                            </div>

                        </div>


                        <div class="timeline-paso <?php echo $tramoProceso === 'vuelta' ? 'completado' : ''; ?>">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 4

                                </span>

                                <div class="timeline-nombre">

                                    Completar reserva de vuelta

                                </div>

                                <p class="timeline-detalle">

                                    Reserva de vuelta creada.

                                </p>

                            </div>

                        </div>


                        <div
                            class="timeline-paso <?php

                                echo $viajeIdaVueltaFinalizado
                                    ? 'completado'
                                    : 'activo';

                            ?>"
                        >

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 5

                                </span>

                                <div class="timeline-nombre">

                                    Pagar y confirmar

                                </div>

                                <p class="timeline-detalle">

                                    <?php if ($viajeIdaVueltaFinalizado) { ?>

                                        Ida y vuelta confirmadas.

                                    <?php } elseif ($idaConfirmada) { ?>

                                        Ida confirmada. Completá el pago de la vuelta.

                                    <?php } elseif ($vueltaConfirmada) { ?>

                                        Vuelta confirmada. Completá el pago de la ida.

                                    <?php } else { ?>

                                        Confirmá la ida y la vuelta para completar el viaje.

                                    <?php } ?>

                                </p>

                            </div>

                        </div>

                    </div>

                </section>


            <?php } else { ?>


                <section class="progreso-reserva">

                    <div class="progreso-titulo">

                        <h2 class="meta-valor">

                            Obtener vuelo

                        </h2>

                    </div>


                    <div class="timeline-pasos">


                        <div class="timeline-paso completado">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 1

                                </span>

                                <div class="timeline-nombre">

                                    Elegir vuelo de ida

                                </div>

                                <p class="timeline-detalle">

                                    Vuelo seleccionado.

                                </p>

                            </div>

                        </div>


                        <div class="timeline-paso completado">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 2

                                </span>

                                <div class="timeline-nombre">

                                    Completar la reserva

                                </div>

                                <p class="timeline-detalle">

                                    Datos cargados y reserva creada.

                                </p>

                            </div>

                        </div>


                        <div class="timeline-paso activo">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso 3

                                </span>

                                <div class="timeline-nombre">

                                    Pagar y confirmar

                                </div>

                                <p class="timeline-detalle">

                                    Completá el pago para confirmar tu viaje.

                                </p>

                            </div>

                        </div>

                    </div>

                </section>

            <?php } ?>

        <?php } ?>


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Reservas pendientes</h1>

                <p>

                    Consultá, pagá o cancelá tus reservas pendientes de confirmación.

                </p>

            </div>

        </section>


        <!-- MENSAJES -->

        <?php if (isset($_GET["creada"])) { ?>

            <div class="alert alert-success">

                La reserva se creó correctamente.

                Tenés 30 minutos para completar el pago.

            </div>

        <?php } ?>


        <?php if (isset($_GET["confirmada"])) { ?>

            <div class="alert alert-success">

                La reserva se confirmó correctamente.

                Podés consultarla en

                <a
                    href="../historialCompras.php"
                    class="alert-link"
                >
                    Mis viajes
                </a>.

            </div>

        <?php } ?>


        <?php if (isset($_GET["cancelada"])) { ?>

            <div class="alert alert-success">

                La reserva se canceló correctamente.

            </div>

        <?php } ?>


        <?php if (isset($_GET["error"])) { ?>

            <div class="alert alert-danger">

                No se pudo realizar la operación.

                Recordá que solo podés cancelar hasta

                72 horas antes.

            </div>

        <?php } ?>


        <!-- TABLA DE RESERVAS PENDIENTES -->

        <section class="tabla-contenedor">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>Código</th>

                        <th>Vuelo</th>

                        <th>Salida</th>

                        <th class="precio-reserva">Precio</th>

                        <th>Estado</th>

                        <th>Acciones</th>

                    </tr>

                </thead>


                <?php if ($cantidadReservas === 0) { ?>
                <tbody>

                        <tr>

                            <td
                                colspan="6"
                                class="text-center text-muted py-4"
                            >

                                No tenés reservas pendientes de pago.

                                <br>

                                Podés consultar tus vuelos confirmados en

                                <a href="../historialCompras.php">

                                    Mis viajes

                                </a>.

                            </td>

                        </tr>

                </tbody>
                <?php } ?>

                    <?php foreach ($reservasPaginadas as $reserva) { ?>
                        <?php if ($reserva["primeraFila"]) { ?>
                            <tbody class="grupo-reserva <?= $reserva["filasGrupo"] === 2 ? 'grupo-ida-vuelta' : 'grupo-individual' ?>">
                        <?php } ?>


                        <?php

                            $codReservaActual =
                                (int) $reserva["codReserva"];


                            $esReservaIda =
                                $desdeReserva
                                && $tipoViajeProceso === "idaVuelta"
                                && $reservaIda > 0
                                && $codReservaActual === $reservaIda;


                            $esReservaVuelta =
                                $desdeReserva
                                && $reservaDestacada > 0
                                && $codReservaActual === $reservaDestacada;


                            $esReservaDestacada =
                                $esReservaIda
                                || $esReservaVuelta;


                            // TIEMPO RESTANTE PARA PAGAR

                            $consultaTiempo = $conexion->prepare(

                                "SELECT GREATEST(
                                    0,
                                    TIMESTAMPDIFF(
                                        SECOND,
                                        NOW(),
                                        DATE_ADD(?, INTERVAL 30 MINUTE)
                                    )
                                ) AS segundosRestantes"

                            );

                            $consultaTiempo->bind_param(
                                "s",
                                $reserva["inicioPlazoPago"]
                            );

                            $consultaTiempo->execute();

                            $resultadoTiempo =
                                $consultaTiempo
                                ->get_result()
                                ->fetch_assoc();

                            $segundosRestantes =
                                (int) $resultadoTiempo["segundosRestantes"];

                            $minutosRestantes =
                                (int) ceil($segundosRestantes / 60);

                            $reservaVencida =
                                $segundosRestantes <= 0;

                            $consultaTiempo->close();


                            // PARÁMETROS DEL PROCESO DE PAGO

                            $paramsPago = [

                                "id" => $codReservaActual

                            ];

                            if (
                                $esReservaDestacada
                                && $tipoViajeProceso === "idaVuelta"
                                && $tramoProceso === "vuelta"
                                && $reservaIdaProceso
                                && $reservaVueltaProceso
                                && $reservaIda !== $reservaDestacada
                            ) {

                                $paramsPago["desdeReserva"] = "1";

                                $paramsPago["tipoViaje"] = "idaVuelta";

                                $paramsPago["tramo"] = $tramoProceso;

                                $paramsPago["reservaIda"] = $reservaIda;

                                $paramsPago["reserva"] = $reservaDestacada;
                            }

                        ?>


                        <tr

                            id="<?php echo $esReservaDestacada ? 'reserva-destacada-' . $codReservaActual : 'reserva-' . $codReservaActual; ?>"

                            class="fila-reserva<?php echo $esReservaDestacada ? ' reserva-destacada' : ''; ?>"

                            onclick="window.location.href='detalleReserva.php?<?= htmlspecialchars(http_build_query($paramsPago), ENT_QUOTES, 'UTF-8') ?>'"

                        >


                            <td class="align-middle">

                                <?php echo $codReservaActual; ?>


                                <?php if ($esReservaDestacada || $reserva["codReservaIda"] !== null) { ?>

                                    <br>

                                    <span class="marca-reserva-nueva">

                                        <?php

                                            if ($reserva["codReservaIda"] !== null) {
                                                echo ucfirst($reserva["tramoReserva"]);
                                            } else {
                                                echo "Recién reservada";
                                            }

                                        ?>

                                    </span>

                                <?php } ?>

                            </td>


                            <td class="align-middle">

                                <?php

                                    echo htmlspecialchars(
                                        $reserva["origenVuelo"]
                                        . " - "
                                        . $reserva["destinoVuelo"]
                                    );

                                ?>

                                <br>

                                <small>

                                    <?php

                                        echo htmlspecialchars(
                                            $reserva["nombreAerolinea"]
                                        );

                                    ?>

                                </small>

                            </td>


                            <td class="align-middle">

                                <?php

                                    echo date(
                                        "d/m/Y",
                                        strtotime(
                                            $reserva["fechaSalidaVuelo"]
                                        )
                                    );

                                    echo " ";

                                    echo htmlspecialchars(
                                        substr(
                                            $reserva["horaSalidaVuelo"],
                                            0,
                                            5
                                        )
                                    );

                                ?>

                            </td>


                            <td class="align-middle precio-reserva">

                                <?php

                                    echo "$ "
                                        . number_format(
                                            (float) $reserva["precioFinalReserva"],
                                            2,
                                            ",",
                                            "."
                                        );

                                ?>

                            </td>


                            <?php if ($reserva["primeraFila"]) { ?>
                            <td class="align-middle estado-grupo" rowspan="<?= (int)$reserva["filasGrupo"] ?>" onclick="event.stopPropagation();">


                                <?php if ($reservaVencida) { ?>

                                    <span class="badge bg-danger">

                                        Plazo vencido

                                    </span>

                                    <div class="tiempo-pago">

                                        El plazo de pago finalizó.

                                    </div>

                                <?php } else { ?>

                                    <span class="badge bg-warning text-dark">

                                        Pendiente de pago

                                    </span>

                                    <div class="tiempo-pago">

                                        <i class="bi bi-clock"></i>

                                        <?php echo $minutosRestantes; ?>

                                        min para pagar

                                    </div>

                                <?php } ?>

                            </td>


                            <td class="align-middle acciones-grupo" rowspan="<?= (int)$reserva["filasGrupo"] ?>" onclick="event.stopPropagation();">

                                <div
                                    class="acciones-reserva"
                                    onclick="event.stopPropagation();"
                                >


                                    <?php if (!$reservaVencida) { ?>
                                        <?php if ($reserva["filasGrupo"] === 2) { ?>
                                            <div class="total-viaje-conjunto"><span>Total ida y vuelta</span><strong>$ <?= number_format($reserva["totalGrupo"], 2, ",", ".") ?></strong></div>
                                        <?php } ?>
                                        


                                        <!-- PAGAR Y CONFIRMAR -->

                                        <a

                                            class="btn btn-sm btn-success"

                                            href="pagarReserva.php?<?php echo htmlspecialchars(http_build_query($paramsPago)); ?>"

                                        >

                                            Pagar y confirmar

                                        </a>


                                        
                                        <!-- CANCELAR -->
                                        <?php if ($reserva["cancelableGrupo"]) { ?>

                                        <button

                                            type="button"

                                            class="btn btn-sm btn-outline-danger"

                                            onclick="abrirModalCancelar(<?php echo $codReservaActual; ?>, <?= (int)$reserva["filasGrupo"] ?>)"

                                        >

                                            Cancelar

                                        </button>
                                        <?php } else { ?>
                                            <small class="text-muted">Cancelación no disponible (menos de 72 h).</small>
                                        <?php } ?>


                                    <?php } else { ?>


                                        <span class="text-muted">

                                            No disponible

                                        </span>


                                    <?php } ?>

                                </div>

                            </td>

                            <?php } ?>
                        </tr>
                        <?php if ($reserva["ultimaFila"]) { ?>
                            </tbody>
                        <?php } ?>
                    <?php } ?>

            </table>

        </section>


        <!-- PAGINACIÓN -->

        <?php if ($totalPaginas > 1) { ?>


            <nav
                class="paginacion-tablas"
                aria-label="Paginación de reservas"
            >

                <p>

                    Página <?php echo $pagina; ?>

                    de <?php echo $totalPaginas; ?>

                </p>


                <div class="d-flex justify-content-center gap-2 flex-wrap">


                    <!-- ANTERIOR -->

                    <?php if ($pagina > 1) { ?>

                        <?php

                            $paramsAnterior = parametrosNavegacion();

                            $paramsAnterior["pagina"] = $pagina - 1;

                        ?>

                        <a

                            href="?<?php echo htmlspecialchars(http_build_query($paramsAnterior)); ?>"

                            class="btn btn-outline-secondary"

                        >

                            <i class="bi bi-chevron-left"></i>

                            Anterior

                        </a>

                    <?php } ?>


                    <!-- SIGUIENTE -->

                    <?php if ($pagina < $totalPaginas) { ?>

                        <?php

                            $paramsSiguiente = parametrosNavegacion();

                            $paramsSiguiente["pagina"] = $pagina + 1;

                        ?>

                        <a

                            href="?<?php echo htmlspecialchars(http_build_query($paramsSiguiente)); ?>"

                            class="btn btn-outline-secondary"

                        >

                            Siguiente

                            <i class="bi bi-chevron-right"></i>

                        </a>

                    <?php } ?>

                </div>

            </nav>

        <?php } ?>

    </main>


    <!-- MODAL DE CANCELACIÓN -->

    <div
        id="modalCancelar"
        class="modal-cancelar"
    >

        <div class="modal-cancelar-contenido">

            <div class="modal-cancelar-icono">

                <i class="bi bi-exclamation-circle"></i>

            </div>


            <h3>

                Cancelar reserva

            </h3>


            <p>

                <span id="textoCancelarReserva">¿Estás segura de que querés cancelar esta reserva?</span>

            </p>


            <p class="texto-modal-secundario">

                Esta acción no se puede deshacer.

            </p>


            <div class="modal-cancelar-botones">


                <button

                    type="button"

                    class="btn-volver"

                    onclick="cerrarModalCancelar()"

                >

                    Volver

                </button>


                <form

                    id="formCancelarReserva"

                    method="POST"

                    action="cancelarReserva.php"

                >

                    <?= campoTokenFormulario() ?>


                    <input

                        type="hidden"

                        name="id"

                        id="idReservaCancelar"

                    >


                    <button

                        type="submit"

                        class="btn-confirmar-cancelacion"

                    >

                        Sí, cancelar

                    </button>

                </form>

            </div>

        </div>

    </div>


    <script src="../../js/bootstrap.bundle.min.js"></script>


    <script>

        function abrirModalCancelar(idReserva, cantidad = 1) {
            document.getElementById("textoCancelarReserva").textContent = cantidad === 2
                ? "¿Querés cancelar los vuelos de ida y vuelta?"
                : "¿Querés cancelar esta reserva?";

            document.getElementById(

                "idReservaCancelar"

            ).value = idReserva;


            document.getElementById(

                "modalCancelar"

            ).style.display = "flex";

        }


        function cerrarModalCancelar() {

            document.getElementById(

                "modalCancelar"

            ).style.display = "none";

        }

    </script>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>

</body>

</html>