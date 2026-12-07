<?php

function verificarRol($rolPermitido)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Permitir recibir un solo rol o varios roles

    $rolesPermitidos = (array) $rolPermitido;

    if (
        !isset($_SESSION["codUsuario"]) ||
        !in_array(
            $_SESSION["tipoUsuario"] ?? null,
            $rolesPermitidos,
            true
        )
    ) {

        http_response_code(403);

        exit("No tenés permisos para realizar esta operación.");
    }
}