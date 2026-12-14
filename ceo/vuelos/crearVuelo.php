<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/formularios.php";
prepararFormulario('ceo/vuelos/crearVuelo.php');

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

    echo "El CEO no tiene una aerolínea asignada.";
    exit();

}

$codAerolinea = (int) $aerolinea["codAerolinea"];


// VALORES INICIALES

$origen = "";
$destino = "";
$fecha = "";
$hora = "";
$precio = "";
$asientos = "";

$error = "";
$errores = [];


// PROCESAR FORMULARIO

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $origen = trim($_POST["origen"] ?? "");
    $destino = trim($_POST["destino"] ?? "");
    $fecha = trim($_POST["fecha"] ?? "");
    $hora = trim($_POST["hora"] ?? "");
    $precio = trim($_POST["precio"] ?? "");
    $asientos = trim($_POST["asientos"] ?? "");


    // VALIDAR ORIGEN

    if ($origen === "") {

        $errores["origen"] =
            "Seleccione el aeropuerto de origen.";

    } elseif (
        mb_strlen($origen) > 200
        || validarAeropuerto($conexion, $origen) !== ""
    ) {

        $errores["origen"] =
            "El aeropuerto de origen no es válido.";

    }


    // VALIDAR DESTINO

    if ($destino === "") {

        $errores["destino"] =
            "Seleccione el aeropuerto de destino.";

    } elseif (
        mb_strlen($destino) > 200
        || validarAeropuerto($conexion, $destino) !== ""
    ) {

        $errores["destino"] =
            "El aeropuerto de destino no es válido.";

    }


    // ORIGEN Y DESTINO DIFERENTES

    if (
        !isset($errores["origen"])
        && !isset($errores["destino"])
        && $origen === $destino
    ) {

        $errores["destino"] =
            "El destino debe ser diferente del origen.";

    }


    // VALIDAR FECHA

    if ($fecha === "") {

        $errores["fecha"] =
            "Ingrese la fecha de salida.";

    } elseif (validarFecha($fecha) !== "") {

        $errores["fecha"] =
            "Ingrese una fecha válida.";

    } elseif ($fecha < date("Y-m-d")) {

        $errores["fecha"] =
            "La fecha no puede ser anterior a la actual.";

    }


    // VALIDAR HORA

    if ($hora === "") {

        $errores["hora"] =
            "Ingrese la hora de salida.";

    } elseif (validarHora($hora) !== "") {

        $errores["hora"] =
            "Ingrese una hora válida.";

    }


    // VALIDAR FECHA Y HORA DE SALIDA

    if (
        !isset($errores["fecha"])
        && !isset($errores["hora"])
        && validarSalidaVuelo($fecha, $hora) !== ""
    ) {

        $errores["hora"] =
            "La fecha y hora de salida deben ser futuras.";

    }


    // VALIDAR PRECIO

    if ($precio === "") {

        $errores["precio"] =
            "Ingrese el precio del vuelo.";

    } elseif (validarPrecio($precio) !== "") {

        $errores["precio"] =
            "Ingrese un precio entero mayor a 0.";

    } elseif ((float) $precio > 9999999) {

        $errores["precio"] =
            "El precio no puede superar los $9.999.999.";

    }


    // VALIDAR ASIENTOS

    if ($asientos === "") {

        $errores["asientos"] =
            "Ingrese la cantidad de asientos disponibles.";

    } elseif (
        validarEnteroPositivo($asientos) !== ""
        || (float) $asientos > 2147483647
    ) {

        $errores["asientos"] =
            "Ingrese una cantidad entera de asientos mayor a 0.";

    }


    // GUARDAR VUELO

    if (empty($errores)) {

        try {

            $creado = crearVuelo(
                $conexion,
                $codAerolinea,
                $origen,
                $destino,
                $fecha,
                $hora,
                (int) $precio,
                (int) $asientos
            );

            if ($creado) {

                header(
                    "Location: gestionVuelos.php?mensaje=creado",
                    true,
                    303
                );

                exit();

            }

            $error =
                "No se pudo crear el vuelo. Verifique los datos e inténtelo nuevamente.";

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $error =
                "Ocurrió un error al crear el vuelo. Inténtelo nuevamente.";

        }

    }

}


