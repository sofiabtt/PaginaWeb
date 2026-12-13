<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";

// VERIFICAR NOMBRE DUPLICADO

function existeNombreAerolinea(
    $conexion,
    $nombre,
    $codAerolinea = 0
)
{
    $consulta = "SELECT codAerolinea
                 FROM aerolineas
                 WHERE nombreAerolinea = ?
                 AND codAerolinea <> ?
                 LIMIT 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "si",
        $nombre,
        $codAerolinea
    );

    $stmt->execute();

    $existe = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $existe;
}


// VERIFICAR CÓDIGO IATA DUPLICADO

function existeIataAerolinea(
    $conexion,
    $iata,
    $codAerolinea = 0
)
{
    $consulta = "SELECT codAerolinea
                 FROM aerolineas
                 WHERE codigoIATA = ?
                 AND codAerolinea <> ?
                 LIMIT 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "si",
        $iata,
        $codAerolinea
    );

    $stmt->execute();

    $existe = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $existe;
}


// BUSCAR AEROLÍNEA POR NOMBRE Y CÓDIGO IATA

function buscarAerolineaPorNombreIata(
    $conexion,
    $nombre,
    $iata
)
{
    $consulta = "SELECT *
                 FROM aerolineas
                 WHERE nombreAerolinea = ?
                 AND codigoIATA = ?
                 LIMIT 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param("ss", $nombre, $iata);

    $stmt->execute();

    $aerolinea = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $aerolinea;
}


// CREAR AEROLÍNEA

function crearAerolinea(
    $conexion,
    $nombre,
    $iata,
    $descripcion,
    $pais
)
{
    exigirPostCsrf();

    $consulta = "INSERT INTO aerolineas
                 (
                     nombreAerolinea,
                     codigoIATA,
                     descripcionAerolinea,
                     codPais
                 )
                 VALUES (?, ?, ?, ?)";

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param(
            "sssi",
            $nombre,
            $iata,
            $descripcion,
            $pais
        );

        return $stmt->execute();

    } finally {

        $stmt->close();

    }
}


// OBTENER AEROLÍNEAS ACTIVAS

function obtenerAerolineasActivas($conexion)
{
    $consulta = "SELECT aerolineas.*,
                        paises.nombrePais
                 FROM aerolineas
                 INNER JOIN paises
                    ON aerolineas.codPais = paises.codPais
                 WHERE aerolineas.activoAerolinea = 1
                 ORDER BY aerolineas.codAerolinea";

    return $conexion->query($consulta);
}



// OBTENER AEROLÍNEAS INACTIVAS

function obtenerAerolineasInactivas($conexion)
{
    $consulta = "SELECT aerolineas.*,
                        paises.nombrePais
                 FROM aerolineas
                 INNER JOIN paises
                    ON aerolineas.codPais = paises.codPais
                 WHERE aerolineas.activoAerolinea = 0
                 ORDER BY aerolineas.fechaEliminacion DESC";

    return $conexion->query($consulta);
}


// OBTENER UNA AEROLÍNEA

function obtenerAerolinea($conexion, $codAerolinea)
{
    $consulta = "SELECT aerolineas.*,
                        paises.nombrePais
                 FROM aerolineas
                 INNER JOIN paises
                    ON aerolineas.codPais = paises.codPais
                 WHERE aerolineas.codAerolinea = ?";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "i",
        $codAerolinea
    );

    $stmt->execute();

    $resultado = $stmt->get_result();

    return $resultado->fetch_assoc();
}


// MODIFICAR UNA AEROLÍNEA

function modificarAerolinea(
    $conexion,
    $codAerolinea,
    $nombre,
    $codigoIATA,
    $descripcion,
    $codPais
)
{
    exigirPostCsrf();

    $consulta = "UPDATE aerolineas
                 SET nombreAerolinea = ?,
                     codigoIATA = ?,
                     descripcionAerolinea = ?,
                     codPais = ?
                 WHERE codAerolinea = ?
                 AND activoAerolinea = 1";

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param(
            "sssii",
            $nombre,
            $codigoIATA,
            $descripcion,
            $codPais,
            $codAerolinea
        );

        if (!$stmt->execute()) {

            return false;

        }

        if ($stmt->affected_rows === 1) {

            return true;

        }

        // PERMITIR GUARDAR SIN MODIFICAR LOS DATOS

        $aerolinea = obtenerAerolinea(
            $conexion,
            $codAerolinea
        );

        return $aerolinea
            && (int) $aerolinea["activoAerolinea"] === 1;

    } finally {

        $stmt->close();

    }
}

