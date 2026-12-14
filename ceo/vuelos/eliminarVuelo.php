<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/conexionBD.php";
require_once __DIR__ . "/../../php/consultasCeos.php";
require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasVuelos.php";
require_once __DIR__ . "/../../php/consultasReservas.php";


// VERIFICAR CEO

verificarCeo();

$codUsuario = obtenerCodCeo();


// OBTENER AEROLÍNEA

$aerolinea = obtenerAerolineaPorCeo(
    $conexion,
    $codUsuario
);

if (!$aerolinea) {

    exit("El CEO no tiene una aerolínea asignada.");

}

$codAerolinea = (int) $aerolinea["codAerolinea"];


// OBTENER VUELO

$codVuelo = obtenerCodVuelo();

$vuelo = obtenerVuelo(
    $conexion,
    $codVuelo,
    $codAerolinea
);

if (!$vuelo || $vuelo["activoVuelo"] != 1) {

    header(
        "Location: gestionVuelos.php?mensaje=vueloInvalido",
        true,
        303
    );

    exit();

}


// COMPROBAR SI EL VUELO FINALIZÓ

$salida = strtotime(
    $vuelo["fechaSalidaVuelo"]
    . " "
    . $vuelo["horaSalidaVuelo"]
);

if ($salida <= time()) {

    header(
        "Location: gestionVuelos.php?mensaje=finalizado",
        true,
        303
    );

    exit();

}


// PROCESAR RESERVAS VENCIDAS EN POST

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    cancelarReservasVencidas($conexion);

}


// COMPROBAR RESERVAS

$tieneReservas = vueloTieneReservasVigentes(
    $conexion,
    $codVuelo
);


// CONFIRMAR ELIMINACIÓN

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($tieneReservas) {

        header(
            "Location: gestionVuelos.php?mensaje=reservasVigentes",
            true,
            303
        );

        exit();

    }

    if (
        eliminarVuelo(
            $conexion,
            $codVuelo,
            $codAerolinea
        )
    ) {

        header(
            "Location: gestionVuelos.php?mensaje=eliminado",
            true,
            303
        );

        exit();

    }

    header(
        "Location: gestionVuelos.php?mensaje=errorEliminar",
        true,
        303
    );

    exit();

}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Eliminar vuelo</title>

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

        <section class="bienvenida-admin">

            <h1>Eliminar vuelo</h1>

            <p>
                Confirma la eliminación del vuelo.
            </p>

        </section>


        <section class="perfil-card">

            <?php if ($tieneReservas) { ?>

                <div class="alert alert-danger" role="alert">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    Este vuelo tiene reservas asociadas.
                    No puede eliminarse mientras existan
                    reservas confirmadas o pendientes de pago.

                </div>

            <?php } else { ?>

                <div class="alert alert-warning" role="alert">

                    ¿Seguro que querés eliminar este vuelo?

                    El vuelo dejará de estar disponible
                    para nuevas reservas.

                </div>

            <?php } ?>


            <!-- DATOS DEL VUELO -->

            <p class="text-break">

                <strong>Origen:</strong>

                <?= htmlspecialchars(
                    $vuelo["origenVuelo"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </p>


            <p class="text-break">

                <strong>Destino:</strong>

                <?= htmlspecialchars(
                    $vuelo["destinoVuelo"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </p>


            <p>

                <strong>Fecha:</strong>

                <?= date(
                    "d/m/Y",
                    strtotime($vuelo["fechaSalidaVuelo"])
                ) ?>

            </p>


            <p>

                <strong>Hora:</strong>

                <?= htmlspecialchars(
                    substr($vuelo["horaSalidaVuelo"], 0, 5),
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </p>


            <!-- ACCIONES -->

            <?php if ($tieneReservas) { ?>

                <div class="perfil-acciones">

                    <a href="gestionVuelos.php"
                       class="btn btn-outline-secondary">

                        Volver

                    </a>

                </div>

            <?php } else { ?>

                <form method="POST">

                    <?= campoTokenFormulario() ?>

                    <div class="perfil-acciones">

                        <a href="gestionVuelos.php"
                           class="btn btn-outline-secondary me-2">

                            Cancelar

                        </a>


                        <button type="submit"
                                class="btn btn-danger">

                            <i class="bi bi-trash"></i>

                            Eliminar

                        </button>

                    </div>

                </form>

            <?php } ?>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>