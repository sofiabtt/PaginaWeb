<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../php/formularios.php";
prepararFormulario('admin/aerolineas/crearAerolinea.php');

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('administrador');

require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasActividad.php";


// INICIALIZAR VARIABLES

$nombre = "";
$iata = "";
$descripcion = "";
$codPais = "";

$mensaje = "";
$errorNombre = "";
$errorIata = "";
$errorDescripcion = "";
$errorPais = "";

$aerolineaParaReactivar = null;


// PROCESAR FORMULARIO

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombreAerolinea"] ?? "");

    $iata = strtoupper(
        trim($_POST["codigoIATA"] ?? "")
    );

    $descripcion = trim(
        $_POST["descripcionAerolinea"] ?? ""
    );

    $codPais = $_POST["codPais"] ?? "";


    // VALIDACIONES INDIVIDUALES

    $errorNombre = validarTexto($nombre, 100);

    $errorIata = validarIATA($iata);

    $errorDescripcion = validarTexto(
        $descripcion,
        200
    );

    $errorPais = validarCodigoExistente(
        $conexion,
        $codPais,
        "pais"
    );


    // COMPROBAR SI CORRESPONDE REACTIVAR UNA AEROLÍNEA

    if ($errorNombre === "" && $errorIata === "") {

        $aerolineaExistente = buscarAerolineaPorNombreIata(
            $conexion,
            $nombre,
            $iata
        );

        if (
            $aerolineaExistente &&
            (int) $aerolineaExistente["activoAerolinea"] === 0
        ) {

            $aerolineaParaReactivar = $aerolineaExistente;

        }

    }


    // VALIDAR NOMBRE DUPLICADO

    if (
        $errorNombre === "" &&
        !$aerolineaParaReactivar
    ) {

        if (existeNombreAerolinea($conexion, $nombre)) {

            $errorNombre =
                "Ya existe una aerolínea con ese nombre.";

        }

    }


    // VALIDAR CÓDIGO IATA DUPLICADO

    if (
        $errorIata === "" &&
        !$aerolineaParaReactivar
    ) {

        if (existeIataAerolinea($conexion, $iata)) {

            $errorIata =
                "Ya existe una aerolínea con ese código IATA.";

        }

    }


    // CREAR O REACTIVAR SI NO HAY ERRORES

    if (
        $errorNombre === "" &&
        $errorIata === "" &&
        $errorDescripcion === "" &&
        $errorPais === ""
    ) {

        $operacionCorrecta = false;

        try {

            if ($aerolineaParaReactivar) {

                // REACTIVAR AEROLÍNEA EXISTENTE

                $operacionCorrecta = reactivarAerolinea(
                    $conexion,
                    (int) $aerolineaParaReactivar["codAerolinea"],
                    $nombre,
                    $iata,
                    $descripcion,
                    (int) $codPais
                );

            } else {

                // CREAR NUEVA AEROLÍNEA

                $operacionCorrecta = crearAerolinea(
                    $conexion,
                    $nombre,
                    $iata,
                    $descripcion,
                    (int) $codPais
                );

            }

            if (!$operacionCorrecta) {

                $mensaje =
                    "No se pudo completar la operación. "
                    . "Volvé a intentarlo.";

            }

        } catch (mysqli_sql_exception $e) {

            // CONTROLAR DUPLICADOS GENERADOS
            // POR SOLICITUDES SIMULTÁNEAS

            if ((int) $e->getCode() === 1062) {

                $codExcluir = $aerolineaParaReactivar
                    ? (int) $aerolineaParaReactivar["codAerolinea"]
                    : 0;

                if (
                    existeNombreAerolinea(
                        $conexion,
                        $nombre,
                        $codExcluir
                    )
                ) {

                    $errorNombre =
                        "Ya existe una aerolínea con ese nombre.";

                }

                if (
                    existeIataAerolinea(
                        $conexion,
                        $iata,
                        $codExcluir
                    )
                ) {

                    $errorIata =
                        "Ya existe una aerolínea con ese código IATA.";

                }

                if (
                    $errorNombre === "" &&
                    $errorIata === ""
                ) {

                    $mensaje =
                        "Ya existe una aerolínea con esos datos.";

                }

            } else {

                error_log(
                    "Error al crear o reactivar aerolínea: "
                    . $e->getMessage()
                );

                $mensaje =
                    "Ocurrió un error al guardar la aerolínea.";

            }

        } catch (Throwable $e) {

            error_log(
                "Error al guardar aerolínea: "
                . $e->getMessage()
            );

            $mensaje =
                "Ocurrió un error al guardar la aerolínea.";

        }


        // REGISTRAR ACTIVIDAD Y REDIRIGIR

        if ($operacionCorrecta) {

            try {

                if ($aerolineaParaReactivar) {

                    registrarActividad(
                        $conexion,
                        "Administrador",
                        "Reactivó la aerolínea " . $nombre
                    );

                } else {

                    registrarActividad(
                        $conexion,
                        "Administrador",
                        "Creó la aerolínea " . $nombre
                    );

                }

            } catch (Throwable $e) {

                error_log(
                    "Error al registrar actividad de aerolínea: "
                    . $e->getMessage()
                );

            }

            header(
                $aerolineaParaReactivar
                    ? "Location: gestionAerolineas.php?reactivada=1"
                    : "Location: gestionAerolineas.php?creada=1",
                true,
                303
            );

            exit;

        }

    }


    // EVITAR CONSERVAR DATOS DEMASIADO LARGOS

    if (mb_strlen($nombre, "UTF-8") > 100) {

        $nombre = "";

    }

    if (mb_strlen($iata, "UTF-8") > 3) {

        $iata = "";

    }

    if (mb_strlen($descripcion, "UTF-8") > 200) {

        $descripcion = "";

    }

    if ($errorPais !== "") {

        $codPais = "";

    }

}


