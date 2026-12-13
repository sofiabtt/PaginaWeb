<?php

require_once __DIR__ . "/controlEnvios.php";
require_once __DIR__ . "/conexionBD.php";


// REGISTRAR ACTIVIDAD

function registrarActividad(
    $conexion,
    $usuarioActividad,
    $accionActividad
) {
    exigirPostCsrf();

    $usuarioActividad = mb_substr(
        trim($usuarioActividad),
        0,
        100,
        'UTF-8'
    );

    $accionActividad = trim($accionActividad);

    if (mb_strlen($accionActividad, 'UTF-8') > 200) {

        $accionActividad = mb_substr(
            $accionActividad,
            0,
            199,
            'UTF-8'
        ) . '…';

    }

    if ($usuarioActividad === '' || $accionActividad === '') {
        return false;
    }

    $consulta = "
        INSERT INTO actividad
        (
            usuarioActividad,
            accionActividad
        )
        VALUES (?, ?)
    ";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "ss",
        $usuarioActividad,
        $accionActividad
    );

    try {

        return $stmt->execute();

    } finally {

        $stmt->close();

    }
}


// OBTENER ACTIVIDADES DE LOS ÚLTIMOS 5 DÍAS

function obtenerActividadesRecientes($conexion)
{
    $consulta = "
        SELECT *

        FROM actividad

        WHERE fechaActividad >= NOW() - INTERVAL 5 DAY

        ORDER BY
            fechaActividad DESC,
            codActividad DESC
    ";

    return $conexion->query($consulta);
}


// CONTAR ACTIVIDADES DEL HISTORIAL

function cantidadActividadesHistorial(
    $conexion,
    $busqueda = "",
    $fechaDesde = "",
    $fechaHasta = ""
) {
    $consulta = "
        SELECT COUNT(*) AS total

        FROM actividad

        WHERE
            (? = '' OR usuarioActividad LIKE CONCAT('%', ?, '%'))

        AND
            (? = '' OR fechaActividad >= ?)

        AND
            (? = '' OR fechaActividad < DATE_ADD(?, INTERVAL 1 DAY))
    ";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "ssssss",
        $busqueda,
        $busqueda,
        $fechaDesde,
        $fechaDesde,
        $fechaHasta,
        $fechaHasta
    );

    try {

        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_assoc();

        return (int) $resultado["total"];

    } finally {

        $stmt->close();

    }
}


// OBTENER ACTIVIDADES DEL HISTORIAL CON PAGINACIÓN

function obtenerHistorialActividades(
    $conexion,
    $limite,
    $inicio,
    $busqueda = "",
    $fechaDesde = "",
    $fechaHasta = ""
) {
    $consulta = "
        SELECT *

        FROM actividad

        WHERE
            (? = '' OR usuarioActividad LIKE CONCAT('%', ?, '%'))

        AND
            (? = '' OR fechaActividad >= ?)

        AND
            (? = '' OR fechaActividad < DATE_ADD(?, INTERVAL 1 DAY))

        ORDER BY
            fechaActividad DESC,
            codActividad DESC

        LIMIT ? OFFSET ?
    ";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "ssssssii",
        $busqueda,
        $busqueda,
        $fechaDesde,
        $fechaDesde,
        $fechaHasta,
        $fechaHasta,
        $limite,
        $inicio
    );

    try {

        $stmt->execute();

        return $stmt->get_result();

    } finally {

        $stmt->close();

    }
}