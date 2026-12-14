<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";
require_once __DIR__ . "/../../php/paginacion.php";

$codUsuario = (int) $_SESSION["codUsuario"];


// =====================================
// FUNCIONES DE PRESENTACIÓN
// =====================================

function escaparReserva($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =====================================
// CONTEXTO DE NAVEGACIÓN
// =====================================

$desdeReserva =
    ($_GET["desdeReserva"] ?? "") === "1";

$reservaDestacada =
    (int) ($_GET["reserva"] ?? 0);

$grupoDestacado = null;


// =====================================
// OBTENER RESERVAS PENDIENTES
// =====================================

$resultado = obtenerReservasPendientes(
    $conexion,
    $codUsuario
);

$grupos = [];

while ($reserva = $resultado->fetch_assoc()) {

    $clave = $reserva["codReservaIda"] === null
        ? "s" . $reserva["codReserva"]
        : "g" . $reserva["codReservaIda"];

    $grupos[$clave][] = $reserva;

    if (
        $desdeReserva
        && (int) $reserva["codReserva"] === $reservaDestacada
    ) {
        $grupoDestacado = $clave;
    }
}

$resultado->free();


// =====================================
// OBTENER HORA ACTUAL DE LA BASE DE DATOS
// =====================================

$resultadoHora = $conexion->query(
    "SELECT UNIX_TIMESTAMP(NOW()) AS ahora"
);

$ahora = (int) $resultadoHora
    ->fetch_assoc()["ahora"];

$resultadoHora->free();


// =====================================
// ORGANIZAR LOS VIAJES
// =====================================

$viajes = [];

foreach ($grupos as $clave => $grupo) {

    usort(
        $grupo,
        fn($a, $b) =>
            (int) $a["codReserva"]
            <=> (int) $b["codReserva"]
    );

    $tiposTramo = array_column(
        $grupo,
        "tramoReserva"
    );

    $esIdaVuelta =
        $tiposTramo === ["ida", "vuelta"];

    $esIdaIncompleta =
        $tiposTramo === ["ida"];

    $esViajeValido =
        $tiposTramo === ["soloIda"]
        || $esIdaIncompleta
        || $esIdaVuelta;

    $totalCentavos = 0;

    $cancelable = $esViajeValido;

    $segundosRestantes = PHP_INT_MAX;

    foreach ($grupo as $reserva) {

        $totalCentavos += (int) round(
            (float) $reserva["precioFinalReserva"] * 100
        );

        $inicioPlazo = strtotime(
            $reserva["inicioPlazoPago"]
        );

        $restante = $inicioPlazo !== false
            ? max(0, $inicioPlazo + 1800 - $ahora)
            : 0;

        $segundosRestantes = min(
            $segundosRestantes,
            $restante
        );

        if (!(int) $reserva["plazoVigente"]) {

            $segundosRestantes = 0;
        }

        $salida = strtotime(
            $reserva["fechaSalidaVuelo"]
            . " "
            . $reserva["horaSalidaVuelo"]
        );

        if (
            $salida === false
            || ($salida - $ahora) < 72 * 3600
        ) {

            $cancelable = false;
        }
    }

    $vencido = $segundosRestantes <= 0;

    $viajes[$clave] = [

        "tramos" => $grupo,

        "id" => (int) $grupo[0]["codReserva"],

        "cantidadTramos" => count($grupo),

        "esIdaVuelta" => $esIdaVuelta,

        "esIdaIncompleta" => $esIdaIncompleta,

        "esViajeValido" => $esViajeValido,

        "total" => $totalCentavos / 100,

        "minutosRestantes" => (int) ceil(
            $segundosRestantes / 60
        ),

        "vencido" => $vencido,

        "cancelable" => $cancelable && !$vencido,

        "destacado" => $clave === $grupoDestacado

    ];
}


// =====================================
// DESTACAR EL VIAJE RECIÉN RESERVADO
// =====================================

if (
    $grupoDestacado !== null
    && isset($viajes[$grupoDestacado])
) {

    $viajeDestacado = $viajes[$grupoDestacado];

    unset($viajes[$grupoDestacado]);

    $viajes = [
        $grupoDestacado => $viajeDestacado
    ] + $viajes;

} else {

    $viajeDestacado = null;
}


// =====================================
// PAGINACIÓN COMPARTIDA
// =====================================

$cantidadReservas = count($viajes);

$paginacion = configurarPaginacion(
    $cantidadReservas,
    10
);

$pagina = $paginacion["pagina"];

$porPagina = $paginacion["porPagina"];

$totalPaginas = $paginacion["totalPaginas"];

$offset = $paginacion["offset"];

$viajesPaginados = array_slice(
    $viajes,
    $offset,
    $porPagina
);


// =====================================
// PROGRESO DE LA RESERVA
// =====================================

$pasos = [];

if ($viajeDestacado) {

    $progresoIdaVuelta =
        $viajeDestacado["esIdaVuelta"]
        || $viajeDestacado["esIdaIncompleta"];

    if ($progresoIdaVuelta) {

        $vueltaCompleta =
            $viajeDestacado["esIdaVuelta"];

        $pasos = [

            [
                "nombre" => "Elegir vuelo de ida",
                "detalle" => "Vuelo de ida seleccionado.",
                "estado" => "completado"
            ],

            [
                "nombre" => "Completar reserva de ida",
                "detalle" => "Reserva de ida creada.",
                "estado" => "completado"
            ],

            [
                "nombre" => "Elegir vuelo de vuelta",
                "detalle" => $vueltaCompleta
                    ? "Vuelo de vuelta seleccionado."
                    : "Seleccioná el vuelo de regreso.",
                "estado" => $vueltaCompleta
                    ? "completado"
                    : "activo"
            ],

            [
                "nombre" => "Completar reserva de vuelta",
                "detalle" => $vueltaCompleta
                    ? "Reserva de vuelta creada."
                    : "Pendiente de completar.",
                "estado" => $vueltaCompleta
                    ? "completado"
                    : ""
            ],

            [
                "nombre" => "Pagar y confirmar",
                "detalle" => $vueltaCompleta
                    ? "Completá el pago de ambos tramos."
                    : "Podés completar la vuelta o pagar solo la ida.",
                "estado" => $vueltaCompleta
                    ? "activo"
                    : ""
            ]

        ];

    } else {

        $pasos = [

            [
                "nombre" => "Elegir vuelo de ida",
                "detalle" => "Vuelo seleccionado.",
                "estado" => "completado"
            ],

            [
                "nombre" => "Completar la reserva",
                "detalle" => "Datos cargados y reserva creada.",
                "estado" => "completado"
            ],

            [
                "nombre" => "Pagar y confirmar",
                "detalle" => "Completá el pago para confirmar tu viaje.",
                "estado" => "activo"
            ]

        ];
    }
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

    <title>Nuvia - Reservas pendientes</title>

    <link
        rel="icon"
        type="image/png"
        href="../../imagenes/logo.png"
    >

    <link
        rel="stylesheet"
        href="../../css/bootstrap.min.css"
    >

    <link
        rel="stylesheet"
        href="../../css/bootstrap-icons.css"
    >

    <link
        rel="stylesheet"
        href="<?= escaparReserva(urlApp('css/estilos.css')) ?>?v=20261213"
    >

    <link
        rel="stylesheet"
        href="../../css/progresoReserva.css?v=6"
    >

</head>

<body class="nuvia-usuario nuvia-navbar">

    <?php include __DIR__ . "/../../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin gestion-reservas">


        <!-- PROGRESO DE LA RESERVA -->

        <?php if (
            $viajeDestacado
            && !$viajeDestacado["vencido"]
            && $viajeDestacado["esViajeValido"]
            && !empty($pasos)
        ): ?>

            <section class="progreso-reserva<?= $progresoIdaVuelta ? ' progreso-ida-vuelta' : '' ?>">

                <div class="progreso-titulo">

                    <h2 class="meta-valor">
                        Obtener vuelo
                    </h2>

                </div>

                <div class="timeline-pasos<?= $progresoIdaVuelta ? ' cinco-pasos' : '' ?>">

                    <?php foreach ($pasos as $indice => $paso): ?>

                        <div class="timeline-paso <?= escaparReserva($paso["estado"]) ?>">

                            <span class="timeline-punto"></span>

                            <div class="timeline-contenido">

                                <span class="timeline-etiqueta">

                                    Paso <?= $indice + 1 ?>

                                </span>

                                <div class="timeline-nombre">

                                    <?= escaparReserva($paso["nombre"]) ?>

                                </div>

                                <p class="timeline-detalle">

                                    <?= escaparReserva($paso["detalle"]) ?>

                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Reservas pendientes</h1>

                <p>
                    Consultá, pagá o cancelá tus reservas
                    pendientes de confirmación.
                </p>

            </div>

        </section>


        <!-- MENSAJES -->

        <?php if (($_GET["creada"] ?? "") === "1"): ?>

            <div class="alert alert-success" role="status">

                La reserva se creó correctamente.
                Tenés 30 minutos para completar el pago.

            </div>

        <?php endif; ?>


        <?php if (($_GET["confirmada"] ?? "") === "1"): ?>

            <div class="alert alert-success" role="status">

                La reserva se confirmó correctamente.

                Podés consultarla en

                <a
                    href="../historialCompras.php"
                    class="alert-link"
                >
                    Mis viajes
                </a>.

            </div>

        <?php endif; ?>


        <?php if (($_GET["cancelada"] ?? "") === "1"): ?>

            <div class="alert alert-success" role="status">

                La reserva se canceló correctamente.

            </div>

        <?php endif; ?>


        <?php if (isset($_GET["error"])): ?>

            <div class="alert alert-danger" role="alert">

                No se pudo realizar la operación.
                Verificá el estado de la reserva.

                Recordá que la cancelación está disponible
                hasta 72 horas antes de la salida.

            </div>

        <?php endif; ?>


        <!-- CANTIDAD DE VIAJES -->

        <p class="mb-3">

            <strong>Viajes pendientes:</strong>

            <?= $cantidadReservas ?>

        </p>


        <!-- TABLA DE RESERVAS -->

        <section class="tabla-contenedor">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>Código</th>

                        <th>Vuelo</th>

                        <th>Salida</th>

                        <th class="precio-reserva">
                            Precio
                        </th>

                        <th>Estado</th>

                        <th>Acciones</th>

                    </tr>

                </thead>


                <?php if ($cantidadReservas === 0): ?>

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

                <?php endif; ?>


                <?php foreach ($viajesPaginados as $viaje): ?>

                    <tbody class="grupo-reserva <?= $viaje["esIdaVuelta"] ? 'grupo-ida-vuelta' : 'grupo-individual' ?>">

                        <?php foreach ($viaje["tramos"] as $indice => $reserva): ?>

                            <?php

                            $codReservaActual =
                                (int) $reserva["codReserva"];

                            $primeraFila = $indice === 0;

                            $detalleUrl =
                                "detalleReserva.php?id="
                                . $codReservaActual;

                            ?>

                            <tr
                                id="reserva-<?= $codReservaActual ?>"
                                class="fila-reserva<?= $viaje["destacado"] ? ' reserva-destacada' : '' ?>"
                                data-detalle="<?= escaparReserva($detalleUrl) ?>"
                            >

                                <!-- CÓDIGO -->

                                <td class="align-middle">

                                    <a
                                        href="<?= escaparReserva($detalleUrl) ?>"
                                        class="text-decoration-none text-reset"
                                    >
                                        <?= $codReservaActual ?>
                                    </a>

                                    <?php if ($reserva["tramoReserva"] === "ida"): ?>

                                        <br>

                                        <span class="marca-reserva-nueva">
                                            Ida
                                        </span>

                                    <?php elseif ($reserva["tramoReserva"] === "vuelta"): ?>

                                        <br>

                                        <span class="marca-reserva-nueva">
                                            Vuelta
                                        </span>

                                    <?php elseif ($viaje["destacado"]): ?>

                                        <br>

                                        <span class="marca-reserva-nueva">
                                            Recién reservada
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- VUELO -->

                                <td class="align-middle text-break">

                                    <?= escaparReserva(
                                        $reserva["origenVuelo"]
                                    ) ?>

                                    <i class="bi bi-arrow-right mx-1"></i>

                                    <?= escaparReserva(
                                        $reserva["destinoVuelo"]
                                    ) ?>
                                    <br>

                                    <small>

                                        <?= escaparReserva(
                                            $reserva["nombreAerolinea"]
                                        ) ?>

                                    </small>

                                </td>


                                <!-- SALIDA -->

                                <td class="align-middle">

                                    <?= date(
                                        "d/m/Y",
                                        strtotime(
                                            $reserva["fechaSalidaVuelo"]
                                        )
                                    ) ?>

                                    <?= escaparReserva(
                                        substr(
                                            $reserva["horaSalidaVuelo"],
                                            0,
                                            5
                                        )
                                    ) ?>

                                </td>


                                <!-- PRECIO DEL TRAMO -->

                                <td class="align-middle precio-reserva">

                                    $ <?= number_format(
                                        (float) $reserva["precioFinalReserva"],
                                        2,
                                        ",",
                                        "."
                                    ) ?>

                                </td>


                                <?php if ($primeraFila): ?>


                                    <!-- ESTADO COMPARTIDO -->

                                    <td
                                        class="align-middle estado-grupo"
                                        rowspan="<?= $viaje["cantidadTramos"] ?>"
                                    >

                                        <?php if (!$viaje["esViajeValido"]): ?>

                                            <span class="badge bg-danger">
                                                No disponible
                                            </span>

                                        <?php elseif ($viaje["vencido"]): ?>

                                            <span class="badge bg-danger">
                                                Plazo vencido
                                            </span>

                                            <div class="tiempo-pago">

                                                El plazo de pago finalizó.

                                            </div>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">

                                                Pendiente de pago

                                            </span>

                                            <div class="tiempo-pago">

                                                <i class="bi bi-clock"></i>

                                                <?= $viaje["minutosRestantes"] ?>

                                                min para pagar

                                            </div>

                                        <?php endif; ?>

                                    </td>


                                    <!-- ACCIONES COMPARTIDAS -->

                                    <td
                                        class="align-middle acciones-grupo"
                                        rowspan="<?= $viaje["cantidadTramos"] ?>"
                                    >

                                        <div class="acciones-reserva">

                                            <?php if (
                                                !$viaje["vencido"]
                                                && $viaje["esViajeValido"]
                                            ): ?>

                                                <?php if ($viaje["esIdaVuelta"]): ?>

                                                    <div class="total-viaje-conjunto">

                                                        <span>
                                                            Total ida y vuelta
                                                        </span>

                                                        <strong>

                                                            $ <?= number_format(
                                                                $viaje["total"],
                                                                2,
                                                                ",",
                                                                "."
                                                            ) ?>

                                                        </strong>

                                                    </div>

                                                <?php endif; ?>


                                                <!-- COMPLETAR VUELTA -->

                                                <?php if ($viaje["esIdaIncompleta"]): ?>

                                                    <?php

                                                    $paramsVuelta = [

                                                        "tipoViaje" => "idaVuelta",

                                                        "etapa" => "vuelta",

                                                        "reservaIda" => $viaje["id"]

                                                    ];

                                                    ?>

                                                    <a
                                                        class="btn btn-sm btn-outline-secondary"
                                                        href="../../resultadosVuelos.php?<?= escaparReserva(http_build_query($paramsVuelta)) ?>#vuelo-vuelta"
                                                    >

                                                        Elegir vuelta

                                                    </a>

                                                <?php endif; ?>


                                                <!-- PAGAR -->

                                                <a
                                                    class="btn btn-sm btn-success"
                                                    href="pagarReserva.php?id=<?= $viaje["id"] ?>"
                                                >

                                                    <?php if ($viaje["esIdaIncompleta"]): ?>

                                                        Pagar solo ida

                                                    <?php elseif ($viaje["esIdaVuelta"]): ?>

                                                        Pagar ida y vuelta

                                                    <?php else: ?>

                                                        Pagar y confirmar

                                                    <?php endif; ?>

                                                </a>


                                                <!-- CANCELAR -->

                                                <?php if ($viaje["cancelable"]): ?>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="abrirModalCancelar(<?= $viaje['id'] ?>, <?= $viaje['cantidadTramos'] ?>)"
                                                    >

                                                        Cancelar

                                                    </button>

                                                <?php else: ?>

                                                    <small class="text-muted">

                                                        Cancelación no disponible
                                                        (menos de 72 h).

                                                    </small>

                                                <?php endif; ?>

                                            <?php else: ?>

                                                <span class="text-muted">

                                                    No disponible

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                <?php endforeach; ?>

            </table>

        </section>


        <!-- PAGINACIÓN COMPARTIDA -->

        <?php

        $parametroPaginacion = "pagina";

        require __DIR__ . "/../../php/paginacionVista.php";

        ?>

    </main>


    <!-- MODAL DE CANCELACIÓN -->

    <div
        id="modalCancelar"
        class="modal-cancelar"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tituloCancelarReserva"
    >

        <div class="modal-cancelar-contenido">

            <div class="modal-cancelar-icono">

                <i class="bi bi-exclamation-circle"></i>

            </div>

            <h3 id="tituloCancelarReserva">

                Cancelar reserva

            </h3>

            <p id="textoCancelarReserva">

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


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="../../js/bootstrap.bundle.min.js"></script>

    <script>

        // Navegación al detalle de la reserva.

        document.querySelectorAll(".fila-reserva").forEach(function (fila) {

            fila.addEventListener("click", function (evento) {

                if (
                    evento.target.closest(
                        "a, button, form, .acciones-grupo, .estado-grupo"
                    )
                ) {
                    return;
                }

                window.location.href = fila.dataset.detalle;

            });

        });


        // Apertura y cierre visual del modal.

        function abrirModalCancelar(idReserva, cantidad = 1) {

            document.getElementById(
                "textoCancelarReserva"
            ).textContent = cantidad === 2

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


        document.addEventListener("keydown", function (evento) {

            if (evento.key === "Escape") {

                cerrarModalCancelar();

            }

        });

    </script>

</body>

</html>

<?php $conexion->close(); ?>