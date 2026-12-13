<?php

require_once __DIR__ . "/../../php/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/../../php/controlEnvios.php";

require_once __DIR__ . "/../../includes/verificarRol.php";
verificarRol(["usuario", "ceo", "administrador"]);


// VALIDAR MÉTODO DE SOLICITUD

exigirPostCsrf();

controlarEnvioFormulario();


// VALIDAR IDENTIFICADOR

$codReserva = filter_input(
    INPUT_POST,
    "id",
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1,
            "max_range" => 2147483647
        ]
    ]
);

if ($codReserva === false || $codReserva === null) {

    header(
        "Location: gestionReservas.php?error=cancelar",
        true,
        303
    );

    exit();
}


// OBTENER USUARIO

$codUsuario = (int) $_SESSION["codUsuario"];

require_once __DIR__ . "/../../php/consultasReservas.php";


// CANCELAR RESERVA

$correcta = false;

try {

    $correcta = cancelarReserva(
        $conexion,
        $codReserva,
        $codUsuario
    );

} catch (Throwable $e) {

    error_log(
        "Error al cancelar reserva: " . $e->getMessage()
    );

} finally {

    $conexion->close();
}


// REDIRECCIÓN

header(
    "Location: gestionReservas.php?"
    . ($correcta ? "cancelada=1" : "error=cancelar"),
    true,
    303
);

exit();