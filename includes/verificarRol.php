<?php

function verificarRol($rolPermitido)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Permitir recibir un solo rol o varios roles

    $rolesPermitidos = (array) $rolPermitido;

    //el usuario no inició sesión 
    if (!isset($_SESSION["codUsuario"])) {
        require_once __DIR__ . '/../php/mensajes.php';

        redirigirConMensaje(
            'aviso',
            'Iniciá sesión',
            'Para acceder a esta sección necesitás iniciar sesión.',
            'inicioSesion.php',
            403
        );
    }

    //el usuario inició sesión, pero no tiene el rol permitido
    if (!in_array($_SESSION["tipoUsuario"] ?? null, $rolesPermitidos, true)) {
        require_once __DIR__ . '/../php/mensajes.php';

        redirigirConMensaje(
            'error',
            'Acceso no autorizado',
            'Tu cuenta no tiene permisos para acceder a esta sección.',
            'index.php',
            403
        );
    }
}