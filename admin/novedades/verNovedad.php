<?php
require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

include "../../php/conexionBD.php";
include "../../php/consultasNovedades.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: gestionNovedades.php");
    exit;
}

$origen = $_GET["origen"] ?? "";

$novedad = obtenerNovedad($conexion, $id);
if (!$novedad) {
    require_once __DIR__ . '/../../php/mensajes.php';
    redirigirConMensaje('error', 'Registro no disponible', 'El registro solicitado no existe.', 'index.php', 404);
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
                    Información de la novedad
                </h1>
            </div>
        </section>

        <section class="tabla-contenedor">
            <?php if ($novedad) { ?>
                <div class="p-4">
                    <h2 class="mb-4">
                        Novedad #<?php echo $novedad["codNovedad"]; ?>
                    </h2>

                    <p>
                        <strong>
                            Fecha de publicación:
                        </strong>
                        <?php
                        echo $novedad["fechaPublicacionNovedad"];
                        ?>
                    </p>

                    <p>
                        <strong>
                            Fecha de expiración:
                        </strong>
                        <?php
                        echo $novedad["fechaExpiracionNovedad"];
                        ?>
                    </p>

                    <hr>

                    <h5>
                        Novedad
                    </h5>

                    <p>
                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $novedad["textoNovedad"]
                            )
                        );
                        ?>
                    </p>

                    <div class="mt-4">
                        <a
                            href="<?php echo ($origen == "inactivas") ? "novedadesInactivas.php" : "gestionNovedades.php"; ?>"
                            class="btn btn-secondary"
                        >
                            <i class="bi bi-arrow-left"></i>
                            Volver
                        </a>
                    </div>
                </div>

            <?php } else { ?>
                <div class="alert alert-danger m-4">
                    No se encontró la novedad.
                </div>

                <div class="m-4">
                    <a
                        href="<?php echo ($origen == "inactivas") ? "novedadesInactivas.php" : "gestionNovedades.php"; ?>"
                        class="btn btn-secondary"
                    >
                        Volver
                    </a>
                </div>
            <?php } ?>
        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>
