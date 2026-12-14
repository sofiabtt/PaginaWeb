<?php

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);

require_once __DIR__ . "/../php/consultasNovedades.php";
require_once __DIR__ . "/../php/paginacion.php";


// CONTAR NOVEDADES VIGENTES

$totalNovedades = contarNovedadesVigentes(
    $conexion
);


// PAGINACIÓN COMPARTIDA

$paginacion = configurarPaginacion(
    $totalNovedades,
    6
);

$pagina = $paginacion["pagina"];

$porPagina = $paginacion["porPagina"];

$totalPaginas = $paginacion["totalPaginas"];

$offset = $paginacion["offset"];


// OBTENER NOVEDADES DE LA PÁGINA ACTUAL

$resultado = obtenerNovedadesVigentes(
    $conexion,
    $porPagina,
    $offset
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

    <title>Nuvia - Novedades</title>

    <link
        rel="icon"
        type="image/png"
        href="../imagenes/logo.png"
    >

    <link
        rel="stylesheet"
        href="../css/bootstrap.min.css"
    >

    <link
        rel="stylesheet"
        href="../css/bootstrap-icons.css"
    >

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars(
            urlApp('css/estilos.css'),
            ENT_QUOTES,
            'UTF-8'
        ) ?>?v=20261213"
    >

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . "/../includes/navbar.php"; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">


        <!-- ENCABEZADO -->

        <section class="encabezado-contenido">

            <div>

                <h1>Novedades</h1>

                <p>
                    Anuncios importantes para pasajeros.
                </p>

            </div>

        </section>


        <!-- NOVEDADES -->

        <div class="row g-4">

            <?php if ($resultado->num_rows === 0): ?>

                <div class="col-12">

                    <div class="alert alert-info" role="status">

                        No hay novedades vigentes.

                    </div>

                </div>

            <?php endif; ?>


            <?php while ($novedad = $resultado->fetch_assoc()): ?>

                <div class="col-md-6">

                    <article class="card border-0 shadow-sm h-100">

                        <div class="card-body p-4">

                            <i
                                class="bi bi-megaphone fs-3"
                                aria-hidden="true"
                            ></i>

                            <p class="mt-3 mb-2 text-break">

                                <?= nl2br(
                                    htmlspecialchars(
                                        $novedad["textoNovedad"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    )
                                ) ?>

                            </p>

                            <small class="text-muted">

                                Vigente hasta

                                <?= date(
                                    "d/m/Y",
                                    strtotime(
                                        $novedad["fechaExpiracionNovedad"]
                                    )
                                ) ?>

                            </small>

                        </div>

                    </article>

                </div>

            <?php endwhile; ?>

        </div>


        <!-- PAGINACIÓN COMPARTIDA -->

        <?php

        $parametroPaginacion = "pagina";

        $anclaPaginacion = "";

        require __DIR__ . "/../php/paginacionVista.php";

        ?>

    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <script src="../js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php

$resultado->free();

$conexion->close();

?>