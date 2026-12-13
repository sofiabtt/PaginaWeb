<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../php/formularios.php';
prepararFormulario('ceo/vuelos/crearVuelo.php');

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('ceo');

include "../../php/consultasCeos.php";
include "../../php/consultasAerolineas.php";
include "../../php/consultasVuelos.php";


// VERIFICAR CEO

verificarCeo();


// OBTENER CÓDIGO DEL CEO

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

$codAerolinea = $aerolinea["codAerolinea"];


$error = "";


// CREAR VUELO

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $origen = trim(($_POST["origen"] ?? ""));
    $destino = trim(($_POST["destino"] ?? ""));
    $fecha = ($_POST["fecha"] ?? "");
    $hora = ($_POST["hora"] ?? "");
    $precio = ($_POST["precio"] ?? "");
    $asientos = ($_POST["asientos"] ?? "");


    // VALIDACIONES

    if (($error = erroresCampos([
        'Origen' => validarAeropuerto($conexion, $origen),
        'Destino' => validarAeropuerto($conexion, $destino),
        'Salida' => validarSalidaVuelo($fecha, $hora),
        'Precio' => validarPrecio($precio),
        'Asientos' => validarEnteroPositivo($asientos)
    ])) !== '') {
        // Mostrar todos los campos inválidos.
    } elseif ($origen == $destino) {

        $error = "El origen y el destino no pueden ser iguales.";

    } elseif (
        strtotime($fecha) <
        strtotime(date("Y-m-d"))
    ) {

        $error = "La fecha de salida no puede ser anterior a la fecha actual.";

    } elseif ($precio <= 0) {

        $error = "El precio debe ser mayor a 0.";

    } elseif ($asientos <= 0) {

        $error = "La cantidad de asientos debe ser mayor a 0.";

    }


    // GUARDAR VUELO

    if (empty($error)) {

        if (
            crearVuelo(
                $conexion,
                $codAerolinea,
                $origen,
                $destino,
                $fecha,
                $hora,
                $precio,
                $asientos
            )
        ) {

            header("Location: gestionVuelos.php?mensaje=creado");
            exit();

        } else {

            $error = "No se pudo crear el vuelo.";

        }

    }

}


// OBTENER AEROPUERTOS

$consultaAeropuertos = obtenerAeropuertos($conexion);

$consultaAeropuertosDestino = obtenerAeropuertos($conexion);


if (!$consultaAeropuertos) {

    error_log($conexion->error);
    exit("No se pudieron cargar los aeropuertos.");

}

require_once __DIR__ . '/../../php/conexionBD.php';
// PRG: recuperar sólo presentación y valores no sensibles.
extract(terminarFormulario('ceo/vuelos/crearVuelo.php', [
    'error' => $error ?? ''
], ['origen', 'destino', 'fecha', 'hora', 'precio', 'asientos']), EXTR_OVERWRITE);


?>


<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - CEO</title>

    <link rel="icon" href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>" type="image/png">

    <!-- Bootstrap -->
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>


