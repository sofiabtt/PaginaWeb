<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";


// CREAR VUELO

function crearVuelo(
    $conexion,
    $codAerolinea,
    $origen,
    $destino,
    $fecha,
    $hora,
    $precio,
    $asientos
)
{
    exigirPostCsrf();

    $consulta = $conexion->prepare("
        INSERT INTO vuelos
        (
            codAerolinea,
            origenVuelo,
            destinoVuelo,
            fechaSalidaVuelo,
            horaSalidaVuelo,
            precioVuelo,
            asientosDisponibles
        )

        SELECT
            a.codAerolinea,
            ?, ?, ?, ?, ?, ?

        FROM aerolineas a

        WHERE a.codAerolinea = ?
          AND a.activoAerolinea = 1
          AND TIMESTAMP(?, ?) > NOW()
    ");

    $consulta->bind_param(
        "ssssdiiss",
        $origen,
        $destino,
        $fecha,
        $hora,
        $precio,
        $asientos,
        $codAerolinea,
        $fecha,
        $hora
    );

    try {

        return $consulta->execute()
            && $consulta->affected_rows === 1;

    } finally {

        $consulta->close();

    }
}

// OBTENER VUELOS DE UNA AEROLÍNEA

function obtenerVuelosPorAerolinea($conexion,$codAerolinea)
{
    $consulta = $conexion->prepare("
        SELECT *
        FROM vuelos
        WHERE codAerolinea = ?
          AND activoVuelo = 1
        ORDER BY
            fechaSalidaVuelo ASC,
            horaSalidaVuelo ASC
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    $consulta->execute();

    return $consulta->get_result();
}


// OBTENER VUELOS DADOS DE BAJA

function obtenerVuelosInactivos($conexion,$codAerolinea)
{
    $consulta = $conexion->prepare("
        SELECT *
        FROM vuelos
        WHERE activoVuelo = 0
          AND codAerolinea = ?
        ORDER BY fechaEliminacion DESC
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    $consulta->execute();

    return $consulta->get_result();
}


// OBTENER UN VUELO

function obtenerVuelo($conexion, $codVuelo, $codAerolinea)
{
    $estadoVuelo = expresionEstadoVuelo();

    $consulta = $conexion->prepare("
        SELECT
            v.codVuelo,
            v.codAerolinea,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.precioVuelo,
            v.asientosDisponibles,
            v.activoVuelo,
            v.fechaEliminacion,
            $estadoVuelo AS estadoVuelo

        FROM vuelos v

        INNER JOIN aerolineas a
            ON v.codAerolinea = a.codAerolinea

        WHERE v.codVuelo = ?
          AND v.codAerolinea = ?

        LIMIT 1
    ");

    $consulta->bind_param(
        "ii",
        $codVuelo,
        $codAerolinea
    );

    try {

        $consulta->execute();

        return $consulta->get_result()->fetch_assoc();

    } finally {

        $consulta->close();

    }
}


// MODIFICAR VUELO

function modificarVuelo(
    $conexion,
    $codVuelo,
    $codAerolinea,
    $origen,
    $destino,
    $fecha,
    $hora,
    $precio,
    $asientos
)
{
    exigirPostCsrf();

    $conexion->begin_transaction();

    try {

        // BLOQUEAR EL VUELO DURANTE LA OPERACIÓN

        $consulta = $conexion->prepare("
            SELECT v.codVuelo

            FROM vuelos v

            INNER JOIN aerolineas a
                ON v.codAerolinea = a.codAerolinea

            WHERE v.codVuelo = ?
              AND v.codAerolinea = ?
              AND v.activoVuelo = 1
              AND a.activoAerolinea = 1
              AND TIMESTAMP(
                  v.fechaSalidaVuelo,
                  v.horaSalidaVuelo
              ) > NOW()

            FOR UPDATE
        ");

        $consulta->bind_param(
            "ii",
            $codVuelo,
            $codAerolinea
        );

        try {

            $consulta->execute();

            $vuelo = $consulta->get_result()->fetch_assoc();

        } finally {

            $consulta->close();

        }

        if (!$vuelo) {

            $conexion->rollback();

            return false;

        }


        // COMPROBAR RESERVAS

        if (vueloTieneReservasVigentes($conexion, $codVuelo)) {

            $conexion->rollback();

            return false;

        }


        // MODIFICAR VUELO

        $consulta = $conexion->prepare("
            UPDATE vuelos

            SET
                origenVuelo = ?,
                destinoVuelo = ?,
                fechaSalidaVuelo = ?,
                horaSalidaVuelo = ?,
                precioVuelo = ?,
                asientosDisponibles = ?

            WHERE codVuelo = ?
              AND codAerolinea = ?
              AND activoVuelo = 1
              AND TIMESTAMP(
                  fechaSalidaVuelo,
                  horaSalidaVuelo
              ) > NOW()
              AND TIMESTAMP(?, ?) > NOW()
        ");

        $consulta->bind_param(
            "ssssdiiiss",
            $origen,
            $destino,
            $fecha,
            $hora,
            $precio,
            $asientos,
            $codVuelo,
            $codAerolinea,
            $fecha,
            $hora
        );

        try {

            $modificado = $consulta->execute();

        } finally {

            $consulta->close();

        }

        if (!$modificado) {

            $conexion->rollback();

            return false;

        }

        $conexion->commit();

        return true;

    } catch (Throwable $e) {

        $conexion->rollback();

        error_log($e->getMessage());

        return false;

    }
}


// BAJA LÓGICA

// BAJA LÓGICA DE UN VUELO

function eliminarVuelo($conexion, $codVuelo, $codAerolinea)
{
    exigirPostCsrf();

    $conexion->begin_transaction();

    try {

        // BLOQUEAR EL VUELO DURANTE LA OPERACIÓN

        $consulta = $conexion->prepare("
            SELECT v.codVuelo

            FROM vuelos v

            INNER JOIN aerolineas a
                ON v.codAerolinea = a.codAerolinea

            WHERE v.codVuelo = ?
              AND v.codAerolinea = ?
              AND v.activoVuelo = 1
              AND a.activoAerolinea = 1
              AND TIMESTAMP(
                  v.fechaSalidaVuelo,
                  v.horaSalidaVuelo
              ) > NOW()

            FOR UPDATE
        ");

        $consulta->bind_param(
            "ii",
            $codVuelo,
            $codAerolinea
        );

        try {

            $consulta->execute();

            $vuelo = $consulta->get_result()->fetch_assoc();

        } finally {

            $consulta->close();

        }


        // COMPROBAR QUE EL VUELO PUEDA ELIMINARSE

        if (
            !$vuelo
            || vueloTieneReservasVigentes($conexion, $codVuelo)
        ) {

            $conexion->rollback();

            return false;

        }


        // REALIZAR BAJA LÓGICA

        $consulta = $conexion->prepare("
            UPDATE vuelos

            SET
                activoVuelo = 0,
                fechaEliminacion = NOW()

            WHERE codVuelo = ?
              AND codAerolinea = ?
              AND activoVuelo = 1
              AND TIMESTAMP(
                  fechaSalidaVuelo,
                  horaSalidaVuelo
              ) > NOW()
        ");

        $consulta->bind_param(
            "ii",
            $codVuelo,
            $codAerolinea
        );

        try {

            $eliminado = $consulta->execute()
                && $consulta->affected_rows === 1;

        } finally {

            $consulta->close();

        }

        if (!$eliminado) {

            $conexion->rollback();

            return false;

        }

        $conexion->commit();

        return true;

    } catch (Throwable $e) {

        $conexion->rollback();

        error_log($e->getMessage());

        return false;

    }
}


// OBTENER AEROPUERTOS

function obtenerAeropuertos($conexion)
{
    $consulta = "
        SELECT
            a.codigoIATA,
            a.nombreAeropuerto,
            c.nombreCiudad,
            p.nombrePais

        FROM aeropuertos a

        INNER JOIN ciudades c
            ON a.codCiudad = c.codCiudad

        INNER JOIN paises p
            ON c.codPais = p.codPais

        ORDER BY
            p.nombrePais,
            c.nombreCiudad
    ";

    return $conexion->query($consulta);
}


// OBTENER CÓDIGO DEL VUELO

function obtenerCodVuelo()
{
    if (!isset($_GET["id"])) {

        echo "Vuelo no especificado.";
        exit();

    }

    return intval($_GET["id"]);
}


// CANTIDAD DE VUELOS DE UNA AEROLÍNEA

function cantidadVuelosPorAerolinea(
    $conexion,
    $codAerolinea
)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS cantidad

        FROM vuelos v

        INNER JOIN aerolineas a
            ON v.codAerolinea = a.codAerolinea

        WHERE v.codAerolinea = ?
          AND v.activoVuelo = 1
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


// OBTENER PRÓXIMOS VUELOS

function obtenerProximosVuelos(
    $conexion,
    $codAerolinea
)
{
    $consulta = $conexion->prepare("
        SELECT
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.asientosDisponibles

        FROM vuelos v

        INNER JOIN aerolineas a
            ON v.codAerolinea = a.codAerolinea

        WHERE v.codAerolinea = ?
          AND v.activoVuelo = 1
          AND a.activoAerolinea = 1

          AND TIMESTAMP(
              v.fechaSalidaVuelo,
              v.horaSalidaVuelo
          ) > NOW()

        ORDER BY
            v.fechaSalidaVuelo ASC,
            v.horaSalidaVuelo ASC,
            v.codVuelo ASC

        LIMIT 5
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    try {

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}


// FILTROS DE BÚSQUEDA DE VUELOS DISPONIBLES

function filtrosVuelosUsuario($origen, $destino, $fecha)
{
    $condiciones = [

        "v.activoVuelo = 1",

        "a.activoAerolinea = 1",

        "v.asientosDisponibles > 0",

        "TIMESTAMP(
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo
        ) > NOW()"

    ];

    $tipos = "";

    $valores = [];


    if ($origen !== "") {

        $condiciones[] = "v.origenVuelo LIKE ?";

        $tipos .= "s";

        $valores[] = "%" . $origen . "%";

    }


    if ($destino !== "") {

        $condiciones[] = "v.destinoVuelo LIKE ?";

        $tipos .= "s";

        $valores[] = "%" . $destino . "%";

    }


    if ($fecha !== "") {

        $condiciones[] = "v.fechaSalidaVuelo = ?";

        $tipos .= "s";

        $valores[] = $fecha;

    }


    return [

        "where" => implode(" AND ", $condiciones),

        "tipos" => $tipos,

        "valores" => $valores

    ];
}


// CONTAR VUELOS DISPONIBLES SEGÚN LOS FILTROS

function contarVuelosUsuario(
    $conexion,
    $origen,
    $destino,
    $fecha
)
{
    $filtros = filtrosVuelosUsuario(
        $origen,
        $destino,
        $fecha
    );

    $where = $filtros["where"];

    $tipos = $filtros["tipos"];

    $valores = $filtros["valores"];


    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS total

        FROM vuelos v

        INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea

        WHERE $where
    ");

    try {

        if ($tipos !== "") {

            $consulta->bind_param(
                $tipos,
                ...$valores
            );

        }

        $consulta->execute();

        $resultado = $consulta->get_result();

        return (int) $resultado->fetch_assoc()["total"];

    } finally {

        $consulta->close();

    }
}


// BUSCAR VUELOS DISPONIBLES PARA USUARIO

function buscarVuelosUsuario(
    $conexion,
    $origen,
    $destino,
    $fecha,
    $limite = null,
    $offset = 0
)
{
    $filtros = filtrosVuelosUsuario(
        $origen,
        $destino,
        $fecha
    );

    $where = $filtros["where"];

    $tipos = $filtros["tipos"];

    $valores = $filtros["valores"];


    $sql = "
        SELECT
            v.codVuelo,
            v.codAerolinea,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.precioVuelo,
            v.asientosDisponibles,
            a.nombreAerolinea,

            COALESCE(p.descuentoPromocion, 0)
                AS descuentoPromocion,

            ROUND(
                v.precioVuelo *
                (1 - COALESCE(p.descuentoPromocion, 0) / 100),
                2
            ) AS precioConDescuento

        FROM vuelos v

        INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea

        LEFT JOIN (

            SELECT
                codAerolinea,
                MAX(descuentoPromocion) AS descuentoPromocion

            FROM promociones

            WHERE estadoPromocion = 'Aprobada'
              AND activoPromocion = 1

            GROUP BY codAerolinea

        ) p ON p.codAerolinea = v.codAerolinea

        WHERE $where

        ORDER BY
            v.fechaSalidaVuelo ASC,
            v.horaSalidaVuelo ASC,
            v.codVuelo ASC
    ";


    if ($limite !== null) {

        $sql .= " LIMIT ? OFFSET ?";

        $tipos .= "ii";

        $valores[] = max(1, (int) $limite);

        $valores[] = max(0, (int) $offset);

    }


    $consulta = $conexion->prepare($sql);

    try {

        if ($tipos !== "") {

            $consulta->bind_param(
                $tipos,
                ...$valores
            );

        }

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}


// OBTENER DETALLE DE VUELO PARA USUARIO

function obtenerVueloUsuario($conexion, $codVuelo)
{
    $consulta = $conexion->prepare("
        SELECT
            v.*,
            a.nombreAerolinea,
            p.descripcionPromocion,

            COALESCE(p.descuentoPromocion, 0)
                AS descuentoPromocion,

            ROUND(
                v.precioVuelo *
                (1 - COALESCE(p.descuentoPromocion, 0) / 100),
                2
            ) AS precioConDescuento

        FROM vuelos v

        INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea

        LEFT JOIN promociones p
            ON p.codPromocion = (
                SELECT p2.codPromocion

                FROM promociones p2

                WHERE p2.codAerolinea = v.codAerolinea
                  AND p2.estadoPromocion = 'Aprobada'
                  AND p2.activoPromocion = 1

                ORDER BY
                    p2.descuentoPromocion DESC,
                    p2.codPromocion DESC

                LIMIT 1
            )

        WHERE v.codVuelo = ?
          AND v.activoVuelo = 1
          AND a.activoAerolinea = 1
          AND v.asientosDisponibles > 0
          AND TIMESTAMP(v.fechaSalidaVuelo, v.horaSalidaVuelo) > NOW()

        LIMIT 1
    ");

    $consulta->bind_param(
        "i",
        $codVuelo
    );

    try {

        $consulta->execute();

        return $consulta
            ->get_result()
            ->fetch_assoc();

    } finally {

        $consulta->close();

    }
}


// OBTENER VUELO ELEGIDO

function obtenerVueloElegido($conexion, $codVuelo)
{
    return obtenerVueloUsuario(
        $conexion,
        $codVuelo
    );
}


// OBTENER TODOS LOS VUELOS PARA ADMINISTRADOR

function obtenerTodosLosVuelos($conexion)
{
    $consulta = $conexion->prepare(
        "SELECT
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.precioVuelo,
            v.asientosDisponibles,
            v.activoVuelo,
            v.fechaEliminacion,
            a.nombreAerolinea,
            a.codigoIATA

         FROM vuelos v

         INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea

         ORDER BY
            v.activoVuelo DESC,
            v.fechaSalidaVuelo ASC,
            v.horaSalidaVuelo ASC"
    );

    $consulta->execute();

    return $consulta->get_result();
}


// CONTAR TODOS LOS VUELOS PARA ADMINISTRADOR

function contarTodosLosVuelos($conexion)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS total

        FROM vuelos v

        INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
    ");

    try {

        $consulta->execute();

        $resultado = $consulta->get_result();

        return (int) $resultado->fetch_assoc()["total"];

    } finally {

        $consulta->close();

    }
}


// OBTENER TODOS LOS VUELOS PAGINADOS PARA ADMINISTRADOR

function obtenerTodosLosVuelosPaginados($conexion, $limite, $offset)
{
    $estadoVuelo = expresionEstadoVuelo();

    $consulta = $conexion->prepare("
        SELECT
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            v.precioVuelo,
            v.asientosDisponibles,
            v.activoVuelo,
            v.fechaEliminacion,
            a.nombreAerolinea,
            a.codigoIATA,
            a.activoAerolinea,

            $estadoVuelo AS estadoVuelo

        FROM vuelos v

        INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea

        ORDER BY
            v.activoVuelo DESC,
            v.fechaSalidaVuelo ASC,
            v.horaSalidaVuelo ASC,
            v.codVuelo ASC

        LIMIT ? OFFSET ?
    ");

    $consulta->bind_param(
        "ii",
        $limite,
        $offset
    );

    try {

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}

function contarEstadosVuelos($conexion)
{
    $consulta = $conexion->prepare("
        SELECT

            COUNT(CASE
                WHEN v.activoVuelo = 1
                     AND a.activoAerolinea = 1
                     AND v.asientosDisponibles > 0
                     AND TIMESTAMP(
                         v.fechaSalidaVuelo,
                         v.horaSalidaVuelo
                     ) > NOW()
                THEN 1
            END) AS disponibles,

            COUNT(CASE
                WHEN v.activoVuelo = 1
                     AND a.activoAerolinea = 1
                     AND v.asientosDisponibles <= 0
                     AND TIMESTAMP(
                         v.fechaSalidaVuelo,
                         v.horaSalidaVuelo
                     ) > NOW()
                THEN 1
            END) AS agotados

        FROM vuelos v

        INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
    ");

    try {

        $consulta->execute();

        return $consulta->get_result()->fetch_assoc();

    } finally {

        $consulta->close();

    }
}

// EXPRESIÓN SQL DEL ESTADO DE UN VUELO

function expresionEstadoVuelo()
{
    return "CASE

        WHEN v.activoVuelo = 0
            THEN 'baja'

        WHEN TIMESTAMP(
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo
        ) <= NOW()
            THEN 'finalizado'

        WHEN a.activoAerolinea = 0
            THEN 'no_disponible'

        WHEN v.asientosDisponibles <= 0
            THEN 'agotado'

        ELSE 'disponible'

    END";
}

// CONTAR ESTADOS DE VUELOS DE UNA AEROLÍNEA

function contarEstadosVuelosPorAerolinea($conexion, $codAerolinea)
{
    $estadoVuelo = expresionEstadoVuelo();

    $consulta = $conexion->prepare("
        SELECT
            COUNT(*) AS total,

            COUNT(CASE
                WHEN estadoVuelo = 'disponible' THEN 1
            END) AS disponibles,

            COUNT(CASE
                WHEN estadoVuelo = 'agotado' THEN 1
            END) AS agotados,

            COUNT(CASE
                WHEN estadoVuelo = 'finalizado' THEN 1
            END) AS finalizados

        FROM (

            SELECT $estadoVuelo AS estadoVuelo

            FROM vuelos v

            INNER JOIN aerolineas a
                ON v.codAerolinea = a.codAerolinea

            WHERE v.codAerolinea = ?
              AND v.activoVuelo = 1
              AND a.activoAerolinea = 1

        ) AS estados
    ");

    $consulta->bind_param("i", $codAerolinea);

    try {

        $consulta->execute();

        return $consulta->get_result()->fetch_assoc();

    } finally {

        $consulta->close();

    }
}


// CANTIDAD DE VUELOS PROGRAMADOS DE UNA AEROLÍNEA

function cantidadVuelosProgramadosPorAerolinea($conexion, $codAerolinea)
{
    $estados = contarEstadosVuelosPorAerolinea(
        $conexion,
        $codAerolinea
    );

    return (int) $estados["disponibles"]
         + (int) $estados["agotados"];
}


// OBTENER VUELOS PAGINADOS DE UNA AEROLÍNEA

function obtenerVuelosPorAerolineaPaginados(
    $conexion,
    $codAerolinea,
    $limite,
    $offset
)
{
    $estadoVuelo = expresionEstadoVuelo();

    $consulta = $conexion->prepare("
        SELECT
            v.*,
            $estadoVuelo AS estadoVuelo

        FROM vuelos v

        INNER JOIN aerolineas a
            ON v.codAerolinea = a.codAerolinea

        WHERE v.codAerolinea = ?
          AND v.activoVuelo = 1
          AND a.activoAerolinea = 1

        ORDER BY
            CASE
                WHEN TIMESTAMP(
                    v.fechaSalidaVuelo,
                    v.horaSalidaVuelo
                ) > NOW() THEN 0
                ELSE 1
            END,

            v.fechaSalidaVuelo ASC,
            v.horaSalidaVuelo ASC,
            v.codVuelo ASC

        LIMIT ? OFFSET ?
    ");

    $consulta->bind_param(
        "iii",
        $codAerolinea,
        $limite,
        $offset
    );

    try {

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}

// COMPROBAR SI UN VUELO TIENE RESERVAS QUE IMPIDEN SU MODIFICACIÓN

function vueloTieneReservasVigentes($conexion, $codVuelo)
{
    $consulta = $conexion->prepare("
        SELECT codReserva

        FROM reservas

        WHERE codVuelo = ?
          AND estadoReserva IN (
              'confirmada',
              'pendiente de pago'
          )

        LIMIT 1
    ");

    $consulta->bind_param("i", $codVuelo);

    try {

        $consulta->execute();

        return $consulta->get_result()->num_rows > 0;

    } finally {

        $consulta->close();

    }
}

// CONTAR VUELOS DADOS DE BAJA POR AEROLÍNEA

function cantidadVuelosInactivosPorAerolinea(
    $conexion,
    $codAerolinea
)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS total

        FROM vuelos

        WHERE codAerolinea = ?
          AND activoVuelo = 0
    ");

    $consulta->bind_param("i", $codAerolinea);

    try {

        $consulta->execute();

        $resultado = $consulta->get_result()->fetch_assoc();

        return (int) $resultado["total"];

    } finally {

        $consulta->close();

    }
}


// OBTENER VUELOS DADOS DE BAJA PAGINADOS

function obtenerVuelosInactivosPaginados(
    $conexion,
    $codAerolinea,
    $limite,
    $offset
)
{
    $consulta = $conexion->prepare("
        SELECT
            codVuelo,
            origenVuelo,
            destinoVuelo,
            fechaSalidaVuelo,
            horaSalidaVuelo,
            fechaEliminacion

        FROM vuelos

        WHERE codAerolinea = ?
          AND activoVuelo = 0

        ORDER BY
            fechaEliminacion DESC,
            codVuelo DESC

        LIMIT ? OFFSET ?
    ");

    $consulta->bind_param(
        "iii",
        $codAerolinea,
        $limite,
        $offset
    );

    try {

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}