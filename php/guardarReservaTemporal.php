<?php
require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

exigirPostCsrf();
require_once __DIR__ . '/procesarVueloElegido.php';

// No abrir la conexión ni cambiar la sesión ante datos inválidos.
$error = validarDatosReserva($_POST);
if ($error !== '') {
    http_response_code(400);
    exit($error);
}
require_once __DIR__ . '/conexionBD.php';
$error = guardarReservaTemporal($conexion, $_POST);
if ($error !== '') {
    http_response_code(400);
    exit($error);
}

foreach (['tipoViaje', 'origen', 'destino', 'fechaIda', 'fechaVuelta', 'tramo'] as $campo) {
    $_SESSION[$campo . 'Reserva'] = $_SESSION['reservaTemporal'][$campo];
}
echo "ok";
