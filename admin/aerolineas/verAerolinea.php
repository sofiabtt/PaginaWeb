<?php
require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

include "../../php/consultasAerolineas.php";

// OBTENER EL CÓDIGO DE LA AEROLÍNEA

if (!isset($_GET["id"])) {

    header("Location: gestionAerolineas.php", true, 303);
    exit;

}

$id = (int) $_GET["id"];

$origen = ($_GET["origen"] ?? "") === "inactivas"
    ? "inactivas"
    : "";

// BUSCAR LA AEROLÍNEA

$aerolinea = obtenerAerolinea($conexion, $id);
if (!$aerolinea) {

    require_once __DIR__ . '/../../php/mensajes.php';

    redirigirConMensaje(
        'error',
        'Registro no disponible',
        'La aerolínea solicitada no existe.',
        'admin/aerolineas/gestionAerolineas.php',
        404
    );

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
                    Información de la aerolínea
                </h1>

            </div>

        </section>


        <section class="tabla-contenedor">

            <?php if ($aerolinea) { ?>

                <div class="p-4">

                    <h2 class="mb-4 text-break">
                        <?php
                        echo htmlspecialchars(
                            $aerolinea["nombreAerolinea"]
                        );
                        ?>
                    </h2>

                    <p>
                        <strong>
                            Estado:
                        </strong>

                        <?php if ($aerolinea["activoAerolinea"] == 1) { ?>

                            <span class="badge bg-success">
                                Activa
                            </span>

                        <?php } else { ?>

                            <span class="badge bg-danger">
                                Dada de baja
                            </span>

                        <?php } ?>
                        
                    </p>

                    <?php if ($aerolinea["activoAerolinea"] == 0) { ?>

                        <p>

                            <strong>
                                Fecha de baja:
                            </strong>

                            <?php
                            echo !empty($aerolinea["fechaEliminacion"])
                                ? date(
                                    "d/m/Y H:i",
                                    strtotime($aerolinea["fechaEliminacion"])
                                )
                                : "Sin fecha registrada";
                            ?>

                        </p>

                    <?php } ?>

                    <p>

                        <strong>
                            Código de aerolínea:
                        </strong>

                        <?php
                        echo $aerolinea["codAerolinea"];
                        ?>

                    </p>

                    <p>
                        <strong>
                            Código IATA:
                        </strong>

                        <?php
                        echo htmlspecialchars(
                            $aerolinea["codigoIATA"]
                        );
                        ?>
                    </p>

                    <p>
                        <strong>
                            País:
                        </strong>

                        <?php
                        echo htmlspecialchars(
                            $aerolinea["nombrePais"]
                        );
                        ?>
                    </p>

                    <hr>

                    <h5>
                        Descripción
                    </h5>

                    <p class="text-break">
                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $aerolinea["descripcionAerolinea"]
                            )
                        );
                        ?>
                    </p>

                    <div class="mt-4">

                        <a
                            href="<?php echo ($origen == "inactivas") ? "aerolineasInactivas.php" : "gestionAerolineas.php"; ?>"
                            class="btn btn-secondary"
                        >

                            <i class="bi bi-arrow-left"></i>

                            Volver

                        </a>

                    </div>

                </div>


            <?php } else { ?>

                <div class="alert alert-danger m-4">

                    No se encontró la aerolínea.

                </div>

                <div class="m-4">

                    <a
                        href="<?php echo ($origen == "inactivas") ? "aerolineasInactivas.php" : "gestionAerolineas.php"; ?>"
                        class="btn btn-secondary"
                    >

                        <i class="bi bi-arrow-left"></i>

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