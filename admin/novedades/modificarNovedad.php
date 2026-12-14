<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../php/formularios.php';
prepararFormulario('admin/novedades/modificarNovedad.php');

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasNovedades.php';
require_once __DIR__ . '/../../php/consultasActividad.php';


// OBTENER NOVEDAD

$id = (int) ($_GET["id"] ?? 0);

$novedad = $id > 0
    ? obtenerNovedad($conexion, $id)
    : null;


// VERIFICAR QUE LA NOVEDAD EXISTA Y ESTÉ ACTIVA

if (!$novedad || (int) $novedad["activoNovedad"] !== 1) {

    header("Location: gestionNovedades.php", true, 303);
    exit;

}


// VALORES INICIALES

$error = "";
$errorTexto = "";
$errorPublicacion = "";
$errorExpiracion = "";

$texto = $novedad["textoNovedad"];
$fechaPublicacion = $novedad["fechaPublicacionNovedad"];
$fechaExpiracion = $novedad["fechaExpiracionNovedad"];

$fechaPublicacionOriginal = $novedad["fechaPublicacionNovedad"];


// PROCESAR FORMULARIO

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $texto = trim($_POST["textoNovedad"] ?? "");
    $fechaPublicacion = $_POST["fechaPublicacionNovedad"] ?? "";
    $fechaExpiracion = $_POST["fechaExpiracionNovedad"] ?? "";

    $hoy = date("Y-m-d");


    // VALIDACIONES

    $errorTexto = validarTexto($texto, 200);

    $errorPublicacion = validarFecha($fechaPublicacion);

    $errorExpiracion = validarFecha($fechaExpiracion);


    // VALIDAR FECHA DE PUBLICACIÓN

    if ($errorPublicacion === "") {

        if (
            $fechaPublicacion !== $fechaPublicacionOriginal
            && $fechaPublicacion < $hoy
        ) {

            $errorPublicacion = "La fecha de publicación no puede ser anterior a la fecha actual.";

        }

    }


    // VALIDAR FECHA DE EXPIRACIÓN

    if ($errorExpiracion === "") {

        if ($fechaExpiracion < $hoy) {

            $errorExpiracion = "La fecha de expiración no puede ser anterior a la fecha actual.";

        } elseif (
            validarFecha($fechaPublicacion) === ""
            && $fechaExpiracion < $fechaPublicacion
        ) {

            $errorExpiracion = "La fecha de expiración no puede ser anterior a la fecha de publicación.";

        }

    }


    // MODIFICAR NOVEDAD

    if (
        $errorTexto === ""
        && $errorPublicacion === ""
        && $errorExpiracion === ""
    ) {

        $operacionCorrecta = false;

        try {

            $operacionCorrecta = modificarNovedad(
                $conexion,
                $id,
                $texto,
                $fechaPublicacion,
                $fechaExpiracion
            );

        } catch (Throwable $e) {

            error_log("Error al modificar novedad: " . $e->getMessage());

        }

        if ($operacionCorrecta) {

            try {

                registrarActividad(
                    $conexion,
                    "Administrador",
                    "Modificó la novedad #" . $id
                );

            } catch (Throwable $e) {

                error_log("Error al registrar actividad: " . $e->getMessage());

            }

            header("Location: gestionNovedades.php?modificada=1", true, 303);
            exit;

        }

        $error = "No se pudo modificar la novedad. Intentá nuevamente.";

    }


    // EVITAR CONSERVAR VALORES FUERA DE LOS LÍMITES

    if (mb_strlen($texto, "UTF-8") > 200) {

        $texto = "";

    }

    if (validarFecha($fechaPublicacion) !== "") {

        $fechaPublicacion = "";

    }

    if (validarFecha($fechaExpiracion) !== "") {

        $fechaExpiracion = "";

    }

}


// RECUPERAR DATOS Y ERRORES DEL FORMULARIO

extract(
    terminarFormulario(
        'admin/novedades/modificarNovedad.php',
        [
            'error' => $error,
            'errorTexto' => $errorTexto,
            'errorPublicacion' => $errorPublicacion,
            'errorExpiracion' => $errorExpiracion,
            'texto' => $texto,
            'fechaPublicacion' => $fechaPublicacion,
            'fechaExpiracion' => $fechaExpiracion
        ],
        [],
        ['id' => $id]
    ),
    EXTR_OVERWRITE
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Administrador</title>

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">
    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido">

            <div>

                <h1>Modificar Novedad</h1>

                <p>Editá los datos de la novedad.</p>

            </div>

        </section>

        <section class="tabla-contenedor">

            <form
                method="POST"
                action="modificarNovedad.php?id=<?= $id ?>"
                novalidate
            >

                <?= campoTokenFormulario() ?>

                <?php if ($error !== "") { ?>

                    <div class="alert alert-danger" role="alert">

                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                    </div>

                <?php } ?>


                <!-- TEXTO -->

                <div class="mb-3">

                    <label for="textoNovedad" class="form-label">

                        Novedad

                    </label>

                    <textarea
                        class="form-control"
                        id="textoNovedad"
                        name="textoNovedad"
                        maxlength="200"
                        rows="3"
                        required
                    ><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></textarea>

                    <?php if ($errorTexto !== "") { ?>

                        <div class="text-danger small mt-1 text-break">

                            <?= htmlspecialchars($errorTexto, ENT_QUOTES, 'UTF-8') ?>

                        </div>

                    <?php } ?>

                </div>


                <!-- FECHA DE PUBLICACIÓN -->

                <div class="mb-3">

                    <label for="fechaPublicacionNovedad" class="form-label">

                        Fecha de publicación

                    </label>

                    <input
                        type="date"
                        class="form-control"
                        id="fechaPublicacionNovedad"
                        name="fechaPublicacionNovedad"
                        value="<?= htmlspecialchars($fechaPublicacion, ENT_QUOTES, 'UTF-8') ?>"
                        min="<?= htmlspecialchars(min($fechaPublicacionOriginal, date('Y-m-d')), ENT_QUOTES, 'UTF-8') ?>"
                        max="9999-12-31"
                        required
                    >

                    <?php if ($errorPublicacion !== "") { ?>

                        <div class="text-danger small mt-1 text-break">

                            <?= htmlspecialchars($errorPublicacion, ENT_QUOTES, 'UTF-8') ?>

                        </div>

                    <?php } ?>

                </div>


                <!-- FECHA DE EXPIRACIÓN -->

                <div class="mb-3">

                    <label for="fechaExpiracionNovedad" class="form-label">

                        Fecha de expiración

                    </label>

                    <input
                        type="date"
                        class="form-control"
                        id="fechaExpiracionNovedad"
                        name="fechaExpiracionNovedad"
                        value="<?= htmlspecialchars($fechaExpiracion, ENT_QUOTES, 'UTF-8') ?>"
                        min="<?= date('Y-m-d') ?>"
                        max="9999-12-31"
                        required
                    >

                    <?php if ($errorExpiracion !== "") { ?>

                        <div class="text-danger small mt-1 text-break">

                            <?= htmlspecialchars($errorExpiracion, ENT_QUOTES, 'UTF-8') ?>

                        </div>

                    <?php } ?>

                </div>


                <!-- BOTONES -->

                <div class="d-flex flex-wrap gap-2">

                    <a href="gestionNovedades.php" class="btn btn-secondary">

                        Cancelar

                    </a>

                    <button type="submit" class="btn btn-primary">

                        Guardar cambios

                    </button>

                </div>

            </form>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>