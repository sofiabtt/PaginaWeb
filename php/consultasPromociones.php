<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";


// OBTENER PROMOCIONES ACTIVAS

function obtenerPromocionesActivas($conexion)
{
    $consulta = "SELECT
                        p.codPromocion,
                        p.descripcionPromocion,
                        p.descuentoPromocion,
                        p.estadoPromocion,
                        a.nombreAerolinea,
                        u.nombreUsuario AS nombreCeo

                 FROM promociones p

                 INNER JOIN aerolineas a
                    ON p.codAerolinea = a.codAerolinea

                 LEFT JOIN usuarios u
                    ON a.codUsuario = u.codUsuario

                 WHERE p.activoPromocion = 1
                    AND a.activoAerolinea = 1

                 ORDER BY
                    CASE
                        WHEN p.estadoPromocion = 'Pendiente' THEN 0
                        ELSE 1
                    END,
                    p.codPromocion DESC";

    return $conexion->query($consulta);
}


// OBTENER PROMOCIONES DE UNA AEROLÍNEA

function obtenerPromocionesPorAerolinea($conexion, $codAerolinea)
{
    $consulta = $conexion->prepare("
        SELECT
            codPromocion,
            descripcionPromocion,
            descuentoPromocion,
            estadoPromocion

        FROM promociones

        WHERE codAerolinea = ?
          AND activoPromocion = 1

        ORDER BY codPromocion DESC
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    $consulta->execute();

    return $consulta->get_result();
}


// OBTENER UNA PROMOCIÓN DE UNA AEROLÍNEA

function obtenerPromocion($conexion, $codPromocion, $codAerolinea)
{
    $consulta = $conexion->prepare("
        SELECT
            codPromocion,
            descripcionPromocion,
            descuentoPromocion,
            estadoPromocion

        FROM promociones

        WHERE codPromocion = ?
          AND codAerolinea = ?
          AND activoPromocion = 1
    ");

    $consulta->bind_param(
        "ii",
        $codPromocion,
        $codAerolinea
    );

    $consulta->execute();

    $resultado = $consulta->get_result();

    return $resultado->fetch_assoc();
}


// CREAR PROMOCIÓN

function crearPromocion($conexion, $descripcion, $descuento, $codAerolinea)
{
    exigirPostCsrf();
    $estadoPromocion = "Pendiente";
    $activoPromocion = 1;

    $consulta = $conexion->prepare("
        INSERT INTO promociones
        (
            descripcionPromocion,
            descuentoPromocion,
            codAerolinea,
            estadoPromocion,
            activoPromocion
        )

        VALUES (?, ?, ?, ?, ?)
    ");

    $consulta->bind_param(
        "sdisi",
        $descripcion,
        $descuento,
        $codAerolinea,
        $estadoPromocion,
        $activoPromocion
    );

    return $consulta->execute();
}


// MODIFICAR PROMOCIÓN

function modificarPromocion(
    $conexion,
    $codPromocion,
    $codAerolinea,
    $descripcion,
    $descuento
)
{
    exigirPostCsrf();
    $consulta = $conexion->prepare("
        UPDATE promociones

        SET
            descripcionPromocion = ?,
            descuentoPromocion = ?,
            estadoPromocion = 'Pendiente'

        WHERE codPromocion = ?
          AND codAerolinea = ?
          AND activoPromocion = 1
    ");

    $consulta->bind_param(
        "sdii",
        $descripcion,
        $descuento,
        $codPromocion,
        $codAerolinea
    );

    return $consulta->execute();
}


// BAJA LÓGICA DE PROMOCIÓN

function eliminarPromocion($conexion, $codPromocion, $codAerolinea)
{
    exigirPostCsrf();
    $consulta = $conexion->prepare("
        UPDATE promociones

        SET
            activoPromocion = 0,
            fechaEliminacionPromocion = NOW()

        WHERE codPromocion = ?
          AND codAerolinea = ?
          AND activoPromocion = 1
    ");

    $consulta->bind_param(
        "ii",
        $codPromocion,
        $codAerolinea
    );

    return $consulta->execute();
}


// APROBAR O RECHAZAR UNA PROMOCIÓN

function cambiarEstadoPromocion($conexion, $codPromocion, $nuevoEstado)
{
    exigirPostCsrf();

    if (!in_array($nuevoEstado, ['Aprobada', 'Rechazada'], true)) {

        return false;

    }

    $consulta = "UPDATE promociones p

                 INNER JOIN aerolineas a
                    ON p.codAerolinea = a.codAerolinea

                 SET p.estadoPromocion = ?

                 WHERE p.codPromocion = ?
                   AND p.activoPromocion = 1
                   AND a.activoAerolinea = 1
                   AND p.estadoPromocion = 'Pendiente'
                   AND (
                       ? = 'Rechazada'
                       OR p.descuentoPromocion BETWEEN 1 AND 100
                   )";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "sis",
        $nuevoEstado,
        $codPromocion,
        $nuevoEstado
    );

    try {

        return $stmt->execute()
            && $stmt->affected_rows === 1;

    } finally {

        $stmt->close();

    }
}


// CANTIDAD DE PROMOCIONES PENDIENTES

function cantidadPromocionesPendientes($conexion)
{
    $consulta = "SELECT COUNT(*) AS cantidad

                 FROM promociones p

                 INNER JOIN aerolineas a
                    ON p.codAerolinea = a.codAerolinea

                 WHERE p.estadoPromocion = 'Pendiente'
                   AND p.activoPromocion = 1
                   AND a.activoAerolinea = 1";

    $resultado = $conexion->query($consulta);

    return (int) $resultado->fetch_assoc()["cantidad"];
}


// CANTIDAD DE PROMOCIONES DE UNA AEROLÍNEA

function cantidadPromocionesPorAerolinea(
    $conexion,
    $codAerolinea
)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS cantidad

        FROM promociones p

        INNER JOIN aerolineas a
            ON p.codAerolinea = a.codAerolinea

        WHERE p.codAerolinea = ?
          AND p.activoPromocion = 1
          AND a.activoAerolinea = 1
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    try {

        $consulta->execute();

        $resultado = $consulta->get_result();

        return (int) $resultado->fetch_assoc()["cantidad"];

    } finally {

        $consulta->close();

    }
}


// CANTIDAD DE PROMOCIONES PENDIENTES DE UNA AEROLÍNEA

function cantidadPromocionesPendientesPorAerolinea(
    $conexion,
    $codAerolinea
)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS cantidad

        FROM promociones p

        INNER JOIN aerolineas a
            ON p.codAerolinea = a.codAerolinea

        WHERE p.codAerolinea = ?
          AND p.estadoPromocion = 'Pendiente'
          AND p.activoPromocion = 1
          AND a.activoAerolinea = 1
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    try {

        $consulta->execute();

        $resultado = $consulta->get_result();

        return (int) $resultado->fetch_assoc()["cantidad"];

    } finally {

        $consulta->close();

    }
}

// OBTENER EL MAYOR DESCUENTO APROBADO DE UNA AEROLÍNEA

function obtenerDescuentoAprobado($conexion, $codAerolinea)
{
    $consulta = $conexion->prepare("
        SELECT COALESCE(MAX(descuentoPromocion), 0) AS descuento

        FROM promociones

        WHERE codAerolinea = ?
          AND estadoPromocion = 'Aprobada'
          AND activoPromocion = 1
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    $consulta->execute();

    $resultado = $consulta->get_result();

    $fila = $resultado->fetch_assoc();

    return (float) $fila["descuento"];
}

// Mismo redondeo por pasajero para el detalle, el resumen y el importe persistido.
function calcularImporteReserva($precioVuelo, $descuento, int $cantidadPasajeros = 1): float
{
    $precio = (float) $precioVuelo;
    $porcentaje = (float) $descuento;
    if (!is_finite($precio) || $precio <= 0 || !is_finite($porcentaje)
        || $porcentaje < 0 || $porcentaje > 100
        || $cantidadPasajeros < 1 || $cantidadPasajeros > 10) {
        throw new RuntimeException('El precio o el descuento del vuelo no es válido.');
    }
    $precioPorPasajero = round($precio * (1 - $porcentaje / 100), 2);
    return round($precioPorPasajero * $cantidadPasajeros, 2);
}
