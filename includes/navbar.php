<?php
require_once __DIR__ . "/../php/controlEnvios.php";

require_once __DIR__ . '/../php/conexionBD.php';

if (session_status() === PHP_SESSION_NONE) {

    session_start();
}


$estaLogueado = isset($_SESSION["codUsuario"]);


if ($estaLogueado) {

    $tipoUsuario = $_SESSION["tipoUsuario"];

    $primerNombre = explode(
        " ",
        $_SESSION["nombreUsuario"]
    )[0];


    // RUTA DEL PERFIL Y PANEL SEGÚN EL ROL

    if ($tipoUsuario === "administrador") {

        $rutaPerfil = "admin/perfilAdmin.php";

        $rutaPanel = "admin/admin.php";

    } elseif ($tipoUsuario === "ceo") {

        $rutaPerfil = "ceo/perfilCeo.php";

        $rutaPanel = "ceo/ceo.php";

    } else {

        $rutaPerfil = "usuario/perfil.php";

        $rutaPanel = null;
    }

} else {

    $tipoUsuario = null;

    $primerNombre = null;

    $rutaPerfil = null;

    $rutaPanel = null;
}

?>

<nav class="navbar navbar-expand-xl">

    <div class="container-fluid">


        <!-- LOGO NUVIA -->

        <a
            class="navbar-brand"
            href="<?= htmlspecialchars(urlApp('index.php'), ENT_QUOTES, 'UTF-8') ?>"
        >

            <img
                src="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>"
                alt="Logo Nuvia" title="Logo Nuvia"
            >

            <h1>Nuvia</h1>

        </a>


        <!-- ACCIONES DEL NAVBAR RESPONSIVE -->

        <div class="acciones-navbar-mobile d-xl-none">

            <?php if ($estaLogueado) { ?>

                <a
                    class="perfil-navbar-mobile"
                    href="<?= htmlspecialchars(urlApp($rutaPerfil), ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Ir a mi perfil"
                >

                    <i class="bi bi-person-circle"></i>

                    <span>
                        <?= htmlspecialchars($primerNombre, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                </a>

            <?php } ?>


            <!-- MENÚ HAMBURGUESA -->

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNavAltMarkup"
                aria-controls="navbarNavAltMarkup"
                aria-expanded="false"
                aria-label="Abrir menú de navegación"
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
                    class="nav-link"
                    href="<?= htmlspecialchars(urlApp('index.php'), ENT_QUOTES, 'UTF-8') ?>"
                >
                    Inicio
                </a>


                <!-- OPCIONES PARA TODOS LOS USUARIOS LOGUEADOS -->

                <?php if ($estaLogueado) { ?>


                    <!-- NOVEDADES -->

                    <a
                        class="nav-link"
                        href="<?= htmlspecialchars(urlApp('usuario/novedades.php'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                        Novedades
                    </a>


                    <!-- RESERVAS PENDIENTES -->

                    <a
                        class="nav-link"
                        href="<?= htmlspecialchars(urlApp('usuario/reservas/gestionReservas.php'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                        Reservas pendientes
                    </a>


                    <!-- MIS VIAJES -->

                    <a
                        class="nav-link"
                        href="<?= htmlspecialchars(urlApp('usuario/historialCompras.php'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                        Mis viajes
                    </a>


                    <!-- BUSCAR VUELOS -->

                    <a
                        class="nav-link"
                        href="<?= htmlspecialchars(urlApp('index.php#buscador'), ENT_QUOTES, 'UTF-8') ?>"
                    >

                        <i class="bi bi-search"></i>

                        Buscar vuelos

                    </a>


                    <!-- PANEL DE GESTIÓN: SOLO CEO Y ADMIN -->

                    <?php if ($rutaPanel !== null) { ?>

                        <a
                            class="nav-link"
                            href="<?= htmlspecialchars(urlApp($rutaPanel), ENT_QUOTES, 'UTF-8') ?>"
                        >

                            <i class="bi bi-calendar3"></i>

                            Ir al panel de gestión

                        </a>

                    <?php } ?>


                <?php } ?>

            </div>


            <?php if ($estaLogueado) { ?>


                <!-- OPCIONES DE CUENTA -->

                <div class="opciones-cuenta dropdown">

                    <button
                        class="info-usuario dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >

                        <i class="bi bi-person-circle"></i>

                        Hola, <?= htmlspecialchars($primerNombre, ENT_QUOTES, 'UTF-8') ?>!

                    </button>


                    <ul class="menu-usuarios dropdown-menu dropdown-menu-end">


                        <!-- MI PERFIL -->

                        <li>

                            <a
                                class="dropdown-item"
                                href="<?= htmlspecialchars(urlApp($rutaPerfil), ENT_QUOTES, 'UTF-8') ?>"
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
                                action="<?= htmlspecialchars(urlApp('php/cerrarSesion.php'), ENT_QUOTES, 'UTF-8') ?>"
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
                        class="nav-link"
                        href="<?= htmlspecialchars(urlApp($rutaPerfil), ENT_QUOTES, 'UTF-8') ?>"
                    >

                        <i class="bi bi-person"></i>

                        Mi perfil

                    </a>


                    <form
                        method="POST"
                        action="<?= htmlspecialchars(urlApp('php/cerrarSesion.php'), ENT_QUOTES, 'UTF-8') ?>"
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


            <?php } else { ?>


                <!-- USUARIO NO REGISTRADO -->

                <div class="opciones-acceso">

                    <a
                        class="nav-link btn-iniciosesion"
                        href="<?= htmlspecialchars(urlApp('inicioSesion.php'), ENT_QUOTES, 'UTF-8') ?>"
                    >

                        <i class="bi bi-person-check"></i>

                        Iniciar sesión

                    </a>


                    <a
                        class="nav-link btn-registro"
                        href="<?= htmlspecialchars(urlApp('registro.php'), ENT_QUOTES, 'UTF-8') ?>"
                    >

                        <i class="bi bi-person-plus"></i>

                        Registrate

                    </a>

                </div>

            <?php } ?>

        </div>

    </div>

</nav>