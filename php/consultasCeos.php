<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";


// OBTENER CEOs

function obtenerCeos($conexion)
{
    $consulta = "SELECT usuarios.*,
                        aerolineas.nombreAerolinea
                 FROM usuarios
                 LEFT JOIN aerolineas
                    ON usuarios.codUsuario = aerolineas.codUsuario
                 WHERE usuarios.tipoUsuario = 'ceo'
                 AND usuarios.activoUsuario = 1
                 ORDER BY usuarios.nombreUsuario";

    return $conexion->query($consulta);
}


// OBTENER UN CEO

function obtenerCeo($conexion, $codUsuario)
{
    $consulta = "SELECT usuarios.*,
                        aerolineas.codAerolinea,
                        aerolineas.nombreAerolinea
                 FROM usuarios
                 LEFT JOIN aerolineas
                    ON usuarios.codUsuario = aerolineas.codUsuario
                 WHERE usuarios.codUsuario = ?
                 AND usuarios.tipoUsuario = 'ceo'
                 AND usuarios.activoUsuario = 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "i",
        $codUsuario
    );

    $stmt->execute();

    $resultado = $stmt->get_result();

    return $resultado->fetch_assoc();
}


// VERIFICAR SI EXISTE UN EMAIL

function emailExiste($conexion, $email)
{
    $consulta = "SELECT codUsuario
                 FROM usuarios
                 WHERE emailUsuario = ?";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "s",
        $email
    );

    $stmt->execute();

    $resultado = $stmt->get_result();

    return $resultado->num_rows > 0;
}


// CREAR CEO

function crearCeo(
    $conexion,
    $nombre,
    $clave,
    $tipoUsuario,
    $email,
    $telefono,
    $verificado,
    $token,
    $fechaVerificacion
)
{
    exigirPostCsrf();
    $consulta = "INSERT INTO usuarios
                 (
                     nombreUsuario,
                     claveUsuario,
                     tipoUsuario,
                     emailUsuario,
                     telefonoUsuario,
                     verificado,
                     tokenVerificacion,
                     fechaVerificacion
                 )
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "sssssiss",
        $nombre,
        $clave,
        $tipoUsuario,
        $email,
        $telefono,
        $verificado,
        $token,
        $fechaVerificacion
    );

    if (!$stmt->execute()) {
        return false;
    }

    return $conexion->insert_id;
}


// CREAR CONTRASEÑA DEL CEO

function crearClaveCeo($conexion, $codUsuario, $claveHash)
{
    exigirPostCsrf();
    $huella = $_SESSION['autorizacionesCuenta']['claveCeo']['huella'] ?? '';
    $consulta = "UPDATE usuarios
                 SET claveUsuario = ?,
                     verificado = 1,
                     tokenVerificacion = NULL,
                     fechaVerificacion = NULL
                 WHERE codUsuario = ? AND tipoUsuario = 'ceo' AND activoUsuario = 1
                   AND fechaVerificacion > NOW() AND SHA2(tokenVerificacion, 256) = ?";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "sis",
        $claveHash,
        $codUsuario,
        $huella
    );

    return $stmt->execute() && $stmt->affected_rows === 1;
}


// ELIMINAR CEO - BAJA LÓGICA

function eliminarCeo($conexion, $codUsuario)
{
    exigirPostCsrf();

    $conexion->begin_transaction();

    try {

        // DAR DE BAJA AL CEO

        $consulta = "UPDATE usuarios
                     SET activoUsuario = 0,
                         fechaEliminacion = NOW(),
                         tokenVerificacion = NULL,
                         fechaVerificacion = NULL,
                         tokenRecuperacion = NULL,
                         expiracionTokenRecuperacion = NULL
                     WHERE codUsuario = ?
                     AND tipoUsuario = 'ceo'
                     AND activoUsuario = 1";

        $stmt = $conexion->prepare($consulta);

        $stmt->bind_param(
            "i",
            $codUsuario
        );

        $resultado = $stmt->execute()
            && $stmt->affected_rows === 1;

        $stmt->close();

        if (!$resultado) {

            throw new \RuntimeException(
                "El CEO no existe o ya fue eliminado."
            );

        }

        // DESVINCULAR CEO DE LA AEROLÍNEA

        $consulta = "UPDATE aerolineas
                     SET codUsuario = NULL
                     WHERE codUsuario = ?";

        $stmt = $conexion->prepare($consulta);

        $stmt->bind_param(
            "i",
            $codUsuario
        );

        $resultado = $stmt->execute();

        $stmt->close();

        if (!$resultado) {

            throw new \RuntimeException(
                "No se pudo desvincular la aerolínea."
            );

        }

        $conexion->commit();

        return true;

    } catch (\Throwable $e) {

        $conexion->rollback();

        error_log($e->getMessage());

        return false;

    }

}

