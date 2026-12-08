<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

include "../../php/consultasAerolineas.php";
include "../../php/consultasActividad.php";

if (!isset($_GET["id"])) {

    header("Location: gestionAerolineas.php");

    exit;
}

$codAerolinea = $_GET["id"];

// BUSCAR LA AEROLÍNEA

$aerolinea = obtenerAerolinea($conexion,$codAerolinea);

// SI NO EXISTE O YA ESTÁ DADA DE BAJA

if (!$aerolinea || $aerolinea["activoAerolinea"] != 1) {

    header("Location: gestionAerolineas.php");

    exit;
}

// SI SE CONFIRMÓ LA ELIMINACIÓN

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // GUARDAMOS EL NOMBRE ANTES DE ELIMINAR

    $nombre = $aerolinea["nombreAerolinea"];

    // BAJA LÓGICA

    if (eliminarAerolinea($conexion,$codAerolinea)) {

        // REGISTRAR ACTIVIDAD

        registrarActividad($conexion,"Administrador","Eliminó la aerolínea " . $nombre);

        header("Location: gestionAerolineas.php?eliminada=1");

        exit;

    } else {

        $mensaje = "Ocurrió un error al eliminar la aerolínea.";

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

    <main class="contenido-admin">

        <section class="encabezado-contenido">

            <div>

                <h1>
                    Eliminar aerolínea
                </h1>

                <p>
                    Confirmá la eliminación de la aerolínea.
                </p>

            </div>

        </section>


        <?php if (isset($mensaje)) { ?>

            <div class="alert alert-danger">

                <?php echo $mensaje; ?>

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
                        ¿Eliminar esta aerolínea?
                    </h2>


                    <p class="text-muted">
                        Estás a punto de eliminar:
                    </p>


                    <h4>

                        <?php
                        echo htmlspecialchars(
                            $aerolinea["nombreAerolinea"]
                        );
                        ?>

                    </h4>


                    <p class="text-muted mt-3">
                        Esta acción no se puede deshacer.
                    </p>

                    <!-- BOTONES -->

                    <div
                        class="d-flex justify-content-center gap-2 mt-4"
                    >


                        <a
                            href="/admin/aerolineas/gestionAerolineas.php"
                            class="btn btn-secondary"
                        >
                            Cancelar
                        </a>

                        <form
                            method="POST"
                            action="eliminarAerolinea.php?id=<?php echo $codAerolinea; ?>"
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