<body class="nuvia-panel nuvia-navbar">

    <!-- NAVBAR -->

    <?php include __DIR__ . "/../includes/navbarCeo.php"; ?> 

    <main class="contenido-admin">

        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <h1>
                Crear vuelo
            </h1>

            <p>
                Completa los datos del nuevo vuelo de tu aerolínea.
            </p>

        </section>


        <!-- FORMULARIO -->

        <section class="perfil-card">

            <?php if (!empty($error)) { ?>

                <div class="alert alert-danger" role="alert">

                    <?php
                    echo htmlspecialchars($error);
                    ?>

                </div>

            <?php } ?>


            <form method="POST">
                <?= campoTokenFormulario() ?>

                <!-- ORIGEN Y DESTINO -->

                <div class="perfil-campos">


                    <!-- ORIGEN -->

                    <div>

                        <label
                            for="origen"
                            class="form-label"
                        >
                            Origen
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-geo-alt"></i>

                            <select
                                class="form-select"
                                id="origen"
                                name="origen"
                                style="padding-left: 50px;"
                                required
                            >

                                <option value="">
                                    Seleccione el aeropuerto de origen
                                </option>


                                <?php

                                while (
                                    $aeropuerto =
                                    $consultaAeropuertos->fetch_assoc()
                                ) {

                                ?>

                                    <option
                                        value="<?php
                                            echo htmlspecialchars(
                                                $aeropuerto["nombreCiudad"]
                                                . " - "
                                                . $aeropuerto["codigoIATA"]
                                                . " - "
                                                . $aeropuerto["nombreAeropuerto"]
                                            );
                                        ?>"
                                        <?php

                                        $valorAeropuerto =
                                            $aeropuerto["nombreCiudad"]
                                            . " - "
                                            . $aeropuerto["codigoIATA"]
                                            . " - "
                                            . $aeropuerto["nombreAeropuerto"];

                                        if (
                                            isset($_POST["origen"]) &&
                                            ($_POST["origen"] ?? "") == $valorAeropuerto
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        <?php

                                        echo htmlspecialchars(
                                            $aeropuerto["nombreCiudad"]
                                            . " ("
                                            . $aeropuerto["codigoIATA"]
                                            . ") - "
                                            . $aeropuerto["nombrePais"]
                                        );

                                        ?>

                                    </option>

                                <?php

                                }

                                ?>

                            </select>

                        </div>

                    </div>



                    <!-- DESTINO -->

                    <div>

                        <label
                            for="destino"
                            class="form-label"
                        >
                            Destino
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-geo-alt-fill"></i>

                            <select
                                class="form-select"
                                id="destino"
                                name="destino"
                                style="padding-left: 50px;"
                                required
                            >

                                <option value="">
                                    Seleccione el aeropuerto de destino
                                </option>


                                <?php

                                $consultaAeropuertosDestino =
                                    $conexion->query("
                                        SELECT
                                            a.codigoIATA,
                                            a.nombreAeropuerto,
                                            c.nombreCiudad,
                                            p.nombrePais

                                        FROM aeropuertos a

                                        INNER JOIN ciudades c
                                            ON a.codCiudad = c.codCiudad

                                        INNER JOIN paises p
                                            ON c.codPais = p.codPais

                                        ORDER BY
                                            p.nombrePais,
                                            c.nombreCiudad
                                    ");


                                if (!$consultaAeropuertosDestino) {

                                    error_log($conexion->error);
                                    exit("No se pudieron cargar los aeropuertos.");

                                }


                                while (
                                    $aeropuerto =
                                    $consultaAeropuertosDestino->fetch_assoc()
                                ) {

                                ?>

                                    <option
                                        value="<?php
                                            echo htmlspecialchars(
                                                $aeropuerto["nombreCiudad"]
                                                . " - "
                                                . $aeropuerto["codigoIATA"]
                                                . " - "
                                                . $aeropuerto["nombreAeropuerto"]
                                            );
                                        ?>"
                                        <?php

                                        $valorAeropuerto =
                                            $aeropuerto["nombreCiudad"]
                                            . " - "
                                            . $aeropuerto["codigoIATA"]
                                            . " - "
                                            . $aeropuerto["nombreAeropuerto"];

                                        if (
                                            isset($_POST["destino"]) &&
                                            ($_POST["destino"] ?? "") == $valorAeropuerto
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        <?php

                                        echo htmlspecialchars(
                                            $aeropuerto["nombreCiudad"]
                                            . " ("
                                            . $aeropuerto["codigoIATA"]
                                            . ") - "
                                            . $aeropuerto["nombrePais"]
                                        );

                                        ?>

                                    </option>

                                <?php

                                }

                                ?>

                            </select>

                        </div>

                    </div>


                </div>


                <!-- FECHA Y HORA -->

                <div
                    class="perfil-campos"
                    style="margin-top: 25px;"
                >


                    <!-- FECHA -->

                    <div>

                        <label
                            for="fecha"
                            class="form-label"
                        >
                            Fecha de salida
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-calendar"></i>

                            <input max="9999-12-31" min="<?= date('Y-m-d') ?>"
                            type="date"
                            class="form-control"
                            id="fecha"
                            name="fecha"
                            placeholder="Seleccioná fecha"
                            value="<?= htmlspecialchars($_POST['fecha'] ?? '', ENT_QUOTES, 'UTF-8') ?>"

                            required
                        >

                        </div>

                    </div>



                    <!-- HORA -->

                    <div>

                        <label
                            for="hora"
                            class="form-label"
                        >
                            Hora de salida
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-clock"></i>

                            <input
                                type="time"
                                class="form-control"
                                id="hora"
                                name="hora"
                                value="<?php
                                    echo isset($_POST["hora"])
                                        ? htmlspecialchars(($_POST["hora"] ?? ""))
                                        : "";
                                ?>"
                                required
                            >

                        </div>

                    </div>


                </div>


                <!-- PRECIO Y ASIENTOS -->

                <div
                    class="perfil-campos"
                    style="margin-top: 25px;"
                >


                    <!-- PRECIO -->

                    <div>

                        <label
                            for="precio"
                            class="form-label"
                        >
                            Precio
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-currency-dollar"></i>

                            <input max="9999999999"
                                type="number"
                                class="form-control"
                                id="precio"
                                name="precio"
                                min="1"
                                step="1"
                                placeholder="Ej. 50000"
                                value="<?php
                                    echo isset($_POST["precio"])
                                        ? htmlspecialchars(($_POST["precio"] ?? ""))
                                        : "";
                                ?>"
                                required
                            >

                        </div>

                    </div>



                    <!-- ASIENTOS -->

                    <div>

                        <label
                            for="asientos"
                            class="form-label"
                        >
                            Asientos disponibles
                        </label>

                        <div class="campo-icono">

                            <i class="bi bi-person"></i>

                            <input max="2147483647"
                                type="number"
                                class="form-control"
                                id="asientos"
                                name="asientos"
                                min="1"
                                step="1"
                                placeholder="Ej. 150"
                                value="<?php
                                    echo isset($_POST["asientos"])
                                        ? htmlspecialchars(($_POST["asientos"] ?? ""))
                                        : "";
                                ?>"
                                required
                            >

                        </div>

                    </div>


                </div>


                <!-- BOTONES -->

                <div class="perfil-acciones">


                    <a
                        href="gestionVuelos.php"
                        class="btn btn-outline-secondary me-2"
                    >
                        Cancelar
                    </a>


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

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
