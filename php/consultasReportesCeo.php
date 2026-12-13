<?php

require_once __DIR__ . "/conexionBD.php";


// FILTROS DE RESERVAS

function filtrosReporteCeo(
    $codAerolinea,
    $desde,
    $hasta,
    $estado
)
{
    $where = " WHERE v.codAerolinea = ? ";
    $tipos = "i";
    $params = [$codAerolinea];

    if ($desde !== "") {

        $where .= " AND r.fechaReserva >= ? ";
        $tipos .= "s";
        $params[] = $desde . " 00:00:00";

    }

    if ($hasta !== "") {

        $where .= " AND DATE(r.fechaReserva) <= ? ";
        $tipos .= "s";
        $params[] = $hasta;

    }

    if ($estado !== "") {

        $where .= " AND r.estadoReserva = ? ";
        $tipos .= "s";
        $params[] = $estado;

    }

    return [$where, $tipos, $params];
}


// RESUMEN GENERAL DE RESERVAS

function obtenerResumenReservasAerolinea(
    $conexion,
    $codAerolinea,
    $desde = "",
    $hasta = "",
    $estado = ""
)
{
    [$where, $tipos, $params] = filtrosReporteCeo(
        $codAerolinea,
        $desde,
        $hasta,
        $estado
    );

    $stmt = $conexion->prepare("
        SELECT
            COUNT(r.codReserva) AS totalReservas,

            COALESCE(SUM(
                CASE
                    WHEN r.estadoReserva = 'confirmada'
                    THEN 1
                    ELSE 0
                END
            ), 0) AS confirmadas,

            COALESCE(SUM(
                CASE
                    WHEN r.estadoReserva = 'confirmada'
                    THEN r.cantidadPasajerosReserva
                    ELSE 0
                END
            ), 0) AS pasajeros,

            COALESCE(SUM(
                CASE
                    WHEN r.estadoReserva = 'confirmada'
                    THEN r.precioFinalReserva
                    ELSE 0
                END
            ), 0) AS ingresos

        FROM reservas r

        INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo

        $where
    ");

    $stmt->bind_param($tipos, ...$params);

    try {

        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();

    } finally {

        $stmt->close();

    }
}


// DETALLE DE RESERVAS

function obtenerReservasAerolinea(
    $conexion,
    $codAerolinea,
    $desde = "",
    $hasta = "",
    $estado = "",
    $limite = null,
    $offset = 0
)
{
    [$where, $tipos, $params] = filtrosReporteCeo(
        $codAerolinea,
        $desde,
        $hasta,
        $estado
    );

    $sql = "
        SELECT
            r.codReserva,
            r.fechaReserva,
            r.estadoReserva,
            r.cantidadPasajerosReserva,
            r.precioFinalReserva,
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo

        FROM reservas r

        INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo

        $where

        ORDER BY
            r.fechaReserva DESC,
            r.codReserva DESC
    ";

    if ($limite !== null) {

        $sql .= " LIMIT ? OFFSET ? ";

        $tipos .= "ii";

        $params[] = $limite;
        $params[] = $offset;

    }

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param($tipos, ...$params);

    try {

        $stmt->execute();

        return $stmt->get_result();

    } finally {

        $stmt->close();

    }
}


// CONTAR VUELOS CON VENTAS CONFIRMADAS

function contarVentasPorVuelo(
    $conexion,
    $codAerolinea,
    $desde = "",
    $hasta = ""
)
{
    [$where, $tipos, $params] = filtrosReporteCeo(
        $codAerolinea,
        $desde,
        $hasta,
        "confirmada"
    );

    $stmt = $conexion->prepare("
        SELECT COUNT(DISTINCT v.codVuelo) AS total

        FROM reservas r

        INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo

        $where
    ");

    $stmt->bind_param($tipos, ...$params);

    try {

        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_assoc();

        return (int) $resultado["total"];

    } finally {

        $stmt->close();

    }
}


// VENTAS CONFIRMADAS AGRUPADAS POR VUELO

function obtenerVentasPorVuelo(
    $conexion,
    $codAerolinea,
    $desde = "",
    $hasta = "",
    $limite = null,
    $offset = 0
)
{
    [$where, $tipos, $params] = filtrosReporteCeo(
        $codAerolinea,
        $desde,
        $hasta,
        "confirmada"
    );

    $sql = "
        SELECT
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,

            COUNT(r.codReserva) AS reservas,

            SUM(r.cantidadPasajerosReserva) AS pasajeros,

            SUM(r.precioFinalReserva) AS ingresos

        FROM reservas r

        INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo

        $where

        GROUP BY
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo

        ORDER BY
            ingresos DESC,
            v.codVuelo DESC
    ";

    if ($limite !== null) {

        $sql .= " LIMIT ? OFFSET ? ";

        $tipos .= "ii";

        $params[] = $limite;
        $params[] = $offset;

    }

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param($tipos, ...$params);

    try {

        $stmt->execute();

        return $stmt->get_result();

    } finally {

        $stmt->close();

    }
}


// FILTROS DE OCUPACIÓN

function filtrosOcupacionCeo(
    $codAerolinea,
    $desde,
    $hasta
)
{
    $where = " WHERE v.codAerolinea = ? ";

    $tipos = "i";

    $params = [$codAerolinea];

    if ($desde !== "") {

        $where .= " AND v.fechaSalidaVuelo >= ? ";

        $tipos .= "s";

        $params[] = $desde;

    }

    if ($hasta !== "") {

        $where .= " AND v.fechaSalidaVuelo <= ? ";

        $tipos .= "s";

        $params[] = $hasta;

    }

    return [$where, $tipos, $params];
}


// CONSULTA BASE DE OCUPACIÓN

function consultaBaseOcupacionCeo($where)
{
    return "
        SELECT
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.asientosDisponibles,

            COALESCE(SUM(
                CASE
                    WHEN r.estadoReserva = 'confirmada'
                    THEN r.cantidadPasajerosReserva
                    ELSE 0
                END
            ), 0) AS confirmados,

            COALESCE(SUM(
                CASE
                    WHEN r.estadoReserva = 'pendiente de pago'
                    THEN r.cantidadPasajerosReserva
                    ELSE 0
                END
            ), 0) AS pendientes

        FROM vuelos v

        LEFT JOIN reservas r
            ON r.codVuelo = v.codVuelo

        $where

        GROUP BY
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.asientosDisponibles
    ";
}


// RESUMEN GENERAL DE OCUPACIÓN

function obtenerResumenOcupacionAerolinea(
    $conexion,
    $codAerolinea,
    $desde = "",
    $hasta = ""
)
{
    [$where, $tipos, $params] = filtrosOcupacionCeo(
        $codAerolinea,
        $desde,
        $hasta
    );

    $consultaBase = consultaBaseOcupacionCeo($where);

    $stmt = $conexion->prepare("
        SELECT
            COUNT(*) AS totalVuelos,

            COALESCE(SUM(confirmados), 0)
                AS confirmados,

            COALESCE(SUM(pendientes), 0)
                AS pendientes,

            COALESCE(SUM(asientosDisponibles), 0)
                AS disponibles

        FROM ($consultaBase) AS ocupacion
    ");

    $stmt->bind_param($tipos, ...$params);

    try {

        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();

    } finally {

        $stmt->close();

    }
}


// DETALLE DE OCUPACIÓN POR VUELO

function obtenerOcupacionVuelosAerolinea(
    $conexion,
    $codAerolinea,
    $desde = "",
    $hasta = "",
    $limite = null,
    $offset = 0
)
{
    [$where, $tipos, $params] = filtrosOcupacionCeo(
        $codAerolinea,
        $desde,
        $hasta
    );

    $sql = consultaBaseOcupacionCeo($where);

    $sql .= "
        ORDER BY
            v.fechaSalidaVuelo DESC,
            v.horaSalidaVuelo DESC,
            v.codVuelo DESC
    ";

    if ($limite !== null) {

        $sql .= " LIMIT ? OFFSET ? ";

        $tipos .= "ii";

        $params[] = $limite;
        $params[] = $offset;

    }

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param($tipos, ...$params);

    try {

        $stmt->execute();

        return $stmt->get_result();

    } finally {

        $stmt->close();

    }
}