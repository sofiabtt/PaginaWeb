<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

include "../../php/consultasAerolineas.php";
include "../../php/consultasActividad.php";

$nombre = "";
$iata = "";
$descripcion = "";
$codPais = "";
$mensaje = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = trim(($_POST["nombreAerolinea"] ?? ""));
    $iata = strtoupper(trim(($_POST["codigoIATA"] ?? "")));
    $descripcion = trim(($_POST["descripcionAerolinea"] ?? ""));
    $codPais = ($_POST["codPais"] ?? "");


    // VALIDAR CÓDIGO IATA

    if (($mensaje = primerError(validarTexto($nombre, 100), validarIATA($iata), validarTexto($descripcion, 200), validarCodigoExistente($conexion, $codPais, "pais"))) !== "") {

    } else {

        // CREAR AEROLÍNEA

        if (crearAerolinea($conexion, $nombre, $iata, $descripcion, $codPais)) {

            registrarActividad(
                $conexion,
                "Administrador",
                "Creó la aerolínea " . $nombre
            );

            header("Location: gestionAerolineas.php?creada=1");

            exit;

        } else {

            $mensaje = "Ocurrió un error al crear la aerolínea.";

        }

    }

}

$resultadoPaises = obtenerPaises($conexion);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title> Nuvia - Administrador </title>

    <link rel="icon" href="../../imagenes/logo.png" type="image/png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">
    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

</head>
<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main class="contenido-admin">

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

        <?php if ($mensaje != "") { ?>

            <div class="alert alert-danger">

                <?php echo $mensaje; ?>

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

                            <input maxlength="100"
                                type="text"
                                class="form-control"
                                id="nombreAerolinea"
                                name="nombreAerolinea"
                                value="<?php echo htmlspecialchars($nombre); ?>"
                                required
                            >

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
                                title="El código IATA debe tener exactamente 3 letras."
                                value="<?php echo htmlspecialchars($iata); ?>"
                                required
                            >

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


                                <?php while ($pais = $resultadoPaises->fetch_assoc()) { ?>

                                    <option
                                        value="<?php echo $pais["codPais"]; ?>"
                                        <?php
                                        if ($codPais == $pais["codPais"]) {
                                            echo "selected";
                                        }
                                        ?>
                                    >
                                        <?php echo htmlspecialchars($pais["nombrePais"]); ?>
                                    </option>

                                <?php } ?>


                            </select>

                        </div>

                        <!-- DESCRIPCIÓN -->

                        <div class="mb-4">

                            <label
                                for="descripcionAerolinea"
                                class="form-label fw-semibold"
                            >
                                Descripción
                            </label>

                            <textarea maxlength="200"
                                class="form-control"
                                id="descripcionAerolinea"
                                name="descripcionAerolinea"
                                rows="4"
                                required
                            ><?php echo htmlspecialchars($descripcion); ?></textarea>

                        </div>

                        <!-- BOTONES -->

                        <div class="d-flex justify-content-end gap-2">

                            <a
                                href="/admin/aerolineas/gestionAerolineas.php"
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

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>