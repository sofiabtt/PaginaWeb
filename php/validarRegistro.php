<?php

require_once __DIR__ . "/controlEnvios.php";
exigirPostCsrf();
controlarEnvioFormulario();

require_once __DIR__ . "/validaciones.php";
validarEstructuraSolicitud();

require_once __DIR__ . "/conexionBD.php";
require_once __DIR__ . "/registroPendiente.php";

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}


// ERROR DE REGISTRO

function errorRegistro(string $error, string $gmail): void
{
    require_once __DIR__ . '/formularios.php';

    $_POST['gmail'] = mb_strlen($gmail, "UTF-8") <= 100
        ? $gmail
        : '';

    guardarFormulario(
        'registro.php',
        ['error' => $error],
        ['gmail']
    );

    header('Location: ../registro.php', true, 303);

    exit;
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    unset(
        $_SESSION["gmailRegistro"],
        $_SESSION["datosRegistro"]
    );

    $gmail = isset($_POST["gmail"]) && is_string($_POST["gmail"])
        ? trim($_POST["gmail"])
        : "";


    // VALIDAR CORREO VACÍO

    if ($gmail === "") {

        errorRegistro('correo_vacio', $gmail);

    }


    // VALIDAR FORMATO DEL CORREO

    if (validarEmail($gmail) !== "") {

        errorRegistro('correo_invalido', $gmail);

    }


    // COMPROBAR DISPONIBILIDAD DEL CORREO

    $disponible = correoDisponibleParaRegistro(
        $conexion,
        $gmail
    );

    if (!$disponible) {

        $conexion->close();

        errorRegistro('usuario_existente', $gmail);

    }


    // GUARDAR CORREO EN SESIÓN

    $_SESSION["gmailRegistro"] = $gmail;

    $conexion->close();


    // CONTINUAR CON DATOS PERSONALES

    header(
        "Location: ../registroDatosPersonales.php",
        true,
        303
    );

    exit;

}