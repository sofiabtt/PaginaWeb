<?php

require_once __DIR__ . '/../../php/validaciones.php';
validarEstructuraSolicitud();

require_once __DIR__ . '/../../includes/verificarRol.php';
verificarRol('administrador');

require_once __DIR__ . '/../../php/conexionBD.php';
require_once __DIR__ . '/../../php/consultasUsuarios.php';
require_once __DIR__ . '/../../php/paginacion.php';


// FUNCIONES AUXILIARES

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}


function datosEstadoCuenta($estado)
{
    return match ($estado) {

        'verificado' => [
            'texto' => 'Verificado',
            'clase' => 'bg-success'
        ],

        'pendiente' => [
            'texto' => 'Pendiente',
            'clase' => 'bg-warning text-dark'
        ],

        'vencido' => [
            'texto' => 'Vencido',
            'clase' => 'bg-danger'
        ],

        'inactivo' => [
            'texto' => 'Inactivo',
            'clase' => 'bg-secondary'
        ],

        default => [
            'texto' => 'Desconocido',
            'clase' => 'bg-secondary'
        ]

    };
}


function datosRolUsuario($rol)
{
    return match ($rol) {

        'administrador' => [
            'texto' => 'Administrador',
            'clase' => 'bg-danger'
        ],

        'ceo' => [
            'texto' => 'CEO',
            'clase' => 'bg-warning text-dark'
        ],

        'usuario' => [
            'texto' => 'Cliente',
            'clase' => 'bg-primary'
        ],

        default => [
            'texto' => 'Desconocido',
            'clase' => 'bg-secondary'
        ]

    };
}


// FILTROS

$rol = $_GET['rol'] ?? '';

$busqueda = trim($_GET['buscar'] ?? '');

$estado = $_GET['estadoCuenta'] ?? '';


// CANTIDAD DE USUARIOS

$totalUsuarios = cantidadUsuariosReporte(
    $conexion,
    $rol,
    $busqueda,
    $estado
);


// PAGINACIÓN COMPARTIDA

$paginacion = configurarPaginacion($totalUsuarios, 10);

$pagina = $paginacion["pagina"];
$porPagina = $paginacion["porPagina"];
$totalPaginas = $paginacion["totalPaginas"];
$inicio = $paginacion["offset"];


// USUARIOS PAGINADOS

$usuarios = obtenerUsuariosReporte(
    $conexion,
    $porPagina,
    $inicio,
    $rol,
    $busqueda,
    $estado
);


// USUARIOS PARA IMPRESIÓN

