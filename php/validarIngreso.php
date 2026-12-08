<?php
require_once __DIR__ . "/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/conexionBD.php";


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $gmail = isset($_POST["gmail"]) && is_string($_POST["gmail"])
        ? trim($_POST["gmail"])
        : "";


    // =========================
    // VALIDAR MAIL VACÍO
    // =========================

    if (empty($gmail)) {

        header(
            "Location: " .
            urlApp("inicioSesion.php?error=correo_vacio")
        );

        exit();

    }


    // =========================
    // VALIDAR FORMATO DEL MAIL
    // =========================

    if (validarEmail($gmail) !== "") {

        header(
            "Location: " .
            urlApp(
                "inicioSesion.php?error=correo_invalido"
                . "&gmail=" . urlencode(mb_substr($gmail, 0, 100))
            )
        );

        exit();

    }


    // =========================
    // BUSCAR USUARIO
    // =========================

    $consulta = $conexion->prepare(
        "SELECT * FROM usuarios WHERE emailUsuario = ?"
    );

    $consulta->bind_param("s", $gmail);

    $consulta->execute();

    $resultado = $consulta->get_result();


    // =========================
    // SI EL USUARIO EXISTE
    // =========================

    if ($resultado->num_rows > 0) {

        $usuario = $resultado->fetch_assoc();

        // Todavía no se encuentra autenticado.
        // Guardamos el correo para el siguiente paso.

        $_SESSION["gmailIngreso"] = $gmail;

        $consulta->close();
        $conexion->close();

        header("Location: " . urlApp("ingresoContra.php"));

        exit();

    }


    // =========================
    // SI EL USUARIO NO EXISTE
    // =========================

    $consulta->close();
    $conexion->close();

    header(
        "Location: " .
        urlApp(
            "inicioSesion.php?error=usuario"
            . "&gmail=" . urlencode(mb_substr($gmail, 0, 100))
        )
    );

    exit();


} else {

    header("Location: " . urlApp("inicioSesion.php"));

    exit();

}

?>