// VERIFICAR SI LA AEROLÍNEA TIENE RESERVAS FUTURAS VIGENTES

function aerolineaTieneReservasVigentes(
    $conexion,
    $codAerolinea,
    $bloquear = false
)
{
    $consulta = "SELECT r.codReserva
                 FROM reservas r
                 INNER JOIN vuelos v
                    ON r.codVuelo = v.codVuelo
                 WHERE v.codAerolinea = ?
                 AND TIMESTAMP(
                     v.fechaSalidaVuelo,
                     v.horaSalidaVuelo
                 ) > NOW()
                 AND (
                     r.estadoReserva = 'confirmada'
                     OR (
                         r.estadoReserva = 'pendiente de pago'
                         AND r.fechaReserva >
                             DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                     )
                 )
                 LIMIT 1";

    if ($bloquear) {

        $consulta .= " FOR UPDATE";

    }

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param("i", $codAerolinea);

        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;

    } finally {

        $stmt->close();

    }
}


// BAJA LÓGICA DE UNA AEROLÍNEA

function eliminarAerolinea($conexion, $codAerolinea)
{
    exigirPostCsrf();

    $conexion->begin_transaction();

    try {

        // BLOQUEAR LA AEROLÍNEA

        $stmt = $conexion->prepare(
            "SELECT codAerolinea
             FROM aerolineas
             WHERE codAerolinea = ?
               AND activoAerolinea = 1
             FOR UPDATE"
        );

        $stmt->bind_param("i", $codAerolinea);

        $stmt->execute();

        $aerolinea = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if (!$aerolinea) {

            $conexion->rollback();

            return false;

        }


        // VERIFICAR RESERVAS VIGENTES

        if (
            aerolineaTieneReservasVigentes(
                $conexion,
                $codAerolinea,
                true
            )
        ) {

            $conexion->rollback();

            return false;

        }


        // DAR DE BAJA LOS VUELOS ACTIVOS

        $stmt = $conexion->prepare(
            "UPDATE vuelos
             SET activoVuelo = 0,
                 fechaEliminacion = NOW()
             WHERE codAerolinea = ?
               AND activoVuelo = 1"
        );

        $stmt->bind_param("i", $codAerolinea);

        $stmt->execute();

        $stmt->close();


        // DAR DE BAJA LAS PROMOCIONES ACTIVAS

        $stmt = $conexion->prepare(
            "UPDATE promociones
             SET activoPromocion = 0,
                 fechaEliminacion = NOW()
             WHERE codAerolinea = ?
               AND activoPromocion = 1"
        );

        $stmt->bind_param("i", $codAerolinea);

        $stmt->execute();

        $stmt->close();


        // DAR DE BAJA LA AEROLÍNEA Y DESVINCULAR AL CEO

        $stmt = $conexion->prepare(
            "UPDATE aerolineas
             SET activoAerolinea = 0,
                 fechaEliminacion = NOW(),
                 codUsuario = NULL
             WHERE codAerolinea = ?
               AND activoAerolinea = 1"
        );

        $stmt->bind_param("i", $codAerolinea);

        $stmt->execute();

        $eliminada = $stmt->affected_rows === 1;

        $stmt->close();

        if (!$eliminada) {

            throw new RuntimeException(
                "No se pudo eliminar la aerolínea."
            );

        }


        $conexion->commit();

        return true;

    } catch (Throwable $e) {

        $conexion->rollback();

        error_log(
            "Error al eliminar aerolínea: "
            . $e->getMessage()
        );

        return false;

    }
}

// REACTIVAR UNA AEROLÍNEA

