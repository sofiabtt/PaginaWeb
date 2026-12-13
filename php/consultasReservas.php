<?php

require_once __DIR__ . "/controlEnvios.php";
require_once __DIR__ . "/conexionBD.php";
require_once __DIR__ . "/consultasPromociones.php";
require_once __DIR__ . "/procesarVueloElegido.php";


// =====================================
// CONTAR HISTORIAL DE COMPRAS
// =====================================

function contarHistorialCompras($conexion, $codUsuario)
{
    $consulta = $conexion->prepare(
        "SELECT COUNT(*) AS total
         FROM reservas
         WHERE codUsuario = ?
           AND estadoReserva = 'confirmada'"
    );

    try {

        $consulta->bind_param("i", $codUsuario);
        $consulta->execute();

        $fila = $consulta->get_result()->fetch_assoc();

        return (int) $fila["total"];

    } finally {

        $consulta->close();
    }
}


// =====================================
// OBTENER HISTORIAL DE COMPRAS
// =====================================

function obtenerHistorialCompras(
    $conexion,
    $codUsuario,
    $limite = 10,
    $offset = 0
) {
    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                r.codReservaIda,
                r.tramoReserva,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
         INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
         WHERE r.codUsuario = ?
           AND r.estadoReserva = 'confirmada'
         ORDER BY r.fechaReserva DESC,
                  r.codReserva DESC
         LIMIT ? OFFSET ?"
    );

    try {

        $consulta->bind_param(
            "iii",
            $codUsuario,
            $limite,
            $offset
        );

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();
    }
}


// =====================================
// CANCELAR RESERVAS PENDIENTES VENCIDAS
// =====================================

function cancelarReservasVencidas($conexion)
{
    exigirPostCsrf();

    $conexion->begin_transaction();

    try {

        $consulta = $conexion->prepare(
            "SELECT r.codReserva,
                    r.codVuelo,
                    r.cantidadPasajerosReserva
             FROM reservas r
             LEFT JOIN reservas ida
                ON ida.codReserva = r.codReservaIda
               AND ida.codUsuario = r.codUsuario
             WHERE r.estadoReserva = 'pendiente de pago'
               AND COALESCE(
                    ida.fechaReserva,
                    r.fechaReserva
               ) <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             ORDER BY r.codReserva
             FOR UPDATE"
        );

        try {

            $consulta->execute();

            $reservas = $consulta
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $consulta->close();
        }

        foreach ($reservas as $reserva) {

            $codReserva = (int) $reserva["codReserva"];
            $codVuelo = (int) $reserva["codVuelo"];
            $cantidad = (int) $reserva["cantidadPasajerosReserva"];

            if ($cantidad < 1 || $cantidad > 10) {

                throw new RuntimeException(
                    "Cantidad de pasajeros inválida."
                );
            }

            // Cancelar la reserva

            $cancelar = $conexion->prepare(
                "UPDATE reservas
                 SET estadoReserva = 'cancelada'
                 WHERE codReserva = ?
                   AND estadoReserva = 'pendiente de pago'"
            );

            try {

                $cancelar->bind_param("i", $codReserva);
                $cancelar->execute();

                if ($cancelar->affected_rows !== 1) {

                    throw new RuntimeException(
                        "No se pudo cancelar la reserva vencida."
                    );
                }

            } finally {

                $cancelar->close();
            }

            // Devolver los asientos

            $devolver = $conexion->prepare(
                "UPDATE vuelos
                 SET asientosDisponibles =
                     asientosDisponibles + ?
                 WHERE codVuelo = ?"
            );

            try {

                $devolver->bind_param(
                    "ii",
                    $cantidad,
                    $codVuelo
                );

                $devolver->execute();

                if ($devolver->affected_rows !== 1) {

                    throw new RuntimeException(
                        "No se pudieron devolver los asientos."
                    );
                }

            } finally {

                $devolver->close();
            }
        }

        $conexion->commit();

        return true;

    } catch (Throwable $e) {

        $conexion->rollback();

        error_log(
            "Error al cancelar reservas vencidas: "
            . $e->getMessage()
        );

        return false;
    }
}


// =====================================
// OBTENER RESERVAS DE UN USUARIO
// =====================================

