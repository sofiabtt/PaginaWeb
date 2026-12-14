<?php

require_once __DIR__ . "/../../php/controlEnvios.php";

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}


// OBTENER NOMBRE DEL USUARIO

$nombreCompleto = trim(
    (string) ($_SESSION["nombreUsuario"] ?? "")
);

$primerNombre = $nombreCompleto !== ""

    ? preg_split('/\s+/u', $nombreCompleto)[0]

    : "Usuario";


// IDENTIFICAR SECCIÓN ACTUAL

$rutaActualCeo = $_SERVER["SCRIPT_NAME"] ?? "";


// FUNCIONES DE PRESENTACIÓN

function hNavbarCeo($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function activoNavbarCeo($ruta)
{
    global $rutaActualCeo;

    return str_contains($rutaActualCeo, $ruta);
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
            href="<?= hNavbarCeo(urlApp('ceo/ceo.php')) ?>"
        >

            <img
                src="<?= hNavbarCeo(urlApp('imagenes/logo.png')) ?>"
                alt="Logo Nuvia"
                title="Logo Nuvia"
            >

            <span class="nombre-sitio">Nuvia</span>

        </a>


        <!-- MENÚ MOBILE -->

        <div class="acciones-navbar-mobile d-xl-none">

            <a
                class="perfil-navbar-mobile"
                href="<?= hNavbarCeo(urlApp('ceo/perfilCeo.php')) ?>"
                aria-label="Ir a mi perfil"
            >

                <i class="bi bi-person-circle"></i>

                <span>

                    <?= hNavbarCeo($primerNombre) ?>

                </span>

            </a>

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


        <!-- NAVEGACIÓN -->

        <div
            class="collapse navbar-collapse"
            id="navbarNavAltMarkup"
        >

            <div class="navbar-nav-general">

                <!-- INICIO -->

                <a
                    class="nav-link"
                    href="<?= hNavbarCeo(urlApp('index.php')) ?>"
                >

                    Inicio

                </a>


                <!-- PANEL -->

                <a
                    class="nav-link <?= activoNavbarCeo('/ceo/ceo.php') ? 'active' : '' ?>"
                    href="<?= hNavbarCeo(urlApp('ceo/ceo.php')) ?>"
                    <?= activoNavbarCeo('/ceo/ceo.php') ? 'aria-current="page"' : '' ?>
                >

                    Panel

                </a>


                <!-- VUELOS -->

                <a
                    class="nav-link <?= activoNavbarCeo('/ceo/vuelos/') ? 'active' : '' ?>"
                    href="<?= hNavbarCeo(urlApp('ceo/vuelos/gestionVuelos.php')) ?>"
                    <?= activoNavbarCeo('/ceo/vuelos/') ? 'aria-current="true"' : '' ?>
                >

                    Vuelos

                </a>


                <!-- PROMOCIONES -->

                <a
                    class="nav-link <?= activoNavbarCeo('/ceo/promociones/') ? 'active' : '' ?>"
                    href="<?= hNavbarCeo(urlApp('ceo/promociones/gestionPromocion.php')) ?>"
                    <?= activoNavbarCeo('/ceo/promociones/') ? 'aria-current="true"' : '' ?>
                >

                    Promociones

                </a>


                <!-- REPORTES -->

                <a
                    class="nav-link <?= activoNavbarCeo('/ceo/reportes/') ? 'active' : '' ?>"
                    href="<?= hNavbarCeo(urlApp('ceo/reportes/gestionReportes.php')) ?>"
                    <?= activoNavbarCeo('/ceo/reportes/') ? 'aria-current="true"' : '' ?>
                >

                    Reportes

                </a>


                <!-- OPCIONES DE CUENTA -->

                <div>

                    <!-- ESCRITORIO -->

                    <div class="opciones-cuenta dropdown">

                        <button
                            class="info-usuario dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >

                            <i class="bi bi-person-circle"></i>

                            Hola, <?= hNavbarCeo($primerNombre) ?>!

                        </button>

                        <ul class="menu-usuarios dropdown-menu dropdown-menu-end">

                            <li>

                                <a
                                    class="dropdown-item"
                                    href="<?= hNavbarCeo(urlApp('ceo/perfilCeo.php')) ?>"
                                    <?= activoNavbarCeo('/ceo/perfilCeo.php') ? 'aria-current="page"' : '' ?>
                                >

                                    <i class="bi bi-person"></i>

                                    Mi perfil

                                </a>

                            </li>

                            <li>

                                <hr class="dropdown-divider">

                            </li>

                            <li>

                                <form
                                    method="POST"
                                    action="<?= hNavbarCeo(urlApp('php/cerrarSesion.php')) ?>"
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


                    <!-- MOBILE -->

                    <div class="usuario-mobile">

                        <a
                            class="nav-link <?= activoNavbarCeo('/ceo/perfilCeo.php') ? 'active' : '' ?>"
                            href="<?= hNavbarCeo(urlApp('ceo/perfilCeo.php')) ?>"
                            <?= activoNavbarCeo('/ceo/perfilCeo.php') ? 'aria-current="page"' : '' ?>
                        >

                            <i class="bi bi-person"></i>

                            Mi perfil

                        </a>

                        <form
                            method="POST"
                            action="<?= hNavbarCeo(urlApp('php/cerrarSesion.php')) ?>"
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

        </div>

    </div>

</nav>