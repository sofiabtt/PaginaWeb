<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');
include "../../php/conexionBD.php";
include "../../php/consultasCeos.php";
include "../../php/consultasActividad.php";

if (!isset($_GET["id"])) {

    header("Location: gestionCeos.php");

    exit;
}

$codUsuario = (int) $_GET["id"];

// BUSCAR EL CEO

$ceo = obtenerCeo($conexion, $codUsuario);

// SI NO EXISTE

if (!$ceo) {

    header("Location: gestionCeos.php");

    exit;
}

// AEROLÍNEA ASOCIADA AL CEO

$aerolinea = $ceo["nombreAerolinea"];

// SI SE CONFIRMÓ LA ELIMINACIÓN

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // GUARDAMOS LOS DATOS ANTES DE ELIMINAR

    $nombre = $ceo["nombreUsuario"];
    $aerolinea = $ceo["nombreAerolinea"];

    // BAJA LÓGICA Y DESVINCULACIÓN DE LA AEROLÍNEA

    if (eliminarCeo($conexion, $codUsuario)) {

        // REGISTRAR ACTIVIDAD

        registrarActividad($conexion, "Administrador", "Eliminó el CEO " . $nombre);

        header("Location: gestionCeos.php?eliminado=1", true, 303);

        exit;

    } else {

        $mensaje = "Ocurrió un error al eliminar el CEO.";

    }

}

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

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido">

            <div>

                <h1>
                    Eliminar CEO
                </h1>

                <p>
                    Confirmá la eliminación del CEO.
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

                        ¿Eliminar este CEO?

                    </h2>


                    <p class="text-muted">

                        Estás a punto de eliminar:

                    </p>


                    <h4>

                        <?php
                        echo htmlspecialchars(
                            $ceo["nombreUsuario"]
                        );
                        ?>

                    </h4>


                    <?php if ($aerolinea) { ?>

                        <p class="text-muted mt-3">

                            El CEO está vinculado a la aerolínea:

                        </p>

                        <h5>

                            <?php
                            echo htmlspecialchars($aerolinea);
                            ?>

                        </h5>

                        <div class="alert alert-warning mt-3">

                            <i class="bi bi-info-circle"></i>

                            Al eliminar este CEO, también se
                            <strong>desvinculará de la aerolínea</strong>.
                            La aerolínea no será eliminada.

                        </div>

                    <?php } else { ?>

                        <p class="text-muted mt-3">

                            Este CEO no está vinculado a ninguna aerolínea.

                        </p>

                    <?php } ?>


                    <p class="text-muted mt-3">

                        El CEO perderá el acceso a su cuenta y dejará de estar vinculado a la aerolínea.

                    </p>

                    <!-- BOTONES -->

                    <div
                        class="d-flex justify-content-center gap-2 mt-4"
                    >


                        <a
                            href="gestionCeos.php"
                            class="btn btn-secondary"
                        >
                            Cancelar
                        </a>


                        <form
                            method="POST"
                            action="eliminarCeo.php?id=<?php echo $codUsuario; ?>"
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