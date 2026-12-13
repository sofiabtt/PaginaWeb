<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";


// CREAR VUELO

function crearVuelo($conexion,$codAerolinea,$origen,$destino,
$fecha,$hora,$precio,$asientos)
{
    exigirPostCsrf();
    $consulta = "INSERT INTO vuelos
                 (
                     codAerolinea,
                     origenVuelo,
                     destinoVuelo,
                     fechaSalidaVuelo,
                     horaSalidaVuelo,
                     precioVuelo,
                     asientosDisponibles
                 )
                 VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($consulta);

    $stmt->bind_param(
        "issssdi",
        $codAerolinea,
        $origen,
        $destino,
        $fecha,
        $hora,
        $precio,
        $asientos
    );

    return $stmt->execute();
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

function obtenerVuelo($conexion,$codVuelo,$codAerolinea)
{
    $consulta = $conexion->prepare("
        SELECT
            codVuelo,
            codAerolinea,
            origenVuelo,
            destinoVuelo,
            fechaSalidaVuelo,
            horaSalidaVuelo,
            precioVuelo,
            asientosDisponibles,
            activoVuelo,
            fechaEliminacion

        FROM vuelos

        WHERE codVuelo = ?
          AND codAerolinea = ?
    ");

    $consulta->bind_param(
        "ii",
        $codVuelo,
        $codAerolinea
    );

    $consulta->execute();

    $resultado = $consulta->get_result();

    return $resultado->fetch_assoc();
}


// MODIFICAR VUELO

function modificarVuelo($conexion,$codVuelo,$codAerolinea,$origen,$destino,
$fecha,$hora,$precio,$asientos)
{
    exigirPostCsrf();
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
    ");

    $consulta->bind_param(
        "ssssdiii",
        $origen,
        $destino,
        $fecha,
        $hora,
        $precio,
        $asientos,
        $codVuelo,
        $codAerolinea
    );

    return $consulta->execute();
}


// BAJA LÓGICA

function eliminarVuelo($conexion,$codVuelo,$codAerolinea)
{
    exigirPostCsrf();
    $consulta = $conexion->prepare("
        UPDATE vuelos

        SET
            activoVuelo = 0,
            fechaEliminacion = NOW()

        WHERE codVuelo = ?
          AND codAerolinea = ?
          AND activoVuelo = 1
    ");

    $consulta->bind_param(
        "ii",
        $codVuelo,
        $codAerolinea
    );

    return $consulta->execute();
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

        FROM vuelos

        WHERE codAerolinea = ?
          AND activoVuelo = 1
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    $consulta->execute();

    $resultado = $consulta->get_result();

    return $resultado->fetch_assoc()["cantidad"];
}


// OBTENER PRÓXIMOS VUELOS

function obtenerProximosVuelos(
    $conexion,
    $codAerolinea
)
{
    $consulta = $conexion->prepare("
        SELECT
            codVuelo,
            origenVuelo,
            destinoVuelo,
            fechaSalidaVuelo,
            horaSalidaVuelo,
            asientosDisponibles

        FROM vuelos

        WHERE codAerolinea = ?
          AND activoVuelo = 1

        ORDER BY
            fechaSalidaVuelo ASC,
            horaSalidaVuelo ASC

        LIMIT 5
    ");

    $consulta->bind_param(
        "i",
        $codAerolinea
    );

    $consulta->execute();

    return $consulta->get_result();
}


// BUSCAR VUELOS DISPONIBLES PARA USUARIO

function buscarVuelosUsuario($conexion, $origen, $destino, $fecha)
{
    $sql = "SELECT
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

            WHERE v.activoVuelo = 1
              AND a.activoAerolinea = 1
              AND v.asientosDisponibles > 0
              AND TIMESTAMP(v.fechaSalidaVuelo, v.horaSalidaVuelo) > NOW()";

    $tipos = "";
    $valores = [];


    if ($origen !== "") {

        $sql .= " AND v.origenVuelo LIKE ?";
        $tipos .= "s";
        $valores[] = "%" . $origen . "%";
    }


    if ($destino !== "") {

        $sql .= " AND v.destinoVuelo LIKE ?";
        $tipos .= "s";
        $valores[] = "%" . $destino . "%";
    }


    if ($fecha !== "") {

        $sql .= " AND v.fechaSalidaVuelo = ?";
        $tipos .= "s";
        $valores[] = $fecha;
    }


    $sql .= " ORDER BY v.fechaSalidaVuelo, v.horaSalidaVuelo";


    $consulta = $conexion->prepare($sql);


    if ($tipos !== "") {

        $consulta->bind_param(
            $tipos,
            ...$valores
        );
    }


    $consulta->execute();

    return $consulta->get_result();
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

    $consulta->execute();

    return $consulta
        ->get_result()
        ->fetch_assoc();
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