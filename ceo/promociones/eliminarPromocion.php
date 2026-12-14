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
require_once __DIR__ . "/../../php/consultasPromociones.php";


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


// OBTENER ID DE PROMOCIÓN

$id = $_GET["id"] ?? "";

if (validarEnteroPositivo($id, 2147483647) !== "") {

    header(
        "Location: gestionPromocion.php?mensaje=promocionInvalida",
        true,
        303
    );

    exit();

}

$codPromocion = (int) $id;


// BUSCAR PROMOCIÓN

$promocion = obtenerPromocion(
    $conexion,
    $codPromocion,
    $codAerolinea
);

if (!$promocion) {

    header(
        "Location: gestionPromocion.php?mensaje=promocionInvalida",
        true,
        303
    );

    exit();

}


// CONFIRMAR ELIMINACIÓN

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        $eliminada = eliminarPromocion(
            $conexion,
            $codPromocion,
            $codAerolinea
        );

        if ($eliminada) {

            header(
                "Location: gestionPromocion.php?mensaje=eliminada",
                true,
                303
            );

            exit();

        }

    } catch (Throwable $e) {

        error_log($e->getMessage());

    }

    header(
        "Location: gestionPromocion.php?mensaje=errorEliminar",
        true,
        303
    );

    exit();

}


// ESTADO DE LA PROMOCIÓN

$estadosPromocion = [

    "Pendiente" => "bg-warning text-dark",

    "Aprobada" => "bg-success",

    "Rechazada" => "bg-danger"

];

$claseEstado = $estadosPromocion[$promocion["estadoPromocion"]]
    ?? "bg-secondary";

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Eliminar promoción</title>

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


        <!-- ENCABEZADO -->

        <section class="bienvenida-admin">

            <h1>Eliminar promoción</h1>

            <p>
                Confirma la eliminación de la promoción.
            </p>

        </section>


        <section class="perfil-card">


            <!-- ADVERTENCIA -->

            <div class="alert alert-warning" role="alert">

                ¿Seguro que querés eliminar esta promoción?

                <?php if ($promocion["estadoPromocion"] === "Aprobada") { ?>

                    <br><br>

                    El descuento de esta promoción dejará
                    de aplicarse a nuevas reservas.

                <?php } ?>

            </div>


            <!-- CÓDIGO -->

            <p>

                <strong>Código:</strong>

                <?= (int) $promocion["codPromocion"] ?>

            </p>


            <!-- DESCRIPCIÓN -->

            <p class="text-break">

                <strong>Descripción:</strong>

                <?= htmlspecialchars(
                    $promocion["descripcionPromocion"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </p>


            <!-- DESCUENTO -->

            <p>

                <strong>Descuento:</strong>

                <?= (int) $promocion["descuentoPromocion"] ?>%

            </p>


            <!-- ESTADO -->

            <p>

                <strong>Estado:</strong>

                <span class="badge <?= htmlspecialchars($claseEstado) ?>">

                    <?= htmlspecialchars(
                        $promocion["estadoPromocion"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>

            </p>


            <!-- FORMULARIO DE CONFIRMACIÓN -->

            <form
                method="POST"
                action="eliminarPromocion.php?id=<?= $codPromocion ?>"
            >

                <?= campoTokenFormulario() ?>


                <div class="perfil-acciones">

                    <a
                        href="gestionPromocion.php"
                        class="btn btn-outline-secondary me-2"
                    >

                        Cancelar

                    </a>


                    <button
                        type="submit"
                        class="btn btn-danger"
                    >

                        <i class="bi bi-trash"></i>

                        Eliminar

                    </button>

                </div>

            </form>

        </section>

    </main>


    <?php include __DIR__ . "/../../includes/footer.php"; ?>


    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>

<?php

$conexion->close();

?>