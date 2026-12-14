<?php

require_once __DIR__ . "/../php/controlEnvios.php";
require_once __DIR__ . "/../php/conexionBD.php";

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}


// DATOS DE SESIÓN

$tipoUsuario = $_SESSION["tipoUsuario"] ?? null;

$estaLogueado =
    (int) ($_SESSION["codUsuario"] ?? 0) > 0
    && in_array(
        $tipoUsuario,
        ["usuario", "ceo", "administrador"],
        true
    );

$primerNombre = null;

$rutaPerfil = null;

$rutaPanel = null;


if ($estaLogueado) {

    $nombreCompleto = trim(
        (string) ($_SESSION["nombreUsuario"] ?? "")
    );

    $primerNombre = $nombreCompleto !== ""

        ? preg_split('/\s+/u', $nombreCompleto)[0]

        : "Usuario";


    // RUTAS SEGÚN EL ROL

    switch ($tipoUsuario) {

        case "administrador":

            $rutaPerfil = "admin/perfilAdmin.php";

            $rutaPanel = "admin/admin.php";

            break;


        case "ceo":

            $rutaPerfil = "ceo/perfilCeo.php";

            $rutaPanel = "ceo/ceo.php";

            break;


        case "usuario":

            $rutaPerfil = "usuario/perfil.php";

            break;

    }

}


// IDENTIFICAR SECCIÓN ACTUAL

$rutaActualGeneral = $_SERVER["SCRIPT_NAME"] ?? "";


// FUNCIONES DE PRESENTACIÓN