function obtenerReservasUsuario($conexion, $codUsuario)
{
    if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {

        cancelarReservasVencidas($conexion);
    }

    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                r.estadoReserva,
                r.codReservaIda,
                r.tramoReserva,
                r.cantidadPasajerosReserva,
                COALESCE(
                    ida.fechaReserva,
                    r.fechaReserva
                ) AS inicioPlazoPago,
                (
                    COALESCE(
                        ida.fechaReserva,
                        r.fechaReserva
                    ) > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                ) AS plazoVigente,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                v.horaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
         LEFT JOIN reservas ida
            ON ida.codReserva = r.codReservaIda
           AND ida.codUsuario = r.codUsuario
         INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
         WHERE r.codUsuario = ?
         ORDER BY v.fechaSalidaVuelo,
                  v.horaSalidaVuelo,
                  r.codReserva"
    );

    try {

        $consulta->bind_param("i", $codUsuario);
        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();
    }
}


// =====================================
// OBTENER RESERVAS PENDIENTES DE PAGO
// =====================================

function obtenerReservasPendientes($conexion, $codUsuario)
{
    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                r.codReservaIda,
                r.tramoReserva,
                r.cantidadPasajerosReserva,
                COALESCE(
                    ida.fechaReserva,
                    r.fechaReserva
                ) AS inicioPlazoPago,
                (
                    COALESCE(
                        ida.fechaReserva,
                        r.fechaReserva
                    ) > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                ) AS plazoVigente,
                r.estadoReserva,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                v.horaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
         LEFT JOIN reservas ida
            ON ida.codReserva = r.codReservaIda
           AND ida.codUsuario = r.codUsuario
         INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
         WHERE r.codUsuario = ?
           AND r.estadoReserva = 'pendiente de pago'
         ORDER BY v.fechaSalidaVuelo,
                  v.horaSalidaVuelo,
                  r.codReserva"
    );

    try {

        $consulta->bind_param("i", $codUsuario);
        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();
    }
}


// =====================================
// OBTENER DETALLE DE UNA RESERVA
// =====================================

function obtenerDetalleReserva(
    $conexion,
    $codReserva,
    $codUsuario
) {
    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                r.codReservaIda,
                r.tramoReserva,
                r.cantidadPasajerosReserva,
                COALESCE(
                    ida.fechaReserva,
                    r.fechaReserva
                ) AS inicioPlazoPago,
                (
                    COALESCE(
                        ida.fechaReserva,
                        r.fechaReserva
                    ) > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                ) AS plazoVigente,
                r.estadoReserva,
                r.precioFinalReserva,
                v.codVuelo,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                v.horaSalidaVuelo,
                a.nombreAerolinea
         FROM reservas r
         LEFT JOIN reservas ida
            ON ida.codReserva = r.codReservaIda
           AND ida.codUsuario = r.codUsuario
         INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
         WHERE r.codReserva = ?
           AND r.codUsuario = ?"
    );

    try {

        $consulta->bind_param(
            "ii",
            $codReserva,
            $codUsuario
        );

        $consulta->execute();

        return $consulta->get_result()->fetch_assoc();

    } finally {

        $consulta->close();
    }
}


// =====================================
// OBTENER TRAMOS DE UNA RESERVA
// =====================================

function obtenerTramosReserva(
    $conexion,
    $codReserva,
    $codUsuario
) {
    $base = obtenerDetalleReserva(
        $conexion,
        $codReserva,
        $codUsuario
    );

    if (!$base) {

        return [];
    }

    if ($base["codReservaIda"] === null) {

        return [$base];
    }

    $grupo = (int) $base["codReservaIda"];

    $consulta = $conexion->prepare(
        "SELECT codReserva
         FROM reservas
         WHERE codUsuario = ?
           AND codReservaIda = ?
         ORDER BY codReserva"
    );

    try {

        $consulta->bind_param(
            "ii",
            $codUsuario,
            $grupo
        );

        $consulta->execute();

        $filas = $consulta
            ->get_result()
            ->fetch_all(MYSQLI_ASSOC);

    } finally {

        $consulta->close();
    }

    $tramos = [];

    foreach ($filas as $fila) {

        $detalle = obtenerDetalleReserva(
            $conexion,
            (int) $fila["codReserva"],
            $codUsuario
        );

        if ($detalle) {

            $tramos[] = $detalle;
        }
    }

    return $tramos;
}


// =====================================
// CONFIRMAR O CANCELAR UN VIAJE
// =====================================

