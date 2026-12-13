<?php
require_once __DIR__ . "/controlEnvios.php";
exigirPostCsrf();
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


function errorRegistro(string $error, string $gmail): void {
    require_once __DIR__ . '/formularios.php';
    $_POST['gmail'] = mb_strlen($gmail) <= 100 ? $gmail : '';
    guardarFormulario('registro.php', ['error' => $error], ['gmail']);
    header('Location: ../registro.php', true, 303);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $gmail = isset($_POST["gmail"]) && is_string($_POST["gmail"])
        ? trim($_POST["gmail"])
        : "";


    // =========================
    // VALIDAR MAIL VACÍO
    // =========================

    if (empty($gmail)) {

        errorRegistro('correo_vacio', $gmail);



        exit();

    }


    // =========================
    // VALIDAR FORMATO DEL MAIL
    // =========================

    if (validarEmail($gmail) !== "") {

        errorRegistro('correo_invalido', $gmail);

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

        errorRegistro('usuario_existente', $gmail);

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

    header("Location: ../registroDatosPersonales.php", true, 303);

    exit();

}