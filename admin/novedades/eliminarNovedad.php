<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

include "../../php/conexionBD.php";
include "../../php/consultasNovedades.php";
include "../../php/consultasActividad.php";


// VERIFICAR QUE SE RECIBIÓ EL ID

if (!isset($_GET["id"])) {

    header("Location: gestionNovedades.php");

    exit;

}

$codNovedad = (int) $_GET["id"];

// BUSCAR LA NOVEDAD

$novedad = obtenerNovedad($conexion,$codNovedad);


// SI NO EXISTE O YA ESTÁ DADA DE BAJA

if (!$novedad || $novedad["activoNovedad"] != 1) {

    header("Location: gestionNovedades.php");

    exit;

}

// SI SE CONFIRMÓ LA ELIMINACIÓN

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $operacionCorrecta = false;

    try {

        $operacionCorrecta = eliminarNovedad(
            $conexion,
            $codNovedad
        );

    } catch (Throwable $e) {

        error_log("Error al eliminar novedad: " . $e->getMessage());

    }

    if ($operacionCorrecta) {

        try {

            registrarActividad(
                $conexion,
                "Administrador",
                "Eliminó la novedad #" . $codNovedad
            );

        } catch (Throwable $e) {

            error_log("Error al registrar actividad: " . $e->getMessage());

        }

        header("Location: gestionNovedades.php?eliminada=1", true, 303);
        exit;

    }

    $mensaje = "No se pudo eliminar la novedad. Intentá nuevamente.";

}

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

                <h1>
                    Eliminar novedad
                </h1>

                <p>
                    Confirmá la eliminación de la novedad.
                </p>

            </div>

        </section>

        <?php if (isset($mensaje)) { ?>

            <div class="alert alert-danger">

                <?php echo htmlspecialchars((string) $mensaje, ENT_QUOTES, 'UTF-8'); ?>

            </div>

        <?php } ?>

        <!-- CONFIRMACIÓN -->

        <section class="container-fluid px-0">

            <div
                class="card border-0 shadow-sm mx-auto"
                style="max-width: 650px;"
            >

                <div class="card-body p-4 p-md-5 text-center">

                    <i
                        class="bi bi-exclamation-triangle text-warning"
                        style="font-size: 3rem;"
                    ></i>


                    <h2 class="mt-3">

                        ¿Eliminar esta novedad?

                    </h2>

                    <p class="text-muted">

                        Estás a punto de eliminar:

                    </p>

                    <h4 class="text-break">

                        <?php
                        echo htmlspecialchars(
                            $novedad["textoNovedad"]
                        );
                        ?>

                    </h4>

                    <p class="text-muted mt-3">

                        Esta acción no se puede deshacer.

                    </p>

                    <!-- BOTONES -->

                    <div
                        class="d-flex flex-wrap justify-content-center gap-2 mt-4"
                    >

                        <a href="gestionNovedades.php" class="btn btn-secondary">
                            Cancelar
                        </a>

                        <form
                            method="POST"
                            action="eliminarNovedad.php?id=<?php echo $codNovedad; ?>"
                        >
                            <?= campoTokenFormulario() ?>

                            <button
                                type="submit"
                                class="btn btn-danger"
                            >

                                <i class="bi bi-trash"></i>

                                Sí, eliminar

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>