function hNavbarGeneral($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function activoNavbarGeneral($ruta)
{
    global $rutaActualGeneral;

    return str_ends_with(
        $rutaActualGeneral,
        "/" . ltrim($ruta, "/")
    );
}

?>

<a class="salto-contenido" href="#contenido-principal">
    Saltar al contenido principal
</a>


<nav class="navbar navbar-expand-xl">

    <div class="container-fluid">


        <!-- LOGO NUVIA -->

        <a
            class="navbar-brand"
            href="<?= hNavbarGeneral(urlApp('index.php')) ?>"
        >

            <img
                src="<?= hNavbarGeneral(urlApp('imagenes/logo.png')) ?>"
                alt="Logo Nuvia"
                title="Logo Nuvia"
            >

            <span class="nombre-sitio">Nuvia</span>

        </a>


        <!-- ACCIONES RESPONSIVE -->

        <div class="acciones-navbar-mobile d-xl-none">

            <?php if ($estaLogueado): ?>

                <a
                    class="perfil-navbar-mobile"
                    href="<?= hNavbarGeneral(urlApp($rutaPerfil)) ?>"
                    aria-label="Ir a mi perfil"
                >

                    <i class="bi bi-person-circle"></i>

                    <span>

                        <?= hNavbarGeneral($primerNombre) ?>

                    </span>

                </a>

            <?php endif; ?>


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


        <div
            class="collapse navbar-collapse"
            id="navbarNavAltMarkup"
        >


            <!-- NAVEGACIÓN GENERAL -->

            <div class="navbar-nav-general">


                <!-- INICIO -->

                <a
                    class="nav-link <?= activoNavbarGeneral('index.php') ? 'active' : '' ?>"
                    href="<?= hNavbarGeneral(urlApp('index.php')) ?>"
                    <?= activoNavbarGeneral('index.php') ? 'aria-current="page"' : '' ?>
                >

                    Inicio

                </a>


                <?php if ($estaLogueado): ?>


                    <!-- NOVEDADES -->

                    <a
                        class="nav-link <?= activoNavbarGeneral('usuario/novedades.php') ? 'active' : '' ?>"
                        href="<?= hNavbarGeneral(urlApp('usuario/novedades.php')) ?>"
                        <?= activoNavbarGeneral('usuario/novedades.php') ? 'aria-current="page"' : '' ?>
                    >

                        Novedades

                    </a>


                    <!-- RESERVAS PENDIENTES -->

                    <a
                        class="nav-link <?= activoNavbarGeneral('usuario/reservas/gestionReservas.php') ? 'active' : '' ?>"
                        href="<?= hNavbarGeneral(urlApp('usuario/reservas/gestionReservas.php')) ?>"
                        <?= activoNavbarGeneral('usuario/reservas/gestionReservas.php') ? 'aria-current="page"' : '' ?>
                    >

                        Reservas pendientes

                    </a>


                    <!-- MIS VIAJES -->

                    <a
                        class="nav-link <?= activoNavbarGeneral('usuario/historialCompras.php') ? 'active' : '' ?>"
                        href="<?= hNavbarGeneral(urlApp('usuario/historialCompras.php')) ?>"
                        <?= activoNavbarGeneral('usuario/historialCompras.php') ? 'aria-current="page"' : '' ?>
                    >

                        Mis viajes

                    </a>


                    <!-- BUSCAR VUELOS -->

                    <a
                        class="nav-link <?= activoNavbarGeneral('resultadosVuelos.php') || activoNavbarGeneral('usuario/vuelos/buscarVuelos.php') ? 'active' : '' ?>"
                        href="<?= hNavbarGeneral(urlApp('index.php#buscador')) ?>"
                    >

                        <i class="bi bi-search"></i>

                        Buscar vuelos

                    </a>


                    <!-- PANEL DE GESTIÓN -->

                    <?php if ($rutaPanel !== null): ?>

                        <a
                            class="nav-link"
                            href="<?= hNavbarGeneral(urlApp($rutaPanel)) ?>"
                        >

                            <i class="bi bi-calendar3"></i>

                            Ir al panel de gestión

                        </a>

                    <?php endif; ?>


                <?php endif; ?>

            </div>


            <?php if ($estaLogueado): ?>


                <!-- OPCIONES DE CUENTA EN ESCRITORIO -->

                <div class="opciones-cuenta dropdown">

                    <button
                        class="info-usuario dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >

                        <i class="bi bi-person-circle"></i>

                        Hola, <?= hNavbarGeneral($primerNombre) ?>!

                    </button>


                    <ul class="menu-usuarios dropdown-menu dropdown-menu-end">


                        <!-- MI PERFIL -->

                        <li>

                            <a
                                class="dropdown-item"
                                href="<?= hNavbarGeneral(urlApp($rutaPerfil)) ?>"
                                <?= activoNavbarGeneral($rutaPerfil) ? 'aria-current="page"' : '' ?>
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
                                action="<?= hNavbarGeneral(urlApp('php/cerrarSesion.php')) ?>"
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
                        class="nav-link <?= activoNavbarGeneral($rutaPerfil) ? 'active' : '' ?>"
                        href="<?= hNavbarGeneral(urlApp($rutaPerfil)) ?>"
                        <?= activoNavbarGeneral($rutaPerfil) ? 'aria-current="page"' : '' ?>
                    >

                        <i class="bi bi-person"></i>

                        Mi perfil

                    </a>


                    <form
                        method="POST"
                        action="<?= hNavbarGeneral(urlApp('php/cerrarSesion.php')) ?>"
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


            <?php else: ?>


                <!-- USUARIO NO REGISTRADO -->

                <div class="opciones-acceso">

                    <a
                        class="nav-link btn-iniciosesion"
                        href="<?= hNavbarGeneral(urlApp('inicioSesion.php')) ?>"
                        <?= activoNavbarGeneral('inicioSesion.php') ? 'aria-current="page"' : '' ?>
                    >

                        <i class="bi bi-person-check"></i>

                        Iniciar sesión

                    </a>


                    <a
                        class="nav-link btn-registro"
                        href="<?= hNavbarGeneral(urlApp('registro.php')) ?>"
                        <?= activoNavbarGeneral('registro.php') ? 'aria-current="page"' : '' ?>
                    >

                        <i class="bi bi-person-plus"></i>

                        Registrate

                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</nav>