// CONSERVAR VALORES Y ERRORES

extract(
    terminarFormulario(
        'ceo/vuelos/crearVuelo.php',
        [
            "origen" => mb_substr($origen, 0, 200),
            "destino" => mb_substr($destino, 0, 200),
            "fecha" => mb_substr($fecha, 0, 10),
            "hora" => mb_substr($hora, 0, 5),
            "precio" => mb_substr($precio, 0, 10),
            "asientos" => mb_substr($asientos, 0, 10),
            "errores" => $errores,
            "error" => $error
        ],
        []
    ),
    EXTR_OVERWRITE
);


// OBTENER AEROPUERTOS UNA SOLA VEZ

$consultaAeropuertos = obtenerAeropuertos($conexion);

if (!$consultaAeropuertos) {

    error_log($conexion->error);

    exit("No se pudieron cargar los aeropuertos.");

}

$aeropuertos = $consultaAeropuertos->fetch_all(
    MYSQLI_ASSOC
);

$consultaAeropuertos->free();

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>

    <link rel="icon"
          href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>"
          type="image/png">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet"
          href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">

</head>


<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?>


    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <h1>Crear vuelo</h1>

            <p>
                Completa los datos del nuevo vuelo de tu aerolínea.
            </p>

        </section>


        <!-- FORMULARIO -->

        <section class="perfil-card">

            <?php if ($error !== "") { ?>

                <div class="alert alert-danger" role="alert">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            <?php } ?>


            <form method="POST" novalidate>

                <?= campoTokenFormulario() ?>


                <!-- ORIGEN Y DESTINO -->

                <div class="perfil-campos">

                    <!-- ORIGEN -->

                    <div>

                        <label for="origen" class="form-label">
                            Origen
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-geo-alt"></i>

                            <select
                                class="form-select <?= isset($errores["origen"]) ? "is-invalid" : "" ?>"
                                id="origen"
                                name="origen"
                                style="padding-left: 50px;"
                                required
                            >

                                <option value="">
                                    Seleccione el aeropuerto de origen
                                </option>

                                <?php foreach ($aeropuertos as $aeropuerto) { ?>

                                    <?php

                                    $valorAeropuerto =
                                        $aeropuerto["nombreCiudad"]
                                        . " - "
                                        . $aeropuerto["codigoIATA"]
                                        . " - "
                                        . $aeropuerto["nombreAeropuerto"];

                                    $textoAeropuerto =
                                        $aeropuerto["nombreCiudad"]
                                        . " ("
                                        . $aeropuerto["codigoIATA"]
                                        . ") - "
                                        . $aeropuerto["nombrePais"];

                                    ?>

                                    <option
                                        value="<?= htmlspecialchars($valorAeropuerto, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $origen === $valorAeropuerto ? "selected" : "" ?>
                                    >

                                        <?= htmlspecialchars(
                                            $textoAeropuerto,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>

                        <?php if (isset($errores["origen"])) { ?>

                            <div class="text-danger small mt-1">

                                <?= htmlspecialchars($errores["origen"]) ?>

                            </div>

                        <?php } ?>

                    </div>


                    <!-- DESTINO -->

                    <div>

                        <label for="destino" class="form-label">
                            Destino
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-geo-alt-fill"></i>

                            <select
                                class="form-select <?= isset($errores["destino"]) ? "is-invalid" : "" ?>"
                                id="destino"
                                name="destino"
                                style="padding-left: 50px;"
                                required
                            >

                                <option value="">
                                    Seleccione el aeropuerto de destino
                                </option>

                                <?php foreach ($aeropuertos as $aeropuerto) { ?>

                                    <?php

                                    $valorAeropuerto =
                                        $aeropuerto["nombreCiudad"]
                                        . " - "
                                        . $aeropuerto["codigoIATA"]
                                        . " - "
                                        . $aeropuerto["nombreAeropuerto"];

                                    $textoAeropuerto =
                                        $aeropuerto["nombreCiudad"]
                                        . " ("
                                        . $aeropuerto["codigoIATA"]
                                        . ") - "
                                        . $aeropuerto["nombrePais"];

                                    ?>

                                    <option
                                        value="<?= htmlspecialchars($valorAeropuerto, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $destino === $valorAeropuerto ? "selected" : "" ?>
                                    >

                                        <?= htmlspecialchars(
                                            $textoAeropuerto,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>

                        <?php if (isset($errores["destino"])) { ?>

                            <div class="text-danger small mt-1">

                                <?= htmlspecialchars($errores["destino"]) ?>

                            </div>

                        <?php } ?>

                    </div>

                </div>


                <!-- FECHA Y HORA -->

                <div class="perfil-campos"
                     style="margin-top: 25px;">

                    <!-- FECHA -->

                    <div>

                        <label for="fecha" class="form-label">
                            Fecha de salida
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-calendar"></i>

                            <input
                                type="date"
                                class="form-control <?= isset($errores["fecha"]) ? "is-invalid" : "" ?>"
                                id="fecha"
                                name="fecha"
                                min="<?= date('Y-m-d') ?>"
                                max="9999-12-31"
                                value="<?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >

                        </div>

                        <?php if (isset($errores["fecha"])) { ?>

                            <div class="text-danger small mt-1">

                                <?= htmlspecialchars($errores["fecha"]) ?>

                            </div>

                        <?php } ?>

                    </div>


                    <!-- HORA -->

                    <div>

                        <label for="hora" class="form-label">
                            Hora de salida
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-clock"></i>

                            <input
                                type="time"
                                class="form-control <?= isset($errores["hora"]) ? "is-invalid" : "" ?>"
                                id="hora"
                                name="hora"
                                value="<?= htmlspecialchars($hora, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >

                        </div>

                        <?php if (isset($errores["hora"])) { ?>

                            <div class="text-danger small mt-1">

                                <?= htmlspecialchars($errores["hora"]) ?>

                            </div>

                        <?php } ?>

                    </div>

                </div>


                <!-- PRECIO Y ASIENTOS -->

                <div class="perfil-campos"
                     style="margin-top: 25px;">

                    <!-- PRECIO -->

                    <div>

                        <label for="precio" class="form-label">
                            Precio
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-currency-dollar"></i>

                            <input
                                type="number"
                                class="form-control <?= isset($errores["precio"]) ? "is-invalid" : "" ?>"
                                id="precio"
                                name="precio"
                                min="1"
                                max="9999999"
                                step="1"
                                placeholder="Ej. 50000"
                                value="<?= htmlspecialchars($precio, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >

                        </div>

                        <?php if (isset($errores["precio"])) { ?>

                            <div class="text-danger small mt-1">

                                <?= htmlspecialchars($errores["precio"]) ?>

                            </div>

                        <?php } ?>

                    </div>


                    <!-- ASIENTOS -->

                    <div>

                        <label for="asientos" class="form-label">
                            Asientos disponibles
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-person"></i>

                            <input
                                type="number"
                                class="form-control <?= isset($errores["asientos"]) ? "is-invalid" : "" ?>"
                                id="asientos"
                                name="asientos"
                                min="1"
                                max="2147483647"
                                step="1"
                                placeholder="Ej. 150"
                                value="<?= htmlspecialchars($asientos, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >

                        </div>

                        <?php if (isset($errores["asientos"])) { ?>

                            <div class="text-danger small mt-1">

                                <?= htmlspecialchars($errores["asientos"]) ?>

                            </div>

                        <?php } ?>

                    </div>

                </div>


                <!-- BOTONES -->

                <div class="perfil-acciones">

                    <a href="gestionVuelos.php"
                       class="btn btn-outline-secondary me-2">

                        Cancelar

                    </a>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-plus-lg"></i>

                        Crear vuelo

                    </button>

                </div>

            </form>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>