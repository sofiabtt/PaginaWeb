<?php
require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// =========================
// CONEXIÓN
// =========================

require_once __DIR__ . '/conexionBD.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $gmail = isset($_POST["gmail"]) && is_string($_POST["gmail"])
        ? trim($_POST["gmail"])
        : "";


    // =========================
    // VALIDAR MAIL VACÍO
    // =========================

    if (empty($gmail)) {

        header("Location: ../registro.php?error=correo_vacio");

        exit();

    }


    // =========================
    // VALIDAR FORMATO DEL MAIL
    // =========================

    if (validarEmail($gmail) !== "") {

        header(
            "Location: ../registro.php"
            . "?error=correo_invalido"
            . "&gmail=" . urlencode(mb_substr($gmail, 0, 100))
        );

        exit();

    }


    // =========================
    // BUSCAR SI YA EXISTE
    // =========================

    $consulta = $conexion->prepare("
        SELECT codUsuario
        FROM usuarios
        WHERE emailUsuario = ?
    ");

    $consulta->bind_param(
        "s",
        $gmail
    );

    $consulta->execute();

    $resultado =
        $consulta->get_result();


    // =========================
    // SI YA EXISTE
    // =========================

    if ($resultado->num_rows > 0) {

        $consulta->close();
        $conexion->close();

        header(
            "Location: ../registro.php"
            . "?error=usuario_existente"
            . "&gmail=" . urlencode(mb_substr($gmail, 0, 100))
        );

        exit();

    }


    // =========================
    // GUARDAR MAIL EN SESIÓN
    // =========================

    $_SESSION["gmailRegistro"] = $gmail;


    $consulta->close();
    $conexion->close();


    // =========================
    // IR A DATOS PERSONALES
    // =========================

    header("Location: ../registroDatosPersonales.php");

    exit();

}