// RECUPERAR DATOS Y ERRORES MEDIANTE PRG

$estado = terminarFormulario(
    'admin/aerolineas/crearAerolinea.php',
    [
        'mensaje' => $mensaje,
        'errorNombre' => $errorNombre,
        'errorIata' => $errorIata,
        'errorDescripcion' => $errorDescripcion,
        'errorPais' => $errorPais,
        'nombre' => $nombre,
        'iata' => $iata,
        'descripcion' => $descripcion,
        'codPais' => $codPais
    ]
);

$mensaje = $estado["mensaje"];

$errorNombre = $estado["errorNombre"];
$errorIata = $estado["errorIata"];
$errorDescripcion = $estado["errorDescripcion"];
$errorPais = $estado["errorPais"];

$nombre = $estado["nombre"];
$iata = $estado["iata"];
$descripcion = $estado["descripcion"];
$codPais = $estado["codPais"];


// OBTENER PAÍSES

$resultadoPaises = obtenerPaises($conexion);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Administrador</title>

    <link
        rel="icon"
        href="../../imagenes/logo.png"
        type="image/png"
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
        href="<?= htmlspecialchars(
            urlApp('css/estilos.css'),
            ENT_QUOTES,
            'UTF-8'
        ) ?>?v=20261108"
    >

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido">

            <div>

                <h1>
                    Crear aerolínea
                </h1>

                <p>
                    Ingresá los datos de la nueva aerolínea.
                </p>

            </div>

        </section>


        <?php if ($mensaje !== "") { ?>

            <div class="alert alert-danger text-break">

                <?= htmlspecialchars(
                    $mensaje,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php } ?>


        <section class="container-fluid px-0">

            <div
                class="card shadow-sm border-0 mx-auto"
                style="max-width: 850px;"
            >

                <div class="card-body p-4 p-md-5">

                    <form
                        method="POST"
                        action="crearAerolinea.php"
                        novalidate
                    >

                        <?= campoTokenFormulario() ?>


                        <!-- NOMBRE -->

                        <div class="mb-3">

                            <label
                                for="nombreAerolinea"
                                class="form-label fw-semibold"
                            >
                                Nombre de la aerolínea
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="nombreAerolinea"
                                name="nombreAerolinea"
                                maxlength="100"
                                value="<?= htmlspecialchars(
                                    $nombre,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                required
                            >

                            <?php if ($errorNombre !== "") { ?>

                                <div class="text-danger small mt-1 text-break">

                                    <?= htmlspecialchars(
                                        $errorNombre,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php } ?>

                        </div>


                        <!-- CÓDIGO IATA -->

                        <div class="mb-3">

                            <label
                                for="codigoIATA"
                                class="form-label fw-semibold"
                            >

                                Código IATA

                                <span class="text-muted fw-normal">
                                    (3 letras)
                                </span>

                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="codigoIATA"
                                name="codigoIATA"
                                minlength="3"
                                maxlength="3"
                                pattern="[A-Za-z]{3}"
                                value="<?= htmlspecialchars(
                                    $iata,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                required
                            >

                            <?php if ($errorIata !== "") { ?>

                                <div class="text-danger small mt-1 text-break">

                                    <?= htmlspecialchars(
                                        $errorIata,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php } ?>

                        </div>


                        <!-- PAÍS -->

                        <div class="mb-3">

                            <label
                                for="codPais"
                                class="form-label fw-semibold"
                            >
                                País
                            </label>

                            <select
                                class="form-select"
                                id="codPais"
                                name="codPais"
                                required
                            >

                                <option value="">
                                    Seleccioná un país
                                </option>

                                <?php while (
                                    $pais = $resultadoPaises->fetch_assoc()
                                ) { ?>

                                    <option
                                        value="<?= (int) $pais["codPais"] ?>"

                                        <?= (string) $codPais ===
                                            (string) $pais["codPais"]
                                            ? "selected"
                                            : "" ?>
                                    >

                                        <?= htmlspecialchars(
                                            $pais["nombrePais"],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php } ?>

                            </select>

                            <?php if ($errorPais !== "") { ?>

                                <div class="text-danger small mt-1 text-break">

                                    <?= htmlspecialchars(
                                        $errorPais,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php } ?>

                        </div>


                        <!-- DESCRIPCIÓN -->

                        <div class="mb-4">

                            <label
                                for="descripcionAerolinea"
                                class="form-label fw-semibold"
                            >
                                Descripción
                            </label>

                            <textarea
                                class="form-control"
                                id="descripcionAerolinea"
                                name="descripcionAerolinea"
                                maxlength="200"
                                rows="4"
                                required
                            ><?= htmlspecialchars(
                                $descripcion,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?></textarea>

                            <?php if ($errorDescripcion !== "") { ?>

                                <div class="text-danger small mt-1 text-break">

                                    <?= htmlspecialchars(
                                        $errorDescripcion,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                            <?php } ?>

                        </div>


                        <!-- BOTONES -->

                        <div class="d-flex flex-wrap justify-content-end gap-2">

                            <a
                                href="<?= htmlspecialchars(
                                    urlApp(
                                        'admin/aerolineas/gestionAerolineas.php'
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                class="btn btn-secondary"
                            >
                                Cancelar
                            </a>

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i class="bi bi-plus-lg"></i>

                                Crear aerolínea

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(
        urlApp('js/bootstrap.bundle.min.js'),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>

</body>

</html>