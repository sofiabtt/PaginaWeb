<?php

require_once __DIR__ . "/../../php/controlEnvios.php";
require_once __DIR__ . "/../../php/conexionBD.php";

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}


// OBTENER NOMBRE DEL ADMINISTRADOR

$nombreCompleto = trim(
    (string) ($_SESSION["nombreUsuario"] ?? "")
);

$primerNombre = $nombreCompleto !== ""

    ? preg_split('/\s+/u', $nombreCompleto)[0]

    : "Usuario";


// IDENTIFICAR SECCIÓN ACTUAL

$rutaActualAdmin = $_SERVER["SCRIPT_NAME"] ?? "";


// FUNCIONES DE PRESENTACIÓN

function hNavbarAdmin($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function activoNavbarAdmin($ruta)
{
    global $rutaActualAdmin;

    return str_contains($rutaActualAdmin, $ruta);
}

?>


<a class="salto-contenido" href="#contenido-principal">
    Saltar al contenido principal
</a>


<nav class="navbar navbar-expand-xl">

    <div class="container-fluid">


        <!-- LOGO -->

        <a
            class="navbar-brand"
            href="<?= hNavbarAdmin(urlApp('admin/admin.php')) ?>"
        >

            <img
                src="<?= hNavbarAdmin(urlApp('imagenes/logo.png')) ?>"
                alt="Logo Nuvia"
                title="Logo Nuvia"
            >

            <span class="nombre-sitio">Nuvia</span>

        </a>


        <!-- ACCIONES RESPONSIVE -->

        <div class="acciones-navbar-mobile d-xl-none">

            <a
                class="perfil-navbar-mobile"
                href="<?= hNavbarAdmin(urlApp('admin/perfilAdmin.php')) ?>"
                aria-label="Ir a mi perfil"
            >

                <i class="bi bi-person-circle"></i>

                <span>

                    <?= hNavbarAdmin($primerNombre) ?>

                </span>

            </a>


            <!-- MENÚ HAMBURGUESA -->

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNavAltMarkup"
                aria-controls="navbarNavAltMarkup"
                aria-expanded="false"
                aria-label="Abrir o cerrar menú de navegación"
            >

                <span class="navbar-toggler-icon"></span>

            </button>

        </div>


        <!-- MENÚ DE NAVEGACIÓN -->

        <div
            class="collapse navbar-collapse"
            id="navbarNavAltMarkup"
        >

            <div class="navbar-nav-general">


                <!-- INICIO -->

                <a
                    class="nav-link"
                    href="<?= hNavbarAdmin(urlApp('index.php')) ?>"
                >

                    Inicio

                </a>


                <!-- PANEL -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/admin.php') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/admin.php')) ?>"
                    <?= activoNavbarAdmin('/admin/admin.php') ? 'aria-current="page"' : '' ?>
                >

                    Panel

                </a>


                <!-- AEROLÍNEAS -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/aerolineas/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/aerolineas/gestionAerolineas.php')) ?>"
                    <?= activoNavbarAdmin('/admin/aerolineas/') ? 'aria-current="true"' : '' ?>
                >

                    Aerolíneas

                </a>


                <!-- VUELOS -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/vuelos/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/vuelos/gestionVuelos.php')) ?>"
                    <?= activoNavbarAdmin('/admin/vuelos/') ? 'aria-current="true"' : '' ?>
                >

                    Vuelos

                </a>


                <!-- PROMOCIONES -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/promociones/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/promociones/gestionPromociones.php')) ?>"
                    <?= activoNavbarAdmin('/admin/promociones/') ? 'aria-current="true"' : '' ?>
                >

                    Promociones

                </a>


                <!-- NOVEDADES -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/novedades/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/novedades/gestionNovedades.php')) ?>"
                    <?= activoNavbarAdmin('/admin/novedades/') ? 'aria-current="true"' : '' ?>
                >

                    Novedades

                </a>


                <!-- REPORTES -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/reportes/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/reportes/gestionReportes.php')) ?>"
                    <?= activoNavbarAdmin('/admin/reportes/') ? 'aria-current="true"' : '' ?>
                >

                    Reportes

                </a>


                <!-- USUARIOS -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/usuarios/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/usuarios/gestionUsuarios.php')) ?>"
                    <?= activoNavbarAdmin('/admin/usuarios/') ? 'aria-current="true"' : '' ?>
                >

                    Usuarios

                </a>


                <!-- CEOs -->

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/ceos/') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/ceos/gestionCeos.php')) ?>"
                    <?= activoNavbarAdmin('/admin/ceos/') ? 'aria-current="true"' : '' ?>
                >

                    CEOs

                </a>

            </div>


            <!-- OPCIONES DE CUENTA EN ESCRITORIO -->

            <div class="opciones-cuenta dropdown">

                <button
                    class="info-usuario dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                >

                    <i class="bi bi-person-circle"></i>

                    Hola, <?= hNavbarAdmin($primerNombre) ?>!

                </button>


                <ul class="menu-usuarios dropdown-menu dropdown-menu-end">


                    <!-- MI PERFIL -->

                    <li>

                        <a
                            class="dropdown-item"
                            href="<?= hNavbarAdmin(urlApp('admin/perfilAdmin.php')) ?>"
                            <?= activoNavbarAdmin('/admin/perfilAdmin.php') ? 'aria-current="page"' : '' ?>
                        >

                            <i class="bi bi-person"></i>

                            Mi perfil

                        </a>

                    </li>


                    <li>

                        <hr class="dropdown-divider">

                    </li>


                    <!-- CERRAR SESIÓN -->

                    <li>

                        <form
                            method="POST"
                            action="<?= hNavbarAdmin(urlApp('php/cerrarSesion.php')) ?>"
                            class="m-0"
                        >

                            <?= campoCsrf() ?>

                            <button
                                type="submit"
                                class="boton-cerrar-sesion dropdown-item"
                            >

                                <i class="bi bi-box-arrow-right"></i>

                                Cerrar sesión

                            </button>

                        </form>

                    </li>

                </ul>

            </div>


            <!-- OPCIONES PARA CELULAR -->

            <div class="usuario-mobile">

                <a
                    class="nav-link <?= activoNavbarAdmin('/admin/perfilAdmin.php') ? 'active' : '' ?>"
                    href="<?= hNavbarAdmin(urlApp('admin/perfilAdmin.php')) ?>"
                    <?= activoNavbarAdmin('/admin/perfilAdmin.php') ? 'aria-current="page"' : '' ?>
                >

                    <i class="bi bi-person"></i>

                    Mi perfil

                </a>


                <form
                    method="POST"
                    action="<?= hNavbarAdmin(urlApp('php/cerrarSesion.php')) ?>"
                    class="m-0"
                >

                    <?= campoCsrf() ?>

                    <button
                        type="submit"
                        class="boton-cerrar-sesion nav-link"
                    >

                        <i class="bi bi-box-arrow-right"></i>

                        Cerrar sesión

                    </button>

                </form>

            </div>

        </div>

    </div>

</nav>