<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";


// REGISTRAR ACTIVIDAD

function registrarActividad($conexion, $usuarioActividad, $accionActividad)
{
    exigirPostCsrf();
    // El evento puede incluir textos de hasta 200 caracteres más el verbo.
    $usuarioActividad = mb_substr($usuarioActividad, 0, 100);
    $accionActividad = mb_strimwidth($accionActividad, 0, 200, '…', 'UTF-8');
    $consulta = "INSERT INTO actividad
                 (usuarioActividad, accionActividad)
                 VALUES (?, ?)";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "ss",
        $usuarioActividad,
        $accionActividad
    );

    return $stmt->execute();
}


// OBTENER ACTIVIDADES DE LOS ÚLTIMOS 5 DÍAS

function obtenerActividadesRecientes($conexion)
{
    $consulta = "SELECT *
                 FROM actividad
                 WHERE fechaActividad >= NOW() - INTERVAL 5 DAY
                 ORDER BY fechaActividad DESC";

    return $conexion->query($consulta);
}

// CONTAR ACTIVIDADES DEL HISTORIAL

function cantidadActividadesHistorial($conexion, $busqueda = "", $fechaDesde = "", $fechaHasta = "")
{
    $consulta = "SELECT COUNT(*) AS total
                 FROM actividad
                 WHERE (? = '' OR usuarioActividad LIKE CONCAT('%', ?, '%'))
                 AND (? = '' OR fechaActividad >= ?)
                 AND (? = '' OR fechaActividad < DATE_ADD(?, INTERVAL 1 DAY))";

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

    $stmt->execute();

    $resultado = $stmt->get_result()->fetch_assoc();

    return (int) $resultado["total"];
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
    $consulta = "SELECT *
                 FROM actividad
                 WHERE (? = '' OR usuarioActividad LIKE CONCAT('%', ?, '%'))
                 AND (? = '' OR fechaActividad >= ?)
                 AND (? = '' OR fechaActividad < DATE_ADD(?, INTERVAL 1 DAY))
                 ORDER BY fechaActividad DESC
                 LIMIT ? OFFSET ?";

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

    $stmt->execute();

    return $stmt->get_result();
}