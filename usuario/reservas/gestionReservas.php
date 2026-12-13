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

$porPagina = 10;

$totalRegistros = count($reservas);

$totalPaginas = max(
    1,
    (int) ceil($totalRegistros / $porPagina)
);

$pagina = filter_input(
    INPUT_GET,
    'pagina',
    FILTER_VALIDATE_INT
);

$pagina = (
    $pagina !== false
    && $pagina !== null
    && $pagina > 0
)
    ? $pagina
    : 1;

$pagina = min($pagina, $totalPaginas);

$offset = ($pagina - 1) * $porPagina;

$reservasPaginadas = array_slice(
    $reservas,
    $offset,
    $porPagina
);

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

    <link rel="stylesheet" href="../../css/progresoReserva.css?v=5">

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


                <tbody>


                    <?php if ($cantidadReservas === 0) { ?>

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

                    <?php } ?>


                    <?php foreach ($reservasPaginadas as $reserva) { ?>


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
                                $reserva["fechaReserva"]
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


                                <?php if ($esReservaDestacada) { ?>

                                    <br>

                                    <span class="marca-reserva-nueva">

                                        <?php

                                            if (
                                                $esReservaIda
                                                && $tipoViajeProceso === "idaVuelta"
                                            ) {

                                                echo "Ida recién reservada";

                                            } elseif (
                                                $esReservaVuelta
                                                && $tipoViajeProceso === "idaVuelta"
                                            ) {

                                                echo "Vuelta recién reservada";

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


                            <td class="align-middle">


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


                            <td class="align-middle">

                                <div
                                    class="acciones-reserva"
                                    onclick="event.stopPropagation();"
                                >


                                    <?php if (!$reservaVencida) { ?>


                                        <!-- PAGAR Y CONFIRMAR -->

                                        <a

                                            class="btn btn-sm btn-success"

                                            href="pagarReserva.php?<?php echo htmlspecialchars(http_build_query($paramsPago)); ?>"

                                        >

                                            Pagar y confirmar

                                        </a>


                                        <!-- CANCELAR -->

                                        <button

                                            type="button"

                                            class="btn btn-sm btn-outline-danger"

                                            onclick="abrirModalCancelar(<?php echo $codReservaActual; ?>)"

                                        >

                                            Cancelar

                                        </button>


                                    <?php } else { ?>


                                        <span class="text-muted">

                                            No disponible

                                        </span>


                                    <?php } ?>

                                </div>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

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

                ¿Estás segura de que querés cancelar esta reserva?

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

        function abrirModalCancelar(idReserva) {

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