function reactivarAerolinea(
    $conexion,
    $codAerolinea,
    $nombre,
    $iata,
    $descripcion,
    $codPais
)
{
    exigirPostCsrf();

    $consulta = "UPDATE aerolineas
                 SET nombreAerolinea = ?,
                     codigoIATA = ?,
                     descripcionAerolinea = ?,
                     codPais = ?,
                     activoAerolinea = 1,
                     fechaEliminacion = NULL,
                     codUsuario = NULL
                 WHERE codAerolinea = ?
                   AND activoAerolinea = 0";

    $stmt = $conexion->prepare($consulta);

    try {

        $stmt->bind_param(
            "sssii",
            $nombre,
            $iata,
            $descripcion,
            $codPais,
            $codAerolinea
        );

        $stmt->execute();

        return $stmt->affected_rows === 1;

    } finally {

        $stmt->close();

    }
}

// OBTENER PAÍSES

function obtenerPaises($conexion)
{
    $consulta = "SELECT codPais, nombrePais
                 FROM paises
                 ORDER BY nombrePais";

    return $conexion->query($consulta);
}


// ASIGNAR CEO A UNA AEROLÍNEA


function asignarCeoAerolinea($conexion, $codUsuario, $codAerolinea)
{
    exigirPostCsrf();
    $consulta = "UPDATE aerolineas
                 SET codUsuario = ?
                 WHERE codAerolinea = ?
                 AND activoAerolinea = 1
                 AND codUsuario IS NULL";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "ii",
        $codUsuario,
        $codAerolinea
    );

    $resultado = $stmt->execute()
        && $stmt->affected_rows === 1;

    $stmt->close();

    return $resultado;
}


// CANTIDAD DE AEROLÍNEAS ACTIVAS

function cantidadAerolineasActivas($conexion)
{
    $consulta = "SELECT COUNT(*) AS cantidad
                 FROM aerolineas
                 WHERE activoAerolinea = 1";

    $resultado = $conexion->query($consulta);

    return $resultado->fetch_assoc()["cantidad"];
}

// OBTENER AEROLÍNEA ACTIVA DE UN CEO

function obtenerAerolineaPorCeo($conexion, $codUsuario)
{
    $consulta = "SELECT codAerolinea,
                        nombreAerolinea
                 FROM aerolineas
                 WHERE codUsuario = ?
                 AND activoAerolinea = 1";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "i",
        $codUsuario
    );

    $stmt->execute();

    $aerolinea = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $aerolinea;
}

// OBTENER AEROLÍNEAS ACTIVAS PAGINADAS

function obtenerAerolineasActivasPaginadas($conexion, $limite, $offset)
{
    $consulta = "SELECT aerolineas.*,
                        paises.nombrePais
                 FROM aerolineas
                 INNER JOIN paises
                    ON aerolineas.codPais = paises.codPais
                 WHERE aerolineas.activoAerolinea = 1
                 ORDER BY aerolineas.codAerolinea
                 LIMIT ? OFFSET ?";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param("ii", $limite, $offset);

    $stmt->execute();

    return $stmt->get_result();
}


// CONTAR AEROLÍNEAS ACTIVAS

function contarAerolineasActivas($conexion)
{
    $consulta = "SELECT COUNT(*) AS total
                 FROM aerolineas
                 WHERE activoAerolinea = 1";

    $resultado = $conexion->query($consulta);

    return (int) $resultado->fetch_assoc()["total"];
}

// OBTENER AEROLÍNEAS ACTIVAS SIN CEO

function obtenerAerolineasSinCeo($conexion)
{
    $consulta = "SELECT aerolineas.*,
                        paises.nombrePais
                 FROM aerolineas
                 INNER JOIN paises
                    ON aerolineas.codPais = paises.codPais
                 WHERE aerolineas.activoAerolinea = 1
                 AND aerolineas.codUsuario IS NULL
                 ORDER BY aerolineas.nombreAerolinea";

    return $conexion->query($consulta);
}


// VERIFICAR SI UNA AEROLÍNEA ESTÁ DISPONIBLE PARA ASIGNAR CEO

function aerolineaDisponibleParaCeo($conexion, $codAerolinea)
{
    $consulta = "SELECT codAerolinea
                 FROM aerolineas
                 WHERE codAerolinea = ?
                 AND activoAerolinea = 1
                 AND codUsuario IS NULL";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param("i", $codAerolinea);

    $stmt->execute();

    $resultado = $stmt->get_result();

    $disponible = $resultado->num_rows > 0;

    $stmt->close();

    return $disponible;
}