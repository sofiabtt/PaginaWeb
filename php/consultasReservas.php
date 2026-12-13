<?php
require_once __DIR__ . "/controlEnvios.php";

require_once __DIR__ . "/conexionBD.php";

require_once __DIR__ . "/consultasPromociones.php";
require_once __DIR__ . "/procesarVueloElegido.php";


// OBTENER HISTORIAL DE COMPRAS DE UN USUARIO

function contarHistorialCompras($conexion, $codUsuario)
{
    $consulta = $conexion->prepare(
        "SELECT COUNT(*) AS total
         FROM reservas
         WHERE codUsuario = ?
           AND estadoReserva = 'confirmada'"
    );

    $consulta->bind_param("i", $codUsuario);
    $consulta->execute();

    $resultado = $consulta->get_result();
    $fila = $resultado->fetch_assoc();

    return (int) $fila["total"];
}

function obtenerHistorialCompras($conexion, $codUsuario, $limite = 10, $offset = 0)
{
    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
         INNER JOIN vuelos v ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a ON a.codAerolinea = v.codAerolinea
         WHERE r.codUsuario = ?
           AND r.estadoReserva = 'confirmada'
         ORDER BY r.fechaReserva DESC, r.codReserva DESC
         LIMIT ? OFFSET ?"
    );

    $consulta->bind_param(
        "iii",
        $codUsuario,
        $limite,
        $offset
    );

    $consulta->execute();

    return $consulta->get_result();
}


// CANCELAR RESERVAS PENDIENTES VENCIDAS

function cancelarReservasVencidas($conexion)
{
    exigirPostCsrf();
    $conexion->begin_transaction();

    try {

        // Buscamos las reservas pendientes que ya superaron los 30 minutos
        // y las bloqueamos mientras se procesan.

        $consulta = $conexion->prepare(
            "SELECT codReserva,
                    codVuelo,
                    cantidadPasajerosReserva
             FROM reservas
             WHERE estadoReserva = 'pendiente de pago'
               AND fechaReserva <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             FOR UPDATE"
        );

        $consulta->execute();

        $resultado = $consulta->get_result();


        while ($reserva = $resultado->fetch_assoc()) {

            // Devolvemos los asientos al vuelo

            $devolver = $conexion->prepare(
                "UPDATE vuelos
                 SET asientosDisponibles =
                     asientosDisponibles + ?
                 WHERE codVuelo = ?"
            );

            $devolver->bind_param(
                "ii",
                $reserva["cantidadPasajerosReserva"],
                $reserva["codVuelo"]
            );

            $devolver->execute();


            // Cancelamos la reserva

            $cancelar = $conexion->prepare(
                "UPDATE reservas
                 SET estadoReserva = 'cancelada'
                 WHERE codReserva = ?
                   AND estadoReserva = 'pendiente de pago'"
            );

            $cancelar->bind_param(
                "i",
                $reserva["codReserva"]
            );

            $cancelar->execute();
        }


        $conexion->commit();

        return true;


    } catch (Throwable $e) {

        $conexion->rollback();

        return false;
    }
}


// OBTENER RESERVAS ACTIVAS DE UN USUARIO

function obtenerReservasUsuario($conexion, $codUsuario)
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        cancelarReservasVencidas($conexion);
    }

    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                r.estadoReserva,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                v.horaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
         INNER JOIN vuelos v ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a ON a.codAerolinea = v.codAerolinea
         WHERE r.codUsuario = ?
         ORDER BY v.fechaSalidaVuelo, v.horaSalidaVuelo"
    );

    $consulta->bind_param(
        "i",
        $codUsuario
    );

    $consulta->execute();

    return $consulta->get_result();
}

// OBTENER RESERVAS PENDIENTES DE PAGO DE UN USUARIO