function modificarEstadoViaje(
    $conexion,
    $codReserva,
    $codUsuario,
    $confirmar
) {
    exigirPostCsrf();

    if (
        !esEnteroReserva($codReserva, 1, 2147483647)
        || !esEnteroReserva($codUsuario, 1, 2147483647)
        || !is_bool($confirmar)
    ) {

        return false;
    }

    $conexion->begin_transaction();

    try {

        // Obtener la reserva solicitada

        $consulta = $conexion->prepare(
            "SELECT codReserva,
                    codReservaIda
             FROM reservas
             WHERE codReserva = ?
               AND codUsuario = ?"
        );

        try {

            $consulta->bind_param(
                "ii",
                $codReserva,
                $codUsuario
            );

            $consulta->execute();

            $base = $consulta
                ->get_result()
                ->fetch_assoc();

        } finally {

            $consulta->close();
        }

        if (!$base) {

            throw new RuntimeException(
                "La reserva no existe."
            );
        }

        $grupo = $base["codReservaIda"];

        $clave = (int) ($grupo ?? $codReserva);

        // Bloquear primero la reserva de ida
        // o la reserva individual.

        $bloquear = $conexion->prepare(
            "SELECT codReserva,
                    codReservaIda,
                    tramoReserva
             FROM reservas
             WHERE codReserva = ?
               AND codUsuario = ?
             FOR UPDATE"
        );

        try {

            $bloquear->bind_param(
                "ii",
                $clave,
                $codUsuario
            );

            $bloquear->execute();

            $principal = $bloquear
                ->get_result()
                ->fetch_assoc();

        } finally {

            $bloquear->close();
        }

        if (!$principal) {

            throw new RuntimeException(
                "No se encontró la reserva principal."
            );
        }

        if ($grupo === null) {

            if (
                $principal["codReservaIda"] !== null
                || $principal["tramoReserva"] !== "soloIda"
            ) {

                throw new RuntimeException(
                    "La reserva fue modificada."
                );
            }

            $condicion = "r.codReserva = ?";

        } else {

            if (
                (int) $principal["codReservaIda"] !== $clave
                || $principal["tramoReserva"] !== "ida"
            ) {

                throw new RuntimeException(
                    "La relación entre reservas no es válida."
                );
            }

            $condicion = "r.codReservaIda = ?";
        }

        // Obtener y bloquear todos los tramos

        $consulta = $conexion->prepare(
            "SELECT r.codReserva,
                    r.codVuelo,
                    r.estadoReserva,
                    r.tramoReserva,
                    r.cantidadPasajerosReserva,

                    (
                        COALESCE(
                            ida.fechaReserva,
                            r.fechaReserva
                        ) > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                    ) AS vigente,

                    (
                        TIMESTAMP(
                            v.fechaSalidaVuelo,
                            v.horaSalidaVuelo
                        ) >= DATE_ADD(NOW(), INTERVAL 72 HOUR)
                    ) AS cancelable,

                    (
                        TIMESTAMP(
                            v.fechaSalidaVuelo,
                            v.horaSalidaVuelo
                        ) > NOW()
                    ) AS futuro,

                    v.activoVuelo,
                    a.activoAerolinea

             FROM reservas r

             LEFT JOIN reservas ida
                ON ida.codReserva = r.codReservaIda
               AND ida.codUsuario = r.codUsuario

             INNER JOIN vuelos v
                ON v.codVuelo = r.codVuelo

             INNER JOIN aerolineas a
                ON a.codAerolinea = v.codAerolinea

             WHERE r.codUsuario = ?
               AND $condicion

             ORDER BY r.codReserva

             FOR UPDATE"
        );

        try {

            $consulta->bind_param(
                "ii",
                $codUsuario,
                $clave
            );

            $consulta->execute();

            $filas = $consulta
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $consulta->close();
        }

        if (!$filas || count($filas) > 2) {

            throw new RuntimeException(
                "El viaje no es válido."
            );
        }

        // Validar la composición del viaje

        $tiposTramo = array_column(
            $filas,
            "tramoReserva"
        );

        if ($grupo === null) {

            if ($tiposTramo !== ["soloIda"]) {

                throw new RuntimeException(
                    "La reserva individual no es válida."
                );
            }

        } else {

            if (
                $tiposTramo !== ["ida"]
                && $tiposTramo !== ["ida", "vuelta"]
            ) {

                throw new RuntimeException(
                    "Los tramos del viaje no son válidos."
                );
            }
        }

        // Validar todos los tramos antes de modificarlos

        foreach ($filas as $fila) {

            if (
                $fila["estadoReserva"] !== "pendiente de pago"
            ) {

                throw new RuntimeException(
                    "La reserva ya no está pendiente de pago."
                );
            }

            if ($confirmar) {

                if (
                    !(int) $fila["vigente"]
                    || !(int) $fila["futuro"]
                    || !(int) $fila["activoVuelo"]
                    || !(int) $fila["activoAerolinea"]
                ) {

                    throw new RuntimeException(
                        "El viaje ya no está disponible."
                    );
                }

            } else {

                if (!(int) $fila["cancelable"]) {

                    throw new RuntimeException(
                        "La cancelación debe realizarse con al menos 72 horas de anticipación."
                    );
                }
            }
        }

        $estado = $confirmar
            ? "confirmada"
            : "cancelada";

        // Actualizar todos los tramos

        $actualizar = $conexion->prepare(
            "UPDATE reservas
             SET estadoReserva = ?
             WHERE codReserva = ?
               AND codUsuario = ?
               AND estadoReserva = 'pendiente de pago'"
        );

        try {

            foreach ($filas as $fila) {

                $codigo = (int) $fila["codReserva"];

                $actualizar->bind_param(
                    "sii",
                    $estado,
                    $codigo,
                    $codUsuario
                );

                $actualizar->execute();

                if ($actualizar->affected_rows !== 1) {

                    throw new RuntimeException(
                        "No se pudo actualizar la reserva."
                    );
                }

                // Si se cancela, devolver los asientos

                if (!$confirmar) {

                    $cantidad = (int)
                        $fila["cantidadPasajerosReserva"];

                    $vuelo = (int) $fila["codVuelo"];

                    if ($cantidad < 1 || $cantidad > 10) {

                        throw new RuntimeException(
                            "Cantidad de pasajeros inválida."
                        );
                    }

                    $devolver = $conexion->prepare(
                        "UPDATE vuelos
                         SET asientosDisponibles =
                             asientosDisponibles + ?
                         WHERE codVuelo = ?"
                    );

                    try {

                        $devolver->bind_param(
                            "ii",
                            $cantidad,
                            $vuelo
                        );

                        $devolver->execute();

                        if ($devolver->affected_rows !== 1) {

                            throw new RuntimeException(
                                "No se pudieron devolver los asientos."
                            );
                        }

                    } finally {

                        $devolver->close();
                    }
                }
            }

        } finally {

            $actualizar->close();
        }

        // Si se paga una ida sin haber reservado
        // la vuelta, convertirla en solo ida.

        if (
            $confirmar
            && count($filas) === 1
            && $filas[0]["tramoReserva"] === "ida"
        ) {

            $codigoIda = (int) $filas[0]["codReserva"];

            $convertir = $conexion->prepare(
                "UPDATE reservas
                 SET codReservaIda = NULL,
                     tramoReserva = 'soloIda'
                 WHERE codReserva = ?
                   AND codUsuario = ?
                   AND tramoReserva = 'ida'
                   AND estadoReserva = 'confirmada'"
            );

            try {

                $convertir->bind_param(
                    "ii",
                    $codigoIda,
                    $codUsuario
                );

                $convertir->execute();

                if ($convertir->affected_rows !== 1) {

                    throw new RuntimeException(
                        "No se pudo convertir la reserva."
                    );
                }

            } finally {

                $convertir->close();
            }
        }

        $conexion->commit();

        return true;

    } catch (Throwable $e) {

        $conexion->rollback();

        error_log(
            "Error al modificar el estado del viaje: "
            . $e->getMessage()
        );

        return false;
    }
}