// CANTIDAD DE CEOs ACTIVOS

function cantidadCeos($conexion)
{
    $consulta = "SELECT COUNT(*) AS cantidad
                 FROM usuarios
                 WHERE tipoUsuario = 'ceo'
                 AND activoUsuario = 1";

    $resultado = $conexion->query($consulta);

    return (int) $resultado->fetch_assoc()["cantidad"];
}

// VERIFICAR QUE SEA CEO

function verificarCeo()
{
    if (
        !isset($_SESSION["tipoUsuario"]) ||
        $_SESSION["tipoUsuario"] != "ceo"
    ) {

        header("Location: ../inicioSesion.php");
        exit();

    }
}


// OBTENER CÓDIGO DEL CEO

function obtenerCodCeo()
{
    if (!isset($_SESSION["codUsuario"])) {

        echo "No se pudo identificar al CEO.";
        exit();

    }

    return $_SESSION["codUsuario"];
}

// CONTAR CEOs ACTIVOS EN EL SISTEMA

function contarCeosActivos($conexion)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS total
        FROM usuarios
        WHERE tipoUsuario = 'ceo'
          AND activoUsuario = 1
    ");

    $consulta->execute();

    $resultado = $consulta->get_result();

    return (int) $resultado->fetch_assoc()["total"];
}


// OBTENER CEOs PAGINADOS

function obtenerCeosPaginados($conexion, $limite, $offset)
{
    $consulta = $conexion->prepare("
        SELECT
            usuarios.*,
            aerolineas.nombreAerolinea

        FROM usuarios

        LEFT JOIN aerolineas
            ON usuarios.codUsuario = aerolineas.codUsuario

        WHERE usuarios.tipoUsuario = 'ceo'
          AND usuarios.activoUsuario = 1

        ORDER BY
            usuarios.nombreUsuario ASC,
            usuarios.codUsuario ASC

        LIMIT ? OFFSET ?
    ");

    $consulta->bind_param(
        "ii",
        $limite,
        $offset
    );

    $consulta->execute();

    return $consulta->get_result();
}

// OBTENER USUARIO POR EMAIL

function buscarUsuarioPorEmailCeo($conexion, $email)
{
    $consulta = "SELECT codUsuario,
                        tipoUsuario,
                        activoUsuario
                 FROM usuarios
                 WHERE emailUsuario = ?";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param("s", $email);

    $stmt->execute();

    $resultado = $stmt->get_result();

    return $resultado->fetch_assoc();
}


// REACTIVAR CEO ELIMINADO

function reactivarCeo(
    $conexion,
    $codUsuario,
    $nombre,
    $telefono,
    $token,
    $fechaVerificacion
)
{
    exigirPostCsrf();
    $consulta = "UPDATE usuarios
                 SET nombreUsuario = ?,
                     telefonoUsuario = ?,
                     claveUsuario = NULL,
                     verificado = 0,
                     tokenVerificacion = ?,
                     fechaVerificacion = ?,
                     activoUsuario = 1,
                     fechaEliminacion = NULL,
                     tokenRecuperacion = NULL,
                     expiracionTokenRecuperacion = NULL
                 WHERE codUsuario = ?
                 AND tipoUsuario = 'ceo'
                 AND activoUsuario = 0";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "ssssi",
        $nombre,
        $telefono,
        $token,
        $fechaVerificacion,
        $codUsuario
    );

    return $stmt->execute()
        && $stmt->affected_rows === 1;
}