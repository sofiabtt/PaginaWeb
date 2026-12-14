<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../php/formularios.php";
prepararFormulario('admin/aerolineas/eliminarAerolinea.php');

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('administrador');

require_once __DIR__ . "/../../php/consultasAerolineas.php";
require_once __DIR__ . "/../../php/consultasActividad.php";


// OBTENER EL CÓDIGO DE LA AEROLÍNEA

if (!isset($_GET["id"])) {

    header("Location: gestionAerolineas.php", true, 303);

    exit;

}

$codAerolinea = (int) $_GET["id"];


// BUSCAR LA AEROLÍNEA

$aerolinea = obtenerAerolinea(
    $conexion,
    $codAerolinea
);


// SI NO EXISTE O YA ESTÁ DADA DE BAJA

if (
    !$aerolinea ||
    (int) $aerolinea["activoAerolinea"] !== 1
) {

    header("Location: gestionAerolineas.php", true, 303);

    exit;

}


// INICIALIZAR VARIABLES

$mensaje = "";


// VERIFICAR RESERVAS VIGENTES

$tieneReservasVigentes = aerolineaTieneReservasVigentes(
    $conexion,
    $codAerolinea
);


// SI SE CONFIRMÓ LA ELIMINACIÓN

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($tieneReservasVigentes) {

        $mensaje =
            "No se puede eliminar la aerolínea porque "
            . "tiene vuelos futuros con reservas vigentes.";

    } else {

        // GUARDAR EL NOMBRE ANTES DE ELIMINAR

        $nombre = $aerolinea["nombreAerolinea"];


        // BAJA LÓGICA

        if (
            eliminarAerolinea(
                $conexion,
                $codAerolinea
            )
        ) {

            // REGISTRAR ACTIVIDAD

            try {

                registrarActividad(
                    $conexion,
                    "Administrador",
                    "Eliminó la aerolínea " . $nombre
                );

            } catch (Throwable $e) {

                error_log(
                    "Error al registrar actividad de aerolínea: "
                    . $e->getMessage()
                );

            }


            // VOLVER A GESTIÓN DE AEROLÍNEAS

            header(
                "Location: gestionAerolineas.php?eliminada=1",
                true,
                303
            );

            exit;

        } else {

            // COMPROBAR SI APARECIERON RESERVAS
            // DURANTE LA OPERACIÓN

            $tieneReservasVigentes =
                aerolineaTieneReservasVigentes(
                    $conexion,
                    $codAerolinea
                );

            if ($tieneReservasVigentes) {

                $mensaje =
                    "No se puede eliminar la aerolínea porque "
                    . "tiene vuelos futuros con reservas vigentes.";

            } else {

                $mensaje =
                    "No se pudo eliminar la aerolínea. "
                    . "Volvé a intentarlo.";

            }

        }

    }

}


// RECUPERAR MENSAJES MEDIANTE PRG

$estado = terminarFormulario(
    'admin/aerolineas/eliminarAerolinea.php',
    [
        'mensaje' => $mensaje
    ],
    [],
    [
        'id' => $codAerolinea
    ]
);

$mensaje = $estado["mensaje"];


// MOSTRAR ADVERTENCIA SI EXISTEN RESERVAS VIGENTES

if ($tieneReservasVigentes) {

    $mensaje =
        "No se puede eliminar la aerolínea porque "
        . "tiene vuelos futuros con reservas vigentes.";

}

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
                    Eliminar aerolínea
                </h1>

                <p>
                    <?= $tieneReservasVigentes
                        ? "Consultá si es posible dar de baja la aerolínea."
                        : "Confirmá la eliminación de la aerolínea." ?>
                </p>

            </div>

        </section>


        <!-- MENSAJE DE ERROR -->

        <?php if ($mensaje !== "" && !$tieneReservasVigentes) { ?>

            <div class="alert alert-danger text-break">

                <?= htmlspecialchars(
                    $mensaje,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php } ?>


        <?php if ($tieneReservasVigentes): ?>
            <section class="container-fluid px-0">
                <div class="card border-0 shadow-sm rounded-4 mx-auto"
                     style="max-width: 850px;">
                    <div class="card-body p-4 p-md-5">
                        <div class="alert alert-danger text-break" role="alert">
                            <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
                            Esta aerolínea tiene vuelos futuros con reservas vigentes.
                            No puede eliminarse mientras existan reservas confirmadas
                            o pendientes de pago vigentes.
                        </div>
                        <p class="text-break"><strong>Aerolínea:</strong>
                            <?= htmlspecialchars($aerolinea["nombreAerolinea"], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <p><strong>Estado:</strong> Activa</p>
                        <div class="text-end mt-4">
                            <a href="gestionAerolineas.php" class="btn btn-outline-secondary">
                                Volver
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        <?php else: ?>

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


                    <h4 class="text-break">

                        <?= htmlspecialchars(
                            $aerolinea["nombreAerolinea"],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </h4>


                    <!-- CONSECUENCIAS DE LA ELIMINACIÓN -->

                    <p class="text-muted mt-3">

                        Al eliminar esta aerolínea:

                    </p>

                    <ul class="text-muted text-start">

                        <li>
                            Sus vuelos activos serán dados de baja.
                        </li>

                        <li>
                            Sus promociones activas serán dadas de baja.
                        </li>

                        <li>
                            Su CEO será desvinculado, si tiene uno asignado.
                        </li>

                        <li>
                            Se conservará el historial de reservas.
                        </li>

                    </ul>

                    <p class="text-muted small mt-3">

                        La aerolínea podrá reactivarse posteriormente,
                        pero sus vuelos, promociones y asignación de CEO
                        no se restaurarán automáticamente.

                    </p>


                    <!-- BOTONES -->

                    <div
                        class="d-flex flex-wrap justify-content-center gap-2 mt-4"
                    >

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


                        <form
                            method="POST"
                            action="eliminarAerolinea.php?id=<?= $codAerolinea ?>"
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

        <?php endif; ?>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(
        urlApp('js/bootstrap.bundle.min.js'),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>

</body>

</html>