// =====================================
// CONFIRMAR RESERVA
// =====================================

function confirmarReserva(
    $conexion,
    $codReserva,
    $codUsuario
) {
    exigirPostCsrf();

    if (!cancelarReservasVencidas($conexion)) {

        return false;
    }

    return modificarEstadoViaje(
        $conexion,
        $codReserva,
        $codUsuario,
        true
    );
}


// =====================================
// CANCELAR RESERVA
// =====================================

function cancelarReserva(
    $conexion,
    $codReserva,
    $codUsuario
) {
    exigirPostCsrf();

    if (!cancelarReservasVencidas($conexion)) {

        return false;
    }

    return modificarEstadoViaje(
        $conexion,
        $codReserva,
        $codUsuario,
        false
    );
}


// =====================================
// CREAR RESERVA
// =====================================

function crearReserva(
    $conexion,
    $codUsuario,
    $codVuelo,
    $adultos,
    $menores = 0,
    $tipoViaje = "soloIda",
    $tramo = "ida",
    $reservaIda = 0
) {
    exigirPostCsrf();

    // Validar cantidades e identificadores

    $error = validarCantidadesReserva(
        $adultos,
        $menores
    );

    if (
        $error !== ""
        || !esEnteroReserva($codUsuario, 1, 2147483647)
        || !esEnteroReserva($codVuelo, 1, 2147483647)
    ) {

        return [
            "ok" => false,
            "mensaje" => $error !== ""
                ? $error
                : "Los datos de la reserva no son válidos."
        ];
    }

    // Validar tipo de viaje

    if (
        !in_array(
            $tipoViaje,
            ["soloIda", "idaVuelta"],
            true
        )
    ) {

        return [
            "ok" => false,
            "mensaje" => "El tipo de viaje no es válido."
        ];
    }

    // Validar tramo

    if (
        !in_array($tramo, ["ida", "vuelta"], true)
        || ($tipoViaje === "soloIda" && $tramo !== "ida")
    ) {

        return [
            "ok" => false,
            "mensaje" => "El tramo de la reserva no es válido."
        ];
    }

    // Validar referencia a la reserva de ida

    if (
        $tipoViaje === "idaVuelta"
        && $tramo === "vuelta"
    ) {

        if (!esEnteroReserva($reservaIda, 1, 2147483647)) {

            return [
                "ok" => false,
                "mensaje" => "La reserva de ida no es válida."
            ];
        }

    } elseif (!esEnteroReserva($reservaIda, 0, 0)) {

        return [
            "ok" => false,
            "mensaje" => "La relación entre reservas no es válida."
        ];
    }

    $codUsuario = (int) $codUsuario;
    $codVuelo = (int) $codVuelo;
    $reservaIda = (int) $reservaIda;

    $cantidadPasajeros =
        (int) $adultos + (int) $menores;

    // Liberar los asientos de reservas vencidas
    // antes de intentar crear una nueva.

    if (!cancelarReservasVencidas($conexion)) {

        return [
            "ok" => false,
            "mensaje" => "No se pudo actualizar la disponibilidad. Intente nuevamente."
        ];
    }

    $conexion->begin_transaction();

    try {

        $grupo = null;
        $tramoGuardado = "soloIda";
        $ida = null;

        // =====================================
        // VALIDAR VIAJE DE IDA Y VUELTA
        // =====================================

        if ($tipoViaje === "idaVuelta") {

            $tramoGuardado = $tramo;

            if ($tramo === "vuelta") {

                $grupo = $reservaIda;

                // Verificar que la ida pertenezca al usuario,
                // esté pendiente y todavía sea válida.

                $consulta = $conexion->prepare(
                    "SELECT r.codReserva,
                            r.codVuelo,
                            r.cantidadPasajerosReserva,
                            v.origenVuelo,
                            v.destinoVuelo,
                            v.fechaSalidaVuelo,
                            v.horaSalidaVuelo

                     FROM reservas r

                     INNER JOIN vuelos v
                        ON v.codVuelo = r.codVuelo

                     INNER JOIN aerolineas a
                        ON a.codAerolinea = v.codAerolinea

                     WHERE r.codReserva = ?
                       AND r.codUsuario = ?
                       AND r.codReservaIda = r.codReserva
                       AND r.tramoReserva = 'ida'
                       AND r.estadoReserva = 'pendiente de pago'

                       AND r.fechaReserva >
                           DATE_SUB(NOW(), INTERVAL 30 MINUTE)

                       AND v.activoVuelo = 1
                       AND a.activoAerolinea = 1

                       AND TIMESTAMP(
                            v.fechaSalidaVuelo,
                            v.horaSalidaVuelo
                       ) > NOW()

                     FOR UPDATE"
                );

                try {

                    $consulta->bind_param(
                        "ii",
                        $grupo,
                        $codUsuario
                    );

                    $consulta->execute();

                    $ida = $consulta
                        ->get_result()
                        ->fetch_assoc();

                } finally {

                    $consulta->close();
                }

                if (!$ida) {

                    throw new RuntimeException(
                        "La reserva de ida no existe o ya no está disponible."
                    );
                }

                if (
                    (int) $ida["cantidadPasajerosReserva"]
                    !== $cantidadPasajeros
                ) {

                    throw new RuntimeException(
                        "La cantidad de pasajeros debe coincidir con la reserva de ida."
                    );
                }

                if ((int) $ida["codVuelo"] === $codVuelo) {

                    throw new RuntimeException(
                        "El vuelo de vuelta no puede ser el mismo que el de ida."
                    );
                }

                // Comprobar que no exista otra vuelta

                $consulta = $conexion->prepare(
                    "SELECT codReserva
                     FROM reservas
                     WHERE codReservaIda = ?
                       AND tramoReserva = 'vuelta'
                     LIMIT 1
                     FOR UPDATE"
                );

                try {

                    $consulta->bind_param("i", $grupo);
                    $consulta->execute();

                    $vueltaExistente = $consulta
                        ->get_result()
                        ->fetch_assoc();

                } finally {

                    $consulta->close();
                }

                if ($vueltaExistente) {

                    throw new RuntimeException(
                        "Ya existe una reserva de vuelta asociada a este viaje."
                    );
                }
            }
        }

        // =====================================
        // OBTENER Y BLOQUEAR EL VUELO
        // =====================================

        $consultaVuelo = $conexion->prepare(
            "SELECT v.precioVuelo,
                    v.asientosDisponibles,
                    v.codAerolinea,
                    v.origenVuelo,
                    v.destinoVuelo,
                    v.fechaSalidaVuelo,
                    v.horaSalidaVuelo

             FROM vuelos v

             INNER JOIN aerolineas a
                ON v.codAerolinea = a.codAerolinea

             WHERE v.codVuelo = ?
               AND v.activoVuelo = 1
               AND a.activoAerolinea = 1

               AND TIMESTAMP(
                    v.fechaSalidaVuelo,
                    v.horaSalidaVuelo
               ) > NOW()

             FOR UPDATE"
        );

        try {

            $consultaVuelo->bind_param(
                "i",
                $codVuelo
            );

            $consultaVuelo->execute();

            $vuelo = $consultaVuelo
                ->get_result()
                ->fetch_assoc();

        } finally {

            $consultaVuelo->close();
        }

        if (!$vuelo) {

            throw new RuntimeException(
                "El vuelo no existe o ya no está disponible."
            );
        }

        // =====================================
        // VALIDAR TRAYECTO DE VUELTA
        // =====================================

        if ($ida !== null) {

            if (
                $ida["origenVuelo"] !== $vuelo["destinoVuelo"]
                || $ida["destinoVuelo"] !== $vuelo["origenVuelo"]
            ) {

                throw new RuntimeException(
                    "El vuelo de vuelta no corresponde al trayecto de ida."
                );
            }

            if (
                $vuelo["fechaSalidaVuelo"]
                <= $ida["fechaSalidaVuelo"]
            ) {

                throw new RuntimeException(
                    "La fecha de vuelta debe ser posterior a la fecha de ida."
                );
            }
        }

        // =====================================
        // VALIDAR ASIENTOS DISPONIBLES
        // =====================================

        if (
            (int) $vuelo["asientosDisponibles"]
            < $cantidadPasajeros
        ) {

            throw new RuntimeException(
                "No hay suficientes asientos disponibles."
            );
        }

        // =====================================
        // OBTENER DESCUENTO APROBADO
        // =====================================

        $descuento = obtenerDescuentoAprobado(
            $conexion,
            (int) $vuelo["codAerolinea"]
        );

        if (
            !is_numeric($descuento)
            || !is_finite((float) $descuento)
            || $descuento < 0
            || $descuento > 100
        ) {

            throw new RuntimeException(
                "El descuento de la promoción no es válido."
            );
        }

        // =====================================
        // CALCULAR PRECIO FINAL
        // =====================================

        $precioFinal = calcularImporteReserva(
            $vuelo["precioVuelo"],
            $descuento,
            $cantidadPasajeros
        );

        if (
            !is_numeric($precioFinal)
            || !is_finite((float) $precioFinal)
            || $precioFinal < 0
            || $precioFinal > 99999999.99
        ) {

            throw new RuntimeException(
                "El importe total de la reserva no es válido."
            );
        }

        // =====================================
        // CREAR RESERVA
        // =====================================

        $estado = "pendiente de pago";

        $consulta = $conexion->prepare(
            "INSERT INTO reservas
            (
                codUsuario,
                codVuelo,
                fechaReserva,
                estadoReserva,
                precioFinalReserva,
                cantidadPasajerosReserva,
                codReservaIda,
                tramoReserva
            )
            VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)"
        );

        try {

            $consulta->bind_param(
                "iisdiis",
                $codUsuario,
                $codVuelo,
                $estado,
                $precioFinal,
                $cantidadPasajeros,
                $grupo,
                $tramoGuardado
            );

            $consulta->execute();

            $codReserva = (int) $conexion->insert_id;

            if (
                $consulta->affected_rows !== 1
                || $codReserva < 1
            ) {

                throw new RuntimeException(
                    "No se pudo crear la reserva."
                );
            }

        } finally {

            $consulta->close();
        }

        // =====================================
        // IDENTIFICAR RESERVA PRINCIPAL DE IDA
        // =====================================

        if ($tramoGuardado === "ida") {

            $consulta = $conexion->prepare(
                "UPDATE reservas
                 SET codReservaIda = codReserva
                 WHERE codReserva = ?
                   AND codUsuario = ?
                   AND tramoReserva = 'ida'"
            );

            try {

                $consulta->bind_param(
                    "ii",
                    $codReserva,
                    $codUsuario
                );

                $consulta->execute();

                if ($consulta->affected_rows !== 1) {

                    throw new RuntimeException(
                        "No se pudo vincular la reserva de ida."
                    );
                }

            } finally {

                $consulta->close();
            }
        }

        // =====================================
        // DESCONTAR ASIENTOS
        // =====================================

        $actualizarAsientos = $conexion->prepare(
            "UPDATE vuelos

             SET asientosDisponibles =
                 asientosDisponibles - ?

             WHERE codVuelo = ?
               AND activoVuelo = 1
               AND asientosDisponibles >= ?"
        );

        try {

            $actualizarAsientos->bind_param(
                "iii",
                $cantidadPasajeros,
                $codVuelo,
                $cantidadPasajeros
            );

            $actualizarAsientos->execute();

            if ($actualizarAsientos->affected_rows !== 1) {

                throw new RuntimeException(
                    "No se pudieron actualizar los asientos."
                );
            }

        } finally {

            $actualizarAsientos->close();
        }

        // =====================================
        // REVALIDAR PLAZO DE LA IDA
        // =====================================

        if ($tramoGuardado === "vuelta") {

            $consulta = $conexion->prepare(
                "SELECT codReserva
                 FROM reservas
                 WHERE codReserva = ?
                   AND codUsuario = ?
                   AND estadoReserva = 'pendiente de pago'
                   AND fechaReserva >
                       DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                 FOR UPDATE"
            );

            try {

                $consulta->bind_param(
                    "ii",
                    $grupo,
                    $codUsuario
                );

                $consulta->execute();

                if (!$consulta->get_result()->fetch_assoc()) {

                    throw new RuntimeException(
                        "El plazo de la reserva de ida ha vencido."
                    );
                }

            } finally {

                $consulta->close();
            }
        }

        $conexion->commit();

        return [
            "ok" => true,
            "codReserva" => $codReserva
        ];

    } catch (Throwable $e) {

        $conexion->rollback();

        // Protección adicional contra vueltas duplicadas

        if (
            $e instanceof mysqli_sql_exception
            && (int) $e->getCode() === 1062
            && $tipoViaje === "idaVuelta"
            && $tramo === "vuelta"
            && strpos(
                $e->getMessage(),
                "uq_reserva_tramo"
            ) !== false
        ) {

            return [
                "ok" => false,
                "mensaje" => "Ya existe una reserva de vuelta asociada a este viaje."
            ];
        }

        if (get_class($e) === RuntimeException::class) {

            return [
                "ok" => false,
                "mensaje" => $e->getMessage()
            ];
        }

        error_log(
            "Error al crear reserva: "
            . $e->getMessage()
        );

        return [
            "ok" => false,
            "mensaje" => "No se pudo completar la reserva. Intente nuevamente."
        ];
    }
}