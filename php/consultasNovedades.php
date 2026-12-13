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

    try {

        $stmt->bind_param(
            "sss",
            $texto,
            $fechaPublicacion,
            $fechaExpiracion
        );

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
                 ORDER BY fechaEliminacion DESC,
                          codNovedad DESC";

    return $conexion->query($consulta);
}


// OBTENER UNA NOVEDAD

function obtenerNovedad($conexion, $codNovedad)
{
    $consulta = "SELECT *
                 FROM novedades
                 WHERE codNovedad = ?";

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param(
            "i",
            $codNovedad
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $novedad = $resultado->fetch_assoc();

        $resultado->free();

        return $novedad;

    } finally {

        $stmt->close();

    }
}


// MODIFICAR NOVEDAD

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

    try {

        $stmt->bind_param(
            "sssi",
            $texto,
            $fechaPublicacion,
            $fechaExpiracion,
            $codNovedad
        );

        if (!$stmt->execute()) {

            return false;

        }

        if ($stmt->affected_rows === 1) {

            return true;

        }

        // Permitir guardar sin modificar ningún dato.

        $novedad = obtenerNovedad(
            $conexion,
            $codNovedad
        );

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

    try {

        $stmt->bind_param(
            "i",
            $codNovedad
        );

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

    $cantidad = (int) $resultado
        ->fetch_assoc()["cantidad"];

    $resultado->free();

    return $cantidad;
}


// CONDICIONES DE VIGENCIA

function condicionesNovedadesVigentes()
{
    return "activoNovedad = 1
            AND fechaPublicacionNovedad <= CURDATE()
            AND fechaExpiracionNovedad >= CURDATE()";
}


// CONTAR NOVEDADES VIGENTES

function contarNovedadesVigentes($conexion)
{
    $consulta = "SELECT COUNT(*) AS total
                 FROM novedades
                 WHERE " . condicionesNovedadesVigentes();

    $resultado = $conexion->query($consulta);

    $total = (int) $resultado
        ->fetch_assoc()["total"];

    $resultado->free();

    return $total;
}


// OBTENER NOVEDADES VIGENTES PARA USUARIO

function obtenerNovedadesVigentes(
    $conexion,
    $limite = null,
    $offset = 0
)
{
    $consulta = "SELECT textoNovedad,
                        fechaPublicacionNovedad,
                        fechaExpiracionNovedad
                 FROM novedades
                 WHERE " . condicionesNovedadesVigentes() . "
                 ORDER BY fechaPublicacionNovedad DESC,
                          codNovedad DESC";

    // Mantener compatibilidad con las páginas
    // que necesitan todas las novedades vigentes.

    if ($limite === null) {

        return $conexion->query($consulta);

    }

    $limite = max(1, (int) $limite);

    $offset = max(0, (int) $offset);

    $consulta .= " LIMIT ? OFFSET ?";

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param(
            "ii",
            $limite,
            $offset
        );

        $stmt->execute();

        return $stmt->get_result();

    } finally {

        $stmt->close();

    }
}


// CONTAR NOVEDADES ACTIVAS

function contarNovedadesActivas($conexion)
{
    $consulta = "SELECT COUNT(*) AS total
                 FROM novedades
                 WHERE activoNovedad = 1";

    $resultado = $conexion->query($consulta);

    $total = (int) $resultado
        ->fetch_assoc()["total"];

    $resultado->free();

    return $total;
}


// OBTENER NOVEDADES ACTIVAS PAGINADAS

function obtenerNovedadesActivasPaginadas(
    $conexion,
    $limite,
    $offset
)
{
    $consulta = "SELECT *
                 FROM novedades
                 WHERE activoNovedad = 1
                 ORDER BY codNovedad
                 LIMIT ? OFFSET ?";

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param(
            "ii",
            $limite,
            $offset
        );

        $stmt->execute();

        return $stmt->get_result();

    } finally {

        $stmt->close();

    }
}