function obtenerReservasPendientes($conexion, $codUsuario)
{
    $consulta = $conexion->prepare(
        "SELECT r.codReserva,
                r.fechaReserva,
                r.estadoReserva,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                v.horaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
         INNER JOIN vuelos v ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a ON a.codAerolinea = v.codAerolinea
         WHERE r.codUsuario = ?
           AND r.estadoReserva = 'pendiente de pago'
         ORDER BY v.fechaSalidaVuelo, v.horaSalidaVuelo"
    );

    $consulta->bind_param(
        "i",
        $codUsuario
    );

    $consulta->execute();

    return $consulta->get_result();
}


// OBTENER DETALLE DE UNA RESERVA

function obtenerDetalleReserva($conexion, $codReserva, $codUsuario)
{
    $consulta = $conexion->prepare(
        "SELECT
            r.codReserva,
            r.fechaReserva,
            r.estadoReserva,
            r.precioFinalReserva,
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            a.nombreAerolinea
         FROM reservas r
         INNER JOIN vuelos v
            ON v.codVuelo = r.codVuelo
         INNER JOIN aerolineas a
            ON a.codAerolinea = v.codAerolinea
         WHERE r.codReserva = ?
           AND r.codUsuario = ?"
    );

    $consulta->bind_param(
        "ii",
        $codReserva,
        $codUsuario
    );

    $consulta->execute();

    $resultado = $consulta->get_result();

    return $resultado->fetch_assoc();
}


// CONFIRMAR RESERVA

function confirmarReserva($conexion, $codReserva, $codUsuario)
{
    exigirPostCsrf();
    // Primero cancelamos las reservas que ya vencieron

    cancelarReservasVencidas($conexion);

    $consulta = $conexion->prepare(
        "UPDATE reservas
         SET estadoReserva = 'confirmada'
         WHERE codReserva = ?
           AND codUsuario = ?
           AND estadoReserva = 'pendiente de pago'
           AND fechaReserva > DATE_SUB(NOW(), INTERVAL 30 MINUTE)"
    );

    $consulta->bind_param(
        "ii",
        $codReserva,
        $codUsuario
    );

    $consulta->execute();

    return $consulta->affected_rows === 1;
}


// CANCELAR RESERVA

function cancelarReserva($conexion, $codReserva, $codUsuario)
{
    exigirPostCsrf();
    $conexion->begin_transaction();

    try {

        $consulta = $conexion->prepare(
            "SELECT r.codVuelo,
                    r.estadoReserva,
                    r.cantidadPasajerosReserva,
                    v.fechaSalidaVuelo,
                    v.horaSalidaVuelo
             FROM reservas r
             INNER JOIN vuelos v
                ON v.codVuelo = r.codVuelo
             WHERE r.codReserva = ?
               AND r.codUsuario = ?
             FOR UPDATE"
        );

        $consulta->bind_param(
            "ii",
            $codReserva,
            $codUsuario
        );

        $consulta->execute();

        $reserva = $consulta
            ->get_result()
            ->fetch_assoc();


        $salida = $reserva
            ? strtotime(
                $reserva["fechaSalidaVuelo"]
                . " "
                . $reserva["horaSalidaVuelo"]
            )
            : 0;


        if (
            !$reserva ||
            $reserva["estadoReserva"] !== "pendiente de pago" ||
            ($salida - time()) < 72 * 60 * 60
        ) {
            throw new RuntimeException(
                "La reserva no puede cancelarse."
            );
        }


        $cancelar = $conexion->prepare(
            "UPDATE reservas
             SET estadoReserva = 'cancelada'
             WHERE codReserva = ?
               AND codUsuario = ?"
        );

        $cancelar->bind_param(
            "ii",
            $codReserva,
            $codUsuario
        );

        $cancelar->execute();


        $devolver = $conexion->prepare(
            "UPDATE vuelos
             SET asientosDisponibles =
                 asientosDisponibles + ?
             WHERE codVuelo = ?"
        );

        $devolver->bind_param(
            "ii",
            $reserva["cantidadPasajerosReserva"],
            $reserva["codVuelo"]
        );

        $devolver->execute();


        $conexion->commit();

        return true;

    } catch (Throwable $e) {

        $conexion->rollback();

        return false;
    }
}


