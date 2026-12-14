<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasUsuarios.php';


// PAGINACIÓN

require_once __DIR__ . '/../../php/paginacion.php';

$totalUsuarios = contarUsuariosRegistrados($conexion);
$estadosRegistro = contarEstadosRegistro($conexion);

$paginacion = configurarPaginacion($totalUsuarios);

$pagina = $paginacion["pagina"];
$totalPaginas = $paginacion["totalPaginas"];

$porPagina = $paginacion["porPagina"];
$inicio = $paginacion["offset"];


// OBTENER USUARIOS

$resultado = obtenerUsuariosPaginados(
    $conexion,
    $porPagina,
    $inicio
);

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Usuarios</title>

    <link rel="icon" type="image/png" href="../../imagenes/logo.png">

    <link rel="stylesheet" href="../../css/bootstrap.min.css">
    <link rel="stylesheet" href="../../css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="contenido-admin">

        <section class="encabezado-contenido mb-3">

            <div>

                <h1>
                    Usuarios
                </h1>

                <p>
                    Consultá los usuarios registrados
                    en Nuvia.
                </p>

            </div>

        </section>


        <!-- CANTIDAD DE USUARIOS -->

        <div class="d-flex flex-wrap gap-4 mb-3">

            <span>
                Usuarios verificados:
                <strong>
                    <?= (int) $estadosRegistro["verificados"] ?>
                </strong>
            </span>

            <span>
                Registros pendientes:
                <strong>
                    <?= (int) $estadosRegistro["pendientes"] ?>
                </strong>
            </span>

        </div>


        <!-- TABLA RESPONSIVE -->

        <section class="tabla-contenedor tabla-tarjetas">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th scope="col">Código</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Email</th>
                        <th scope="col">Teléfono</th>
                        <th scope="col">Estado</th>

                    </tr>

                </thead>

                <tbody>

                    <!-- SIN USUARIOS -->

                    <?php if ($totalUsuarios === 0) { ?>

                        <tr>

                            <td
                                colspan="5"
                                class="text-center text-muted py-4"
                            >

                                No hay usuarios registrados.

                            </td>

                        </tr>

                    <?php } ?>


                    <!-- LISTADO DE USUARIOS -->

                    <?php while ($usuario = $resultado->fetch_assoc()) { ?>

                        <tr>

                            <!-- CÓDIGO -->

                            <td data-label="Código">

                                <?php
                                echo (int) $usuario["codUsuario"];
                                ?>

                            </td>


                            <!-- NOMBRE -->

                            <td data-label="Nombre" class="text-break">

                                <?php
                                echo htmlspecialchars(
                                    $usuario["nombreUsuario"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                            </td>


                            <!-- EMAIL -->

                            <td data-label="Email" class="text-break">

                                <?php
                                echo htmlspecialchars(
                                    $usuario["emailUsuario"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                            </td>


                            <!-- TELÉFONO -->

                            <td data-label="Teléfono" class="text-break">

                                <?php
                                echo htmlspecialchars(
                                    $usuario["telefonoUsuario"] ?? "",
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                            </td>


                            <!-- ESTADO -->

                            <td data-label="Estado">

                                <?php if ((int) $usuario["activoUsuario"] === 0) { ?>

                                    <span class="badge bg-secondary">

                                        Inactivo

                                    </span>

                                <?php } elseif ((int) $usuario["verificado"] === 1) { ?>

                                    <span class="badge bg-success">

                                        Verificado

                                    </span>

                                <?php } elseif ((int) $usuario["verificacionVencida"] === 1) { ?>

                                    <span class="badge bg-danger">

                                        Vencido

                                    </span>

                                <?php } else { ?>

                                    <span class="badge bg-warning text-dark">

                                        Pendiente

                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </section>

        <?php include __DIR__ . '/../../php/paginacionVista.php'; ?>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>