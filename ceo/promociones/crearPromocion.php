<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol('ceo');

require_once __DIR__ . "/../../php/formularios.php";
prepararFormulario('ceo/promociones/crearPromocion.php');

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


// VALORES INICIALES

$descripcion = "";
$descuento = "";

$error = "";
$errores = [];


// PROCESAR FORMULARIO

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $descripcion = trim($_POST["descripcion"] ?? "");

    $descuento = trim($_POST["descuento"] ?? "");


    // VALIDAR DESCRIPCIÓN

    if ($descripcion === "") {

        $errores["descripcion"] =
            "Ingrese una descripción para la promoción.";

    } elseif (mb_strlen($descripcion) > 200) {

        $errores["descripcion"] =
            "La descripción no puede superar los 200 caracteres.";

    } elseif (validarTexto($descripcion, 200) !== "") {

        $errores["descripcion"] =
            "Ingrese una descripción válida.";

    }


    // VALIDAR DESCUENTO

    if ($descuento === "") {

        $errores["descuento"] =
            "Ingrese el porcentaje de descuento.";

    } elseif (
        validarEnteroPositivo($descuento, 100) !== ""
        || (float) $descuento < 1
        || (float) $descuento > 100
    ) {

        $errores["descuento"] =
            "Ingrese un porcentaje entero entre 1 y 100.";

    }


    // CREAR PROMOCIÓN

    if (empty($errores)) {

        try {

            $creada = crearPromocion(
                $conexion,
                $descripcion,
                (int) $descuento,
                $codAerolinea
            );

            if ($creada) {

                header(
                    "Location: gestionPromocion.php?mensaje=creada",
                    true,
                    303
                );

                exit();

            }

            $error =
                "No se pudo crear la promoción.";

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $error =
                "Ocurrió un error al crear la promoción. Intente nuevamente.";

        }

    }

}


// CONSERVAR VALORES Y ERRORES

extract(
    terminarFormulario(
        'ceo/promociones/crearPromocion.php',
        [
            "descripcion" => mb_substr($descripcion, 0, 200),
            "descuento" => mb_substr($descuento, 0, 10),
            "errores" => $errores,
            "error" => $error
        ],
        []
    ),
    EXTR_OVERWRITE
);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nuvia - Crear promoción</title>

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

            <h1>Crear promoción</h1>

            <p>
                Crea una nueva promoción
                para tu aerolínea.
            </p>

        </section>


        <section class="perfil-card">

            <!-- ERROR GENERAL -->

            <?php if ($error !== "") { ?>

                <div class="alert alert-danger" role="alert">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            <?php } ?>


            <form method="POST" novalidate>

                <?= campoTokenFormulario() ?>


                <!-- DESCRIPCIÓN -->

                <div class="mb-4">

                    <label
                        for="descripcion"
                        class="form-label"
                    >

                        Descripción

                    </label>


                    <textarea
                        class="form-control <?= isset($errores["descripcion"]) ? "is-invalid" : "" ?>"
                        id="descripcion"
                        name="descripcion"
                        rows="2"
                        maxlength="200"
                        placeholder="Ej. Descuento especial de temporada"
                        required
                    ><?= htmlspecialchars(
                        $descripcion,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?></textarea>


                    <?php if (isset($errores["descripcion"])) { ?>

                        <div class="text-danger small mt-1">

                            <?= htmlspecialchars(
                                $errores["descripcion"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </div>

                    <?php } ?>

                    <small class="text-muted">

                        Máximo 200 caracteres.

                    </small>

                </div>


                <!-- DESCUENTO -->

                <div class="mb-4">

                    <label
                        for="descuento"
                        class="form-label"
                    >

                        Descuento (%)

                    </label>


                    <input
                        type="number"
                        class="form-control <?= isset($errores["descuento"]) ? "is-invalid" : "" ?>"
                        id="descuento"
                        name="descuento"
                        min="1"
                        max="100"
                        step="1"
                        placeholder="Ej. 20"
                        value="<?= htmlspecialchars(
                            $descuento,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        required
                    >


                    <?php if (isset($errores["descuento"])) { ?>

                        <div class="text-danger small mt-1">

                            <?= htmlspecialchars(
                                $errores["descuento"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </div>

                    <?php } ?>

                </div>


                <!-- INFORMACIÓN -->

                <div class="alert alert-info" role="alert">

                    La promoción quedará en estado
                    <strong>Pendiente</strong>
                    hasta que sea aprobada
                    por el administrador.

                </div>


                <!-- BOTONES -->

                <div class="perfil-acciones">

                    <a
                        href="gestionPromocion.php"
                        class="btn btn-outline-secondary me-2"
                    >

                        Cancelar

                    </a>


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        <i class="bi bi-plus-lg"></i>

                        Crear promoción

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