$usuariosImpresion = obtenerUsuariosReporte(
    $conexion,
    max(1, $totalUsuarios),
    0,
    $rol,
    $busqueda,
    $estado
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Reporte de Usuarios</title>

    <link rel="icon"
          type="image/png"
          href="../../imagenes/logo.png">

    <link rel="stylesheet"
          href="../../css/bootstrap.min.css">

    <link rel="stylesheet"
          href="../../css/bootstrap-icons.css">

    <link rel="stylesheet"
          href="<?= escapar(urlApp('css/estilos.css')) ?>?v=20261108">

</head>

<body class="nuvia-panel nuvia-navbar">

    <?php include __DIR__ . '/../includes/navbarAdmin.php'; ?>

    <main id="contenido-principal" tabindex="-1" class="container reporte-contenido">

        <!-- ENCABEZADO -->

        <section class="reporte-encabezado">

            <div>

                <a href="gestionReportes.php"
                   class="reporte-volver">

                    <i class="bi bi-arrow-left"></i>
                    Volver a reportes

                </a>

                <h1>Reporte de Usuarios</h1>

                <p class="reporte-descripcion">

                    Consultá los usuarios registrados en Nuvia.

                </p>

            </div>

            <button type="button"
                    class="btn btn-primary reporte-btn-imprimir"
                    onclick="window.print()">

                <i class="bi bi-printer"></i>
                Imprimir

            </button>

        </section>


        <!-- FILTROS -->

        <section class="reporte-filtros">

            <form method="GET"
                  action="usuarios.php"
                  class="row g-3 align-items-end">

                <div class="col-12 col-md-6 col-lg-3">

                    <label for="rol" class="form-label">
                        Rol
                    </label>

                    <select id="rol"
                            name="rol"
                            class="form-select">

                        <option value=""
                            <?= $rol === '' ? 'selected' : '' ?>>
                            Todos
                        </option>

                        <option value="usuario"
                            <?= $rol === 'usuario' ? 'selected' : '' ?>>
                            Cliente
                        </option>

                        <option value="ceo"
                            <?= $rol === 'ceo' ? 'selected' : '' ?>>
                            CEO
                        </option>

                        <option value="administrador"
                            <?= $rol === 'administrador' ? 'selected' : '' ?>>
                            Administrador
                        </option>

                    </select>

                </div>


                <div class="col-12 col-md-6 col-lg-3">

                    <label for="estadoCuenta" class="form-label">
                        Estado de cuenta
                    </label>

                    <select id="estadoCuenta"
                            name="estadoCuenta"
                            class="form-select">

                        <option value=""
                            <?= $estado === '' ? 'selected' : '' ?>>
                            Todos
                        </option>

                        <option value="verificado"
                            <?= $estado === 'verificado' ? 'selected' : '' ?>>
                            Verificados
                        </option>

                        <option value="pendiente"
                            <?= $estado === 'pendiente' ? 'selected' : '' ?>>
                            Pendientes
                        </option>

                        <option value="vencido"
                            <?= $estado === 'vencido' ? 'selected' : '' ?>>
                            Vencidos
                        </option>

                        <option value="inactivo"
                            <?= $estado === 'inactivo' ? 'selected' : '' ?>>
                            Inactivos
                        </option>

                    </select>

                </div>


                <div class="col-12 col-md-6 col-lg-4">

                    <label for="buscar" class="form-label">
                        Buscar
                    </label>

                    <input type="search"
                           id="buscar"
                           name="buscar"
                           maxlength="200"
                           class="form-control"
                           placeholder="Nombre o correo electrónico"
                           value="<?= escapar($busqueda) ?>">

                </div>


                <div class="col-12 col-lg-2 d-flex flex-wrap gap-2">

                    <button type="submit"
                            class="btn btn-primary">

                        Filtrar

                    </button>

                    <a href="usuarios.php"
                       class="btn btn-outline-secondary">

                        Limpiar

                    </a>

                </div>

            </form>

        </section>


        <!-- TOTAL -->

        <section class="my-4">

            <div class="card">

                <div class="card-body">

                    <h2 class="h6">
                        Usuarios encontrados
                    </h2>

                    <p class="fs-3 fw-bold mb-0">

                        <?= (int) $totalUsuarios ?>

                    </p>

                </div>

            </div>

        </section>


        <!-- TABLA EN PANTALLA -->

        <section class="tabla-contenedor tabla-tarjetas reporte-tabla reporte-tabla-pantalla">

            <div class="table-responsive">

                <table class="table table-striped align-middle">

                    <thead>

                        <tr>

                            <th scope="col">Código</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Correo electrónico</th>
                            <th scope="col">Teléfono</th>
                            <th scope="col">Rol</th>
                            <th scope="col">Estado</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($totalUsuarios === 0): ?>

                            <tr>

                                <td colspan="6"
                                    class="text-center py-4">

                                    No se encontraron usuarios.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($usuarios as $usuario): ?>

                                <?php

                                $datosEstado = datosEstadoCuenta(
                                    $usuario['estadoCuenta']
                                );

                                $datosRol = datosRolUsuario(
                                    $usuario['tipoUsuario']
                                );

                                ?>

                                <tr>

                                    <td data-label="Código">

                                        <?= (int) $usuario['codUsuario'] ?>

                                    </td>

                                    <td data-label="Nombre"
                                        class="text-break">

                                        <?= escapar($usuario['nombreUsuario']) ?>

                                    </td>

                                    <td data-label="Correo electrónico"
                                        class="text-break">

                                        <?= escapar($usuario['emailUsuario']) ?>

                                    </td>

                                    <td data-label="Teléfono"
                                        class="text-break">

                                        <?= escapar($usuario['telefonoUsuario'] ?? '') ?>

                                    </td>

                                    <td data-label="Rol">

                                        <span class="badge <?= escapar($datosRol['clase']) ?>">

                                            <?= escapar($datosRol['texto']) ?>

                                        </span>

                                    </td>

                                    <td data-label="Estado">

                                        <span class="badge <?= escapar($datosEstado['clase']) ?>">

                                            <?= escapar($datosEstado['texto']) ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- PAGINACIÓN COMPARTIDA -->

        <?php include __DIR__ . '/../../php/paginacionVista.php'; ?>


        <!-- REPORTE COMPLETO PARA IMPRESIÓN -->

        <section class="reporte-tabla reporte-tabla-impresion">

            <div class="reporte-membrete">

                <h2>Nuvia - Sistema de Reservas de Vuelos</h2>

                <p>

                    <strong>Reporte:</strong>
                    Usuarios registrados

                </p>

                <p>

                    <strong>Fecha de emisión:</strong>
                    <?= date('d/m/Y H:i') ?> hs

                </p>

                <p>

                    <strong>Emitido por:</strong>
                    Administrador

                </p>

                <p>

                    <strong>Total de usuarios:</strong>
                    <?= (int) $totalUsuarios ?>

                </p>

            </div>

            <table class="table table-bordered align-middle">

                <thead>

                    <tr>

                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Correo electrónico</th>
                        <th>Teléfono</th>
                        <th>Rol</th>
                        <th>Estado</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if ($totalUsuarios === 0): ?>

                        <tr>

                            <td colspan="6">
                                No se encontraron usuarios.
                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($usuariosImpresion as $usuario): ?>

                            <?php

                            $datosEstado = datosEstadoCuenta(
                                $usuario['estadoCuenta']
                            );

                            $datosRol = datosRolUsuario(
                                $usuario['tipoUsuario']
                            );

                            ?>

                            <tr>

                                <td>

                                    <?= (int) $usuario['codUsuario'] ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($usuario['nombreUsuario']) ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($usuario['emailUsuario']) ?>

                                </td>

                                <td class="text-break">

                                    <?= escapar($usuario['telefonoUsuario'] ?? '') ?>

                                </td>

                                <td>

                                    <?= escapar($datosRol['texto']) ?>

                                </td>

                                <td>

                                    <?= escapar($datosEstado['texto']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?= escapar(urlApp('js/bootstrap.bundle.min.js')) ?>"></script>

</body>

</html>