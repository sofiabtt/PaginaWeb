<?php

function verificarRol($rolPermitido)
{
    if (session_status() === PHP_SESSION_NONE) {

        session_start();

    }

    $rolesPermitidos = (array) $rolPermitido;

    require_once __DIR__ . '/../php/mensajes.php';

    // COMPROBAR QUE HAYA INICIADO SESIÓN

    if (!isset($_SESSION["codUsuario"])) {

        redirigirConMensaje(
            'aviso',
            'Iniciá sesión',
            'Para acceder a esta sección necesitás iniciar sesión.',
            'inicioSesion.php',
            403
        );

        exit;

    }

    // COMPROBAR ESTADO ACTUAL DE LA CUENTA

    global $conexion;

    require_once __DIR__ . '/../php/conexionBD.php';

    $codUsuario = (int) $_SESSION["codUsuario"];

    $stmt = $conexion->prepare(
        "SELECT tipoUsuario, activoUsuario, verificado
         FROM usuarios
         WHERE codUsuario = ?"
    );

    $stmt->bind_param("i", $codUsuario);

    $stmt->execute();

    $usuario = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // COMPROBAR QUE LA CUENTA SIGA HABILITADA

    if (
        !$usuario
        || (int) $usuario["activoUsuario"] !== 1
        || (int) $usuario["verificado"] !== 1
        || $usuario["tipoUsuario"] !== ($_SESSION["tipoUsuario"] ?? null)
    ) {

        $_SESSION = [];

        session_regenerate_id(true);

        redirigirConMensaje(
            'aviso',
            'Sesión finalizada',
            'Tu cuenta ya no está habilitada o sus permisos cambiaron.',
            'inicioSesion.php',
            403
        );

        exit;

    }

    // COMPROBAR PERMISOS

    if (!in_array($usuario["tipoUsuario"], $rolesPermitidos, true)) {

        redirigirConMensaje(
            'error',
            'Acceso no autorizado',
            'Tu cuenta no tiene permisos para acceder a esta sección.',
            'index.php',
            403
        );

        exit;

    }

}