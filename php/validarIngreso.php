<?php

session_start();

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

    if (!filter_var($gmail, FILTER_VALIDATE_EMAIL)) {

        header(
            "Location: " .
            urlApp(
                "inicioSesion.php?error=correo_invalido"
                . "&gmail=" . urlencode($gmail)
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
            . "&gmail=" . urlencode($gmail)
        )
    );

    exit();


} else {

    header("Location: " . urlApp("inicioSesion.php"));

    exit();

}

?>