<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";


// CREAR NOVEDAD

function crearNovedad(
    $conexion,
    $texto,
    $fechaPublicacion,
    $fechaExpiracion
)
{
    exigirPostCsrf();
    $consulta = "INSERT INTO novedades
                 (
                     textoNovedad,
                     fechaPublicacionNovedad,
                     fechaExpiracionNovedad
                 )
                 VALUES (?, ?, ?)";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "sss",
        $texto,
        $fechaPublicacion,
        $fechaExpiracion
    );

    try {

        return $stmt->execute();

    } finally {

        $stmt->close();

    }
}


// OBTENER NOVEDADES ACTIVAS

function obtenerNovedadesActivas($conexion)
{
    $consulta = "SELECT *
                 FROM novedades
                 WHERE activoNovedad = 1
                 ORDER BY codNovedad";

    return $conexion->query($consulta);
}


// OBTENER NOVEDADES INACTIVAS

function obtenerNovedadesInactivas($conexion)
{
    $consulta = "SELECT *
                 FROM novedades
                 WHERE activoNovedad = 0
                 ORDER BY fechaEliminacion DESC";

    return $conexion->query($consulta);
}


// OBTENER UNA NOVEDAD

function obtenerNovedad($conexion, $codNovedad)
{
    $consulta = "SELECT *
                 FROM novedades
                 WHERE codNovedad = ?";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "i",
        $codNovedad
    );

    $stmt->execute();

    $resultado = $stmt->get_result();

    return $resultado->fetch_assoc();
}


function modificarNovedad(
    $conexion,
    $codNovedad,
    $texto,
    $fechaPublicacion,
    $fechaExpiracion
)
{
    exigirPostCsrf();

    $consulta = "UPDATE novedades
                 SET textoNovedad = ?,
                     fechaPublicacionNovedad = ?,
                     fechaExpiracionNovedad = ?
                 WHERE codNovedad = ?
                   AND activoNovedad = 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "sssi",
        $texto,
        $fechaPublicacion,
        $fechaExpiracion,
        $codNovedad
    );

    try {

        if (!$stmt->execute()) {
            return false;
        }

        if ($stmt->affected_rows === 1) {
            return true;
        }

        // Permitir guardar sin modificar ningún dato.
        $novedad = obtenerNovedad($conexion, $codNovedad);

        return $novedad
            && (int) $novedad["activoNovedad"] === 1;

    } finally {

        $stmt->close();

    }
}

// BAJA LÓGICA

function eliminarNovedad($conexion, $codNovedad)
{
    exigirPostCsrf();

    $consulta = "UPDATE novedades
                 SET activoNovedad = 0,
                     fechaEliminacion = NOW()
                 WHERE codNovedad = ?
                   AND activoNovedad = 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "i",
        $codNovedad
    );

    try {

        return $stmt->execute()
            && $stmt->affected_rows === 1;

    } finally {

        $stmt->close();

    }
}

// CANTIDAD DE NOVEDADES

function cantidadNovedades($conexion)
{
    $consulta = "SELECT COUNT(*) AS cantidad
                 FROM novedades";

    $resultado = $conexion->query($consulta);

    return $resultado->fetch_assoc()["cantidad"];
}

// OBTENER NOVEDADES VIGENTES PARA USUARIO

function obtenerNovedadesVigentes($conexion)
{
    $consulta = "
        SELECT textoNovedad,
               fechaPublicacionNovedad,
               fechaExpiracionNovedad
        FROM novedades
        WHERE activoNovedad = 1
          AND fechaPublicacionNovedad <= CURDATE()
          AND fechaExpiracionNovedad >= CURDATE()
        ORDER BY fechaPublicacionNovedad DESC
    ";

    return $conexion->query($consulta);
}

// CONTAR NOVEDADES ACTIVAS

function contarNovedadesActivas($conexion)
{
    $consulta = "SELECT COUNT(*) AS total
                 FROM novedades
                 WHERE activoNovedad = 1";

    $resultado = $conexion->query($consulta);

    return (int) $resultado->fetch_assoc()["total"];
}


// OBTENER NOVEDADES ACTIVAS PAGINADAS

function obtenerNovedadesActivasPaginadas($conexion, $limite, $offset)
{
    $consulta = "SELECT *
                 FROM novedades
                 WHERE activoNovedad = 1
                 ORDER BY codNovedad
                 LIMIT ? OFFSET ?";

    $stmt = $conexion->prepare($consulta);
    $stmt->bind_param("ii", $limite, $offset);
    $stmt->execute();

    return $stmt->get_result();
}