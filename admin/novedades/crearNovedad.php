<?php
require_once __DIR__ . "/../../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

include "../../php/conexionBD.php";
include "../../php/consultasNovedades.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $texto = ($_POST["textoNovedad"] ?? "");
    $fechaPublicacion = ($_POST["fechaPublicacionNovedad"] ?? "");
    $fechaExpiracion = ($_POST["fechaExpiracionNovedad"] ?? "");

    if (($error = primerError(validarTexto(trim($texto), 200), validarFecha($fechaPublicacion), validarFecha($fechaExpiracion))) !== "") {
        // Mostrar el error en el formulario.
    } elseif ($fechaExpiracion < $fechaPublicacion) {

        $error = "La fecha de expiración no puede ser anterior a la fecha de publicación.";

    }

    if ($error === "" && strtotime($fechaPublicacion) < strtotime(date("Y-m-d"))) {

        $error = "La fecha de publicación no puede ser anterior a la fecha actual.";

    }

    if (empty($error)) {

        if (crearNovedad($conexion,$texto,$fechaPublicacion,$fechaExpiracion)) {

            header("Location: gestionNovedades.php");

            exit;

        }

    }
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <main class="contenido-admin">

        <section class="encabezado-contenido">

            <div>
                <h1>Crear Novedad</h1>
                <p>Completa los datos de la nueva novedad.</p>
            </div>

        </section>

        <section class="tabla-contenedor">

            <form method="POST">
                <?= campoTokenFormulario() ?>
                <?php if (!empty($error)) { ?>
                      <div class="alert alert-danger" role="alert">
                        <?php echo $error; ?>
                    </div>
                <?php } ?>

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
                        required></textarea>

                </div>

                <div class="mb-3">

                    <label for="fechaPublicacionNovedad" class="form-label">
                        Fecha de publicación
                    </label>

                    <input
                    type="text"
                    class="form-control"
                    id="fechaPublicacionNovedad"
                    name="fechaPublicacionNovedad"
                    placeholder="Seleccioná fecha de publicación"
                    readonly
                    required>

                </div>

                <div class="mb-3">

                    <label for="fechaExpiracionNovedad" class="form-label">
                        Fecha de expiración
                    </label>

                    <input
                    type="text"
                    class="form-control"
                    id="fechaExpiracionNovedad"
                    name="fechaExpiracionNovedad"
                    placeholder="Seleccioná fecha de expiración"
                    readonly
                    required>

                </div>

                <button type="submit" class="btn btn-primary">
                    Crear novedad
                </button>

                <a
                    href="gestionNovedades.php"
                    class="btn btn-secondary"
                >
                    Cancelar
                </a>

            </form>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>

    <script>

        const calendarioExpiracion = flatpickr("#fechaExpiracionNovedad", {
            locale: "es",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            minDate: "today",
            allowInput: false,
            disableMobile: true
        });

        const calendarioPublicacion = flatpickr("#fechaPublicacionNovedad", {
            locale: "es",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            minDate: "today",
            allowInput: false,
            disableMobile: true,

            onChange: function(selectedDates) {

                const fecha = selectedDates[0];

                calendarioExpiracion.set(
                    "minDate",
                    fecha || "today"
                );

            }
        });

    </script>
</body>

</html>