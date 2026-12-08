<?php
require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

$token = $_GET["token"] ?? "";

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    header("Location: ../inicioSesion.php?verificacion=invalida");
    exit();
}

require_once __DIR__ . "/conexionBD.php";

$consulta = $conexion->prepare(
    "SELECT codUsuario, fechaVerificacion
     FROM usuarios
     WHERE tokenVerificacion = ? AND verificado = 0"
);
$consulta->bind_param("s", $token);
$consulta->execute();
$usuario = $consulta->get_result()->fetch_assoc();
$consulta->close();

if (!$usuario) {
    exit("No se encontró un usuario con ese token.");
}

if (!$usuario["fechaVerificacion"]) {
    exit("El usuario no tiene fecha de verificación.");
}

if (strtotime($usuario["fechaVerificacion"]) < time()) {
    echo "Fecha de vencimiento: "
        . $usuario["fechaVerificacion"];

    echo "<br>Fecha actual de PHP: "
        . date("Y-m-d H:i:s");

    exit();
}

$actualizar = $conexion->prepare(
    "UPDATE usuarios
     SET verificado = 1, tokenVerificacion = NULL, fechaVerificacion = NOW()
     WHERE codUsuario = ?"
);
$actualizar->bind_param("i", $usuario["codUsuario"]);
$actualizar->execute();
$actualizar->close();
$conexion->close();

header("Location: ../inicioSesion.php?verificacion=correcta");
exit();
