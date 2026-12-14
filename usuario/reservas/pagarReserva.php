<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../php/formularios.php";
prepararFormulario("usuario/reservas/pagarReserva.php");

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../../php/consultasReservas.php";

$codUsuario = (int) $_SESSION["codUsuario"];

$esPost = $_SERVER["REQUEST_METHOD"] === "POST";


// =====================================
// FUNCIONES AUXILIARES DE PRESENTACIÓN
// =====================================

function escaparPago($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function claseErrorPago($errores, $campo)
{
    return !empty($errores[$campo])
        ? " is-invalid"
        : "";
}

function mostrarErrorPago($errores, $campo)
{
    if (!empty($errores[$campo])) {

        echo '<div class="invalid-feedback d-block">'
            . escaparPago($errores[$campo])
            . '</div>';
    }
}


// =====================================
// MEDIOS DE PAGO
// =====================================

$metodosPago = [

    "tarjeta" => [
        "nombre" => "Tarjeta de crédito o débito",
        "icono" => "bi-credit-card-2-front"
    ],

    "transferencia" => [
        "nombre" => "Transferencia bancaria",
        "icono" => "bi-bank"
    ],

    "billetera" => [
        "nombre" => "Billetera virtual",
        "icono" => "bi-wallet2"
    ]

];

$entidades = [

    "tarjeta" => [
        "visa" => "Visa",
        "mastercard" => "Mastercard",
        "amex" => "American Express"
    ],

    "transferencia" => [
        "nacion" => "Banco Nación",
        "provincia" => "Banco Provincia",
        "galicia" => "Banco Galicia",
        "santander" => "Banco Santander"
    ],

    "billetera" => [
        "mercadopago" => "Mercado Pago",
        "uala" => "Ualá",
        "naranjax" => "Naranja X",
        "modo" => "MODO"
    ]

];


// =====================================
// VALIDAR IDENTIFICADOR
// =====================================

$datos = $esPost ? $_POST : $_GET;

$id = $datos["id"] ?? "";

if (!esEnteroReserva($id, 1, 2147483647)) {

    header("Location: gestionReservas.php", true, 303);
    exit();
}

$id = (int) $id;

$error = "";

$errores = [];


// =====================================
// PROCESAR RESERVAS VENCIDAS
// =====================================

if ($esPost) {

    if (!cancelarReservasVencidas($conexion)) {

        $error = "No se pudo actualizar la reserva. Intentá nuevamente.";
    }
}


// =====================================
// OBTENER RESERVA DEL USUARIO
// =====================================

$reserva = obtenerDetalleReserva(
    $conexion,
    $id,
    $codUsuario
);

if (!$reserva) {

    header("Location: gestionReservas.php", true, 303);
    exit();
}


// =====================================
// RECUPERAR TODOS LOS TRAMOS
// =====================================

$tramosPago = obtenerTramosReserva(
    $conexion,
    $id,
    $codUsuario
);

$tiposTramo = array_column(
    $tramosPago,
    "tramoReserva"
);

$esIdaVuelta =
    $tiposTramo === ["ida", "vuelta"];

$esViajeValido =
    $tiposTramo === ["soloIda"]
    || $tiposTramo === ["ida"]
    || $esIdaVuelta;

$esPendiente = $esViajeValido;

$estaConfirmada = $esViajeValido;

$totalCentavos = 0;

foreach ($tramosPago as $tramoPago) {

    $importe = $tramoPago["precioFinalReserva"];

    if (
        !is_numeric($importe)
        || !is_finite((float) $importe)
        || $importe < 0
    ) {

        $esPendiente = false;

        $estaConfirmada = false;

        $error = "El importe de la reserva no es válido.";

        continue;
    }

    $totalCentavos += (int) round(
        (float) $importe * 100
    );

    if (
        $tramoPago["estadoReserva"] !== "pendiente de pago"
        || !(int) $tramoPago["plazoVigente"]
    ) {

        $esPendiente = false;
    }

    if ($tramoPago["estadoReserva"] !== "confirmada") {

        $estaConfirmada = false;
    }
}

$totalPago = $totalCentavos / 100;

$esGratuita =
    $esViajeValido
    && $totalCentavos === 0;


// =====================================
// CONTEXTO DEL VIAJE
// =====================================

$contexto = [];

if ($esIdaVuelta) {

    $contexto = [

        "desdeReserva" => "1",

        "tipoViaje" => "idaVuelta",

        "tramo" => "vuelta",

        "reservaIda" =>
            (int) $tramosPago[0]["codReserva"],

        "reserva" =>
            (int) $tramosPago[1]["codReserva"]

    ];
}

$queryVolver = $contexto
    ? "?" . http_build_query($contexto)
    : "";


// =====================================
// PREFERENCIA DE PAGO GUARDADA
// =====================================

$metodoGuardado = "";
$entidadGuardada = "";
$datoGuardado = "";
$ultimosGuardados = "";

try {

    $consulta = $conexion->prepare(
        "SELECT medioPago,
                entidadPago,
                datoPago,
                ultimosDigitos
         FROM preferenciasPago
         WHERE codUsuario = ?"
    );

    try {

        $consulta->bind_param("i", $codUsuario);
        $consulta->execute();

        $preferencia = $consulta
            ->get_result()
            ->fetch_assoc();

    } finally {

        $consulta->close();
    }

    if (
        $preferencia
        && isset(
            $metodosPago[$preferencia["medioPago"]]
        )
        && isset(
            $entidades[$preferencia["medioPago"]]
                      [$preferencia["entidadPago"]]
        )
    ) {

        $metodoGuardado =
            $preferencia["medioPago"];

        $entidadGuardada =
            (string) $preferencia["entidadPago"];

        $datoGuardado =
            (string) $preferencia["datoPago"];

        $ultimosGuardados =
            (string) $preferencia["ultimosDigitos"];

        if (!preg_match("/^[0-9]{4}$/D", $ultimosGuardados)) {

            $ultimosGuardados = "";
        }
    }

} catch (Throwable $e) {

    error_log(
        "No se pudo recuperar la preferencia de pago."
    );
}


// =====================================
// VALORES INICIALES DEL FORMULARIO
// =====================================

$metodoSeleccionado = $metodoGuardado;

$recordarPreferencia = $metodoGuardado !== "";

$entidadActual = [];

$datoActual = [];

foreach ($metodosPago as $clave => $metodo) {

    $esGuardado = $metodoGuardado === $clave;

    $entidadActual[$clave] = $esGuardado
        ? $entidadGuardada
        : "";

    $datoActual[$clave] = $esGuardado
        ? $datoGuardado
        : "";
}


// =====================================
// PROCESAR PAGO
// =====================================

if ($esPost) {

    exigirPostCsrf();

    if ($estaConfirmada) {

        header(
            "Location: ../historialCompras.php?confirmada=1",
            true,
            303
        );

        exit();
    }

    if (!$esPendiente) {

        $error = "Esta reserva ya no está disponible para pagar.";
    }

    // Las reservas gratuitas no requieren
    // ningún medio de pago.

    if ($error === "" && !$esGratuita) {

        $metodoSeleccionado =
            $_POST["medioPago"] ?? "";

        $recordarPreferencia =
            ($_POST["guardarPreferencia"] ?? "") === "1";

        // Conservar únicamente valores no sensibles
        // y con longitudes controladas.

        foreach ($metodosPago as $clave => $metodo) {

            $valorEntidad =
                $_POST["entidad_" . $clave] ?? "";

            $valorDato = trim(
                $_POST["dato_" . $clave] ?? ""
            );

            $entidadActual[$clave] =
                isset($entidades[$clave][$valorEntidad])
                    ? $valorEntidad
                    : "";

            $datoActual[$clave] =
                mb_strlen($valorDato) <= 100
                    ? $valorDato
                    : "";
        }

        // Validar medio de pago

        if (!isset($metodosPago[$metodoSeleccionado])) {

            $errores["medioPago"] =
                "Seleccioná un medio de pago válido.";

            $metodoSeleccionado = "";

        } else {

            $entidad =
                $_POST["entidad_" . $metodoSeleccionado]
                ?? "";

            $dato = trim(
                $_POST["dato_" . $metodoSeleccionado]
                ?? ""
            );

            // Validar entidad

            if (
                !isset(
                    $entidades[$metodoSeleccionado][$entidad]
                )
            ) {

                $errores[
                    "entidad_" . $metodoSeleccionado
                ] = "Seleccioná una opción válida.";
            }

            // Validar titular o correo

            $errorDato =
                $metodoSeleccionado === "billetera"
                    ? validarEmail($dato)
                    : validarNombre($dato);

            if ($errorDato !== "") {

                $errores[
                    "dato_" . $metodoSeleccionado
                ] = $errorDato;
            }

            // Validaciones de tarjeta simulada

            if ($metodoSeleccionado === "tarjeta") {

                $numero = trim(
                    $_POST["numeroTarjeta"] ?? ""
                );

                $vencimiento = trim(
                    $_POST["vencimiento"] ?? ""
                );

                $codigo = trim(
                    $_POST["codigoSeguridad"] ?? ""
                );

                $digitos = str_replace(
                    " ",
                    "",
                    $numero
                );

                // Número de tarjeta

                if (
                    !preg_match(
                        "/^[0-9]{16}$/D",
                        $digitos
                    )
                ) {

                    $errores["numeroTarjeta"] =
                        "Ingresá los 16 dígitos de la tarjeta.";
                }

                // Fecha de vencimiento

                if (
                    !preg_match(
                        "/^(0[1-9]|1[0-2])\/([0-9]{2})$/D",
                        $vencimiento,
                        $partes
                    )
                ) {

                    $errores["vencimiento"] =
                        "Ingresá una fecha válida (MM/AA).";

                } else {

                    $mes = (int) $partes[1];

                    $anio = 2000 + (int) $partes[2];

                    if (
                        $anio < (int) date("Y")
                        || (
                            $anio === (int) date("Y")
                            && $mes < (int) date("n")
                        )
                    ) {

                        $errores["vencimiento"] =
                            "La tarjeta está vencida.";
                    }
                }

                // Código de seguridad

                if (
                    !preg_match(
                        "/^[0-9]{3,4}$/D",
                        $codigo
                    )
                ) {

                    $errores["codigoSeguridad"] =
                        "Ingresá un código de seguridad válido.";
                }

                // Mantener la validación centralizada

                if (
                    empty($errores["numeroTarjeta"])
                    && empty($errores["vencimiento"])
                    && empty($errores["codigoSeguridad"])
                ) {

                    $errorTarjeta = validarTarjetaSimulada(
                        $numero,
                        $vencimiento,
                        $codigo
                    );

                    if ($errorTarjeta !== "") {

                        $errores["tarjeta"] =
                            $errorTarjeta;
                    }
                }
            }
        }

        if (
            isset($_POST["guardarPreferencia"])
            && $_POST["guardarPreferencia"] !== "1"
        ) {

            $errores["guardarPreferencia"] =
                "La opción seleccionada no es válida.";
        }
    }

    // =====================================
    // CONFIRMAR TODOS LOS TRAMOS
    // =====================================

    if ($error === "" && empty($errores)) {

        $confirmada = confirmarReserva(
            $conexion,
            $id,
            $codUsuario
        );

        if (!$confirmada) {

            $error =
                "No se pudo confirmar la reserva. Verificá su estado e intentá nuevamente.";

        } else {

            // =====================================
            // GUARDAR PREFERENCIA DE PAGO
            // =====================================

            // La preferencia no forma parte del pago.
            // Si falla, la reserva sigue confirmada.

            if (!$esGratuita) {

                try {

                    if ($recordarPreferencia) {

                        $ultimos = "";

                        if ($metodoSeleccionado === "tarjeta") {

                            $ultimos = substr(
                                $digitos,
                                -4
                            );
                        }

                        $guardar = $conexion->prepare(
                            "INSERT INTO preferenciasPago
                            (
                                codUsuario,
                                medioPago,
                                entidadPago,
                                datoPago,
                                ultimosDigitos
                            )
                            VALUES (?, ?, ?, ?, ?)

                            ON DUPLICATE KEY UPDATE
                                medioPago = VALUES(medioPago),
                                entidadPago = VALUES(entidadPago),
                                datoPago = VALUES(datoPago),
                                ultimosDigitos = VALUES(ultimosDigitos)"
                        );

                        try {

                            $guardar->bind_param(
                                "issss",
                                $codUsuario,
                                $metodoSeleccionado,
                                $entidad,
                                $dato,
                                $ultimos
                            );

                            $guardar->execute();

                        } finally {

                            $guardar->close();
                        }

                    } else {

                        $guardar = $conexion->prepare(
                            "DELETE FROM preferenciasPago
                             WHERE codUsuario = ?"
                        );

                        try {

                            $guardar->bind_param(
                                "i",
                                $codUsuario
                            );

                            $guardar->execute();

                        } finally {

                            $guardar->close();
                        }
                    }

                } catch (Throwable $e) {

                    error_log(
                        "No se pudo actualizar la preferencia de pago."
                    );
                }
            }

            header(
                "Location: ../historialCompras.php?confirmada=1",
                true,
                303
            );

            exit();
        }
    }
}


// =====================================
// POST / REDIRECT / GET
// =====================================

// No se almacenan números de tarjeta,
// vencimientos ni códigos de seguridad.

extract(
    terminarFormulario(
        "usuario/reservas/pagarReserva.php",
        [
            "error" => $error,
            "errores" => $errores,
            "metodoSeleccionado" => $metodoSeleccionado,
            "entidadActual" => $entidadActual,
            "datoActual" => $datoActual,
            "recordarPreferencia" => $recordarPreferencia
        ],
        [],
        [
            "id" => $id
        ]
    ),
    EXTR_OVERWRITE
);

// TIEMPO RESTANTE: se toma el tramo que vence primero
$segundosRestantes = 0;

if ($esPendiente) {

    $vencimientos = [];

    foreach ($tramosPago as $tramoPago) {

        $detalleTramo = obtenerDetalleReserva(
            $conexion,
            (int) $tramoPago["codReserva"],
            $codUsuario
        );

        if ($detalleTramo) {
            $vencimientos[] = strtotime($detalleTramo["fechaReserva"]) + 1800;
        }
    }

    if ($vencimientos) {
        $segundosRestantes = max(0, min($vencimientos) - time());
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

    <title>Nuvia - Pagar reserva</title>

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
        href="<?= escaparPago(urlApp("css/estilos.css")) ?>?v=20261213"
    >

</head>

<body class="nuvia-pago nuvia-navbar">

    <?php include __DIR__ . "/../../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="pago-contenedor" id="contenido">

        <section
            class="pago-card"
            aria-labelledby="tituloPago"
        >

            <a
                href="gestionReservas.php<?= escaparPago($queryVolver) ?>"
                class="pago-volver"
            >

                <i
                    class="bi bi-arrow-left"
                    aria-hidden="true"
                ></i>

                Volver a reservas pendientes

            </a>

            <h1 id="tituloPago">

                <?php if ($esIdaVuelta): ?>

                    Pagar viaje de ida y vuelta

                <?php else: ?>

                    Pagar reserva <?= (int) $reserva["codReserva"] ?>

                <?php endif; ?>

            </h1>

            <p class="pago-subtitulo">

                <?php if ($esGratuita): ?>

                    Confirmá tu reserva sin costo.

                <?php else: ?>

                    Elegí cómo querés pagar. Todos los campos del medio seleccionado son obligatorios.

                <?php endif; ?>

            </p>


            <!-- TIEMPO RESTANTE -->

            <?php if ($esPendiente): ?>
                <p class="pago-ayuda" id="tiempoPago" data-segundos="<?= (int) $segundosRestantes ?>">
                    Te quedan <?= (int) ceil($segundosRestantes / 60) ?> min para pagar.
                </p>
            <?php endif; ?>


            <!-- RESUMEN DEL VIAJE -->

            <dl class="pago-resumen">

                <?php foreach ($tramosPago as $tramoPago): ?>

                    <div>

                        <dt>

                            <?= $esIdaVuelta
                                ? escaparPago(ucfirst($tramoPago["tramoReserva"]))
                                : "Vuelo" ?>

                        </dt>

                        <dd class="text-break">

                            <?= escaparPago($tramoPago["origenVuelo"]) ?>

                            →

                            <?= escaparPago($tramoPago["destinoVuelo"]) ?>

                        </dd>

                    </div>

                    <div>

                        <dt>Salida y aerolínea</dt>

                        <dd class="text-break">

                            <?= date(
                                "d/m/Y",
                                strtotime($tramoPago["fechaSalidaVuelo"])
                            ) ?>

                            ·

                            <?= escaparPago($tramoPago["nombreAerolinea"]) ?>

                        </dd>

                    </div>

                    <div>

                        <dt>Precio del tramo</dt>

                        <dd>

                            $<?= number_format(
                                (float) $tramoPago["precioFinalReserva"],
                                2,
                                ",",
                                "."
                            ) ?>

                        </dd>

                    </div>

                <?php endforeach; ?>

                <div class="pago-resumen-total">

                    <dt>Total a pagar</dt>

                    <dd class="pago-total">

                        $<?= number_format(
                            $totalPago,
                            2,
                            ",",
                            "."
                        ) ?>

                    </dd>

                </div>

            </dl>


            <!-- MENSAJES GENERALES -->

            <?php if ($error !== ""): ?>

                <div class="alert alert-danger" role="alert">

                    <i class="bi bi-exclamation-triangle-fill"></i>

                    <?= escaparPago($error) ?>

                </div>

            <?php endif; ?>


            <!-- ESTADO DE LA RESERVA -->

            <?php if (!$esPendiente): ?>

                <?php if ($estaConfirmada): ?>

                    <div class="alert alert-success">

                        <i class="bi bi-check-circle-fill"></i>

                        ¡Compra realizada con éxito!
                        Tu reserva está confirmada.

                    </div>

                    <a
                        href="../historialCompras.php"
                        class="btn btn-nuvia"
                    >

                        Ver historial de compras

                    </a>

                <?php else: ?>

                    <div class="alert alert-danger">

                        Esta reserva ya no está disponible para pagar.

                    </div>

                <?php endif; ?>

            <?php else: ?>


                <!-- FORMULARIO DE PAGO -->

                <form
                    method="POST"
                    action="pagarReserva.php"
                    novalidate
                >

                    <?= campoTokenFormulario() ?>

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $id ?>"
                    >


                    <?php if ($esGratuita): ?>

                        <div class="alert alert-success">

                            <i class="bi bi-check-circle-fill"></i>

                            El importe total de tu reserva es de $0,00.
                            No necesitás ingresar un medio de pago.

                        </div>

                    <?php else: ?>


                        <!-- MEDIOS DE PAGO -->

                        <fieldset class="pago-metodos">

                            <legend>Medio de pago</legend>

                            <?php foreach ($metodosPago as $valor => $metodo): ?>

                                <label class="pago-opcion">

                                    <input
                                        type="radio"
                                        name="medioPago"
                                        value="<?= escaparPago($valor) ?>"
                                        class="<?= !empty($errores["medioPago"]) ? "is-invalid" : "" ?>"
                                        <?= $metodoSeleccionado === $valor ? "checked" : "" ?>
                                        required
                                    >

                                    <i
                                        class="bi <?= escaparPago($metodo["icono"]) ?>"
                                        aria-hidden="true"
                                    ></i>

                                    <span>

                                        <?= escaparPago($metodo["nombre"]) ?>

                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </fieldset>

                        <?php mostrarErrorPago($errores, "medioPago"); ?>


                        <!-- TARJETA -->

                        <div class="pago-datos" data-pago="tarjeta">

                            <p class="pago-ayuda">

                                Usá datos ficticios.

                                Por ejemplo:

                                <strong>4242 4242 4242 4242</strong>.

                                De la tarjeta solo se guardan los últimos
                                4 dígitos si elegís recordar tus datos.

                                El vencimiento y el código de seguridad
                                nunca se guardan.

                            </p>

                            <?php if (
                                $metodoGuardado === "tarjeta"
                                && $ultimosGuardados !== ""
                            ): ?>

                                <p class="pago-ayuda">

                                    Tarjeta guardada terminada en

                                    <strong>

                                        <?= escaparPago($ultimosGuardados) ?>

                                    </strong>.

                                </p>

                            <?php endif; ?>


                            <label
                                class="form-label"
                                for="entidad-tarjeta"
                            >

                                Tipo de tarjeta

                            </label>

                            <select
                                class="form-select<?= claseErrorPago($errores, "entidad_tarjeta") ?>"
                                id="entidad-tarjeta"
                                name="entidad_tarjeta"
                            >

                                <option value="">
                                    Elegí una opción
                                </option>

                                <?php foreach ($entidades["tarjeta"] as $v => $n): ?>

                                    <option
                                        value="<?= escaparPago($v) ?>"
                                        <?= $entidadActual["tarjeta"] === $v ? "selected" : "" ?>
                                    >

                                        <?= escaparPago($n) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php mostrarErrorPago($errores, "entidad_tarjeta"); ?>


                            <label
                                class="form-label"
                                for="numeroTarjeta"
                            >

                                Número de tarjeta

                            </label>

                            <input
                                class="form-control<?= claseErrorPago($errores, "numeroTarjeta") ?>"
                                id="numeroTarjeta"
                                name="numeroTarjeta"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                maxlength="23"
                                placeholder="0000 0000 0000 0000"
                            >

                            <?php mostrarErrorPago($errores, "numeroTarjeta"); ?>


                            <div class="pago-fila">

                                <div>

                                    <label
                                        class="form-label"
                                        for="vencimiento"
                                    >

                                        Vencimiento

                                    </label>

                                    <input
                                        class="form-control<?= claseErrorPago($errores, "vencimiento") ?>"
                                        id="vencimiento"
                                        name="vencimiento"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        maxlength="5"
                                        placeholder="MM/AA"
                                    >

                                    <?php mostrarErrorPago($errores, "vencimiento"); ?>

                                </div>

                                <div>

                                    <label
                                        class="form-label"
                                        for="codigoSeguridad"
                                    >

                                        Código de seguridad

                                    </label>

                                    <div class="cvv-contenedor">

                                        <input
                                            class="form-control<?= claseErrorPago($errores, "codigoSeguridad") ?>"
                                            id="codigoSeguridad"
                                            name="codigoSeguridad"
                                            type="password"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            maxlength="4"
                                            placeholder="***"
                                        >

                                        <button
                                            type="button"
                                            id="mostrarCvv"
                                            class="cvv-ojito"
                                            aria-label="Mantener presionado para mostrar el código de seguridad"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </button>

                                    </div>

                                    <?php mostrarErrorPago($errores, "codigoSeguridad"); ?>

                                </div>

                            </div>


                            <label
                                class="form-label"
                                for="titularTarjeta"
                            >

                                Nombre del titular

                            </label>

                            <input
                                class="form-control<?= claseErrorPago($errores, "dato_tarjeta") ?>"
                                id="titularTarjeta"
                                name="dato_tarjeta"
                                type="text"
                                autocomplete="off"
                                placeholder="Como figura en la tarjeta"
                                maxlength="100"
                                value="<?= escaparPago($datoActual["tarjeta"]) ?>"
                            >

                            <?php mostrarErrorPago($errores, "dato_tarjeta"); ?>

                            <?php mostrarErrorPago($errores, "tarjeta"); ?>

                        </div>


                        <!-- TRANSFERENCIA -->

                        <div
                            class="pago-datos"
                            data-pago="transferencia"
                        >

                            <div
                                class="pago-cuenta"
                                aria-label="Datos ficticios de la cuenta de destino"
                            >

                                <p>

                                    <span>Titular</span>

                                    <strong>Nuvia Viajes S.A.</strong>

                                </p>

                                <p>

                                    <span>CBU</span>

                                    <strong>0000003100012345678901</strong>

                                </p>

                                <p>

                                    <span>Alias</span>

                                    <strong>nuvia.viajes</strong>

                                </p>

                            </div>

                            <p class="pago-ayuda">

                                Cuentas ficticias, solo para esta simulación.
                                No realices transferencias reales.

                            </p>


                            <label
                                class="form-label"
                                for="entidad-transferencia"
                            >

                                Banco desde el que transferís

                            </label>

                            <select
                                class="form-select<?= claseErrorPago($errores, "entidad_transferencia") ?>"
                                id="entidad-transferencia"
                                name="entidad_transferencia"
                            >

                                <option value="">

                                    Elegí un banco

                                </option>

                                <?php foreach ($entidades["transferencia"] as $v => $n): ?>

                                    <option
                                        value="<?= escaparPago($v) ?>"
                                        <?= $entidadActual["transferencia"] === $v ? "selected" : "" ?>
                                    >

                                        <?= escaparPago($n) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php mostrarErrorPago($errores, "entidad_transferencia"); ?>


                            <label
                                class="form-label"
                                for="titularCuenta"
                            >

                                Nombre del titular de la cuenta

                            </label>

                            <input
                                class="form-control<?= claseErrorPago($errores, "dato_transferencia") ?>"
                                id="titularCuenta"
                                name="dato_transferencia"
                                type="text"
                                autocomplete="off"
                                placeholder="Nombre y apellido"
                                maxlength="100"
                                value="<?= escaparPago($datoActual["transferencia"]) ?>"
                            >

                            <?php mostrarErrorPago($errores, "dato_transferencia"); ?>

                        </div>


                        <!-- BILLETERA VIRTUAL -->

                        <div
                            class="pago-datos"
                            data-pago="billetera"
                        >

                            <label
                                class="form-label"
                                for="entidad-billetera"
                            >

                                Billetera virtual

                            </label>

                            <select
                                class="form-select<?= claseErrorPago($errores, "entidad_billetera") ?>"
                                id="entidad-billetera"
                                name="entidad_billetera"
                            >

                                <option value="">

                                    Elegí una billetera

                                </option>

                                <?php foreach ($entidades["billetera"] as $v => $n): ?>

                                    <option
                                        value="<?= escaparPago($v) ?>"
                                        <?= $entidadActual["billetera"] === $v ? "selected" : "" ?>
                                    >

                                        <?= escaparPago($n) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php mostrarErrorPago($errores, "entidad_billetera"); ?>


                            <label
                                class="form-label"
                                for="emailBilletera"
                            >

                                Correo de tu cuenta

                            </label>

                            <input
                                class="form-control<?= claseErrorPago($errores, "dato_billetera") ?>"
                                id="emailBilletera"
                                name="dato_billetera"
                                type="email"
                                autocomplete="off"
                                placeholder="ejemplo@correo.com"
                                maxlength="100"
                                value="<?= escaparPago($datoActual["billetera"]) ?>"
                            >

                            <?php mostrarErrorPago($errores, "dato_billetera"); ?>

                        </div>


                        <!-- RECORDAR PREFERENCIA -->

                        <label class="pago-recordar">

                            <input
                                type="checkbox"
                                name="guardarPreferencia"
                                value="1"
                                <?= $recordarPreferencia ? "checked" : "" ?>
                            >

                            <span>

                                Recordar algunos de estos datos
                                para próximas reservas

                            </span>

                        </label>

                        <?php mostrarErrorPago($errores, "guardarPreferencia"); ?>


                        <p class="pago-aviso">

                            <i
                                class="bi bi-shield-check"
                                aria-hidden="true"
                            ></i>

                            Simulación de pago: no se procesa dinero.
                            Utilizá únicamente datos ficticios.

                        </p>

                    <?php endif; ?>


                    <!-- BOTÓN DE CONFIRMACIÓN -->

                    <button
                        class="pago-boton"
                        type="submit"
                    >

                        <?php if ($esGratuita): ?>

                            Confirmar reserva gratuita

                        <?php else: ?>

                            Pagar $<?= number_format(
                                $totalPago,
                                2,
                                ",",
                                "."
                            ) ?>

                        <?php endif; ?>

                    </button>

                </form>

            <?php endif; ?>

        </section>

    </main>

    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <!-- EFECTO VISUAL DURANTE EL ENVÍO -->

    <script>

        const formularioPago =
            document.querySelector("main form");

        if (formularioPago) {

            formularioPago.addEventListener("submit", function (e) {

                // Simulación de procesamiento de 1 segundo
                e.preventDefault();

                const boton =
                    formularioPago.querySelector(".pago-boton");

                boton.disabled = true;
                boton.textContent = "Confirmando reserva...";

                setTimeout(function () {
                    formularioPago.submit();
                }, 1000);
            });

            // Al volver atrás, recargar para no dejar el botón bloqueado
            window.addEventListener("pageshow", function (e) {
                if (e.persisted) location.reload();
            });
        }


        // Cuenta regresiva: solo informativa
        const tiempo = document.getElementById("tiempoPago");

        if (tiempo) {
            const limite = Date.now() + Number(tiempo.dataset.segundos) * 1000;

            const actualizar = function () {
                const s = Math.max(0, Math.round((limite - Date.now()) / 1000));

                tiempo.textContent = s > 0
                    ? "Tiempo para pagar: " + Math.floor(s / 60) + ":" + String(s % 60).padStart(2, "0")
                    : "Se venció el plazo para pagar esta reserva.";

                if (s === 0) {
                    clearInterval(reloj);
                }
            };

            const reloj = setInterval(actualizar, 1000);
            actualizar();
        }

        // Solo formato
        const numero = document.getElementById("numeroTarjeta");

        if (numero) {
            numero.addEventListener("input", function () {
                const d = numero.value.replace(/\D/g, "").slice(0, 16);
                numero.value = (d.match(/.{1,4}/g) || []).join(" ");
            });
        }

        const vencimiento = document.getElementById("vencimiento");

        if (vencimiento) {
            vencimiento.addEventListener("input", function () {
                const d = vencimiento.value.replace(/\D/g, "").slice(0, 4);
                vencimiento.value = d.length > 2 ? d.slice(0, 2) + "/" + d.slice(2) : d;
            });
        }

    </script>

    <script>

        const campoCvv = document.getElementById("codigoSeguridad");
        const botonCvv = document.getElementById("mostrarCvv");

        if (campoCvv && botonCvv) {

            const iconoCvv = botonCvv.querySelector("i");

            function mostrarCvv() {

                campoCvv.type = "text";
                iconoCvv.className = "bi bi-eye-slash";
            }

            function ocultarCvv() {

                campoCvv.type = "password";
                iconoCvv.className = "bi bi-eye";
            }

            botonCvv.addEventListener("pointerdown", function (e) {

                e.preventDefault();

                botonCvv.setPointerCapture(e.pointerId);

                mostrarCvv();
            });

            botonCvv.addEventListener("pointerup", ocultarCvv);

            botonCvv.addEventListener("pointerleave", ocultarCvv);

            botonCvv.addEventListener("pointercancel", ocultarCvv);

            botonCvv.addEventListener("lostpointercapture", ocultarCvv);

            botonCvv.addEventListener("blur", ocultarCvv);

            window.addEventListener("blur", ocultarCvv);

            document.addEventListener("visibilitychange", ocultarCvv);

            // Accesibilidad mediante teclado

            botonCvv.addEventListener("keydown", function (e) {

                if (e.key === " " || e.key === "Enter") {

                    e.preventDefault();

                    mostrarCvv();
                }
            });

            botonCvv.addEventListener("keyup", ocultarCvv);
        }

    </script>

    <script src="../../js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php $conexion->close(); ?>