// CREAR RESERVA

function crearReserva(
    $conexion,
    $codUsuario,
    $codVuelo,
    $adultos,
    $menores = 0
)
{
    exigirPostCsrf();
    // Revalidar valores originales: convertir antes permitiría truncar decimales.
    $error = validarCantidadesReserva($adultos, $menores);
    if ($error !== '' || !esEnteroReserva($codUsuario, 1, 2147483647)
        || !esEnteroReserva($codVuelo, 1, 2147483647)) {
        return ['ok' => false, 'mensaje' => $error ?: 'Los datos de la reserva no son válidos.'];
    }
    $cantidadPasajeros = (int) $adultos + (int) $menores;
    $conexion->begin_transaction();
    try {

        // OBTENER Y BLOQUEAR EL VUELO

        $consultaVuelo = $conexion->prepare(
            "SELECT
                v.precioVuelo,
                v.asientosDisponibles,
                v.codAerolinea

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

        $consultaVuelo->bind_param(
            "i",
            $codVuelo
        );

        $consultaVuelo->execute();

        $vuelo = $consultaVuelo
            ->get_result()
            ->fetch_assoc();


        // VALIDAR EXISTENCIA DEL VUELO

        if (!$vuelo) {

            throw new RuntimeException(
                "El vuelo no existe o ya no está disponible."
            );
        }


        // VALIDAR ASIENTOS DISPONIBLES

        if ($vuelo["asientosDisponibles"] < $cantidadPasajeros) {

            throw new RuntimeException(
                "No hay suficientes asientos disponibles."
            );
        }


        // =========================================
        // OBTENER DESCUENTO APROBADO
        // =========================================

        $descuento = obtenerDescuentoAprobado(
            $conexion,
            $vuelo["codAerolinea"]
        );


        // VALIDAR DESCUENTO

        if ($descuento < 0 || $descuento > 100) {

            throw new RuntimeException(
                "El descuento de la promoción no es válido."
            );
        }


        // =========================================
        // CALCULAR PRECIO CON DESCUENTO
        // =========================================

        // El precio base y la aerolínea provienen del vuelo bloqueado, nunca del POST.
        // Cada tramo consulta su propia promoción y guarda el importe final una sola vez.
        $precioFinal = calcularImporteReserva(
            $vuelo["precioVuelo"], $descuento, $cantidadPasajeros
        );

        if ($precioFinal > 99999999.99) {
            throw new RuntimeException('El importe total de la reserva supera el máximo permitido.');
        }

        $estado = "pendiente de pago";


        // =========================================
        // CREAR RESERVA
        // =========================================

        $consulta = $conexion->prepare(
            "INSERT INTO reservas
            (
                codUsuario,
                codVuelo,
                fechaReserva,
                estadoReserva,
                precioFinalReserva,
                cantidadPasajerosReserva
            )
            VALUES (?, ?, NOW(), ?, ?, ?)"
        );

        $consulta->bind_param(
            "iisdi",
            $codUsuario,
            $codVuelo,
            $estado,
            $precioFinal,
            $cantidadPasajeros
        );

        $consulta->execute();

        $codReserva = $conexion->insert_id;


        // =========================================
        // DESCONTAR ASIENTOS
        // =========================================

        $actualizarAsientos = $conexion->prepare(
            "UPDATE vuelos

             SET asientosDisponibles =
                 asientosDisponibles - ?

             WHERE codVuelo = ?
               AND asientosDisponibles >= ?"
        );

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


        $conexion->commit();


        return [
            "ok" => true,
            "codReserva" => $codReserva
        ];


    } catch (Throwable $e) {

        $conexion->rollback();

        return [
            "ok" => false,
            "mensaje" => get_class($e) === RuntimeException::class ? $e->getMessage() : "No se pudo completar la reserva."
        ];
    }
}