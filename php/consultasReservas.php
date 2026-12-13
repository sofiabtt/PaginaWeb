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
            "SELECT r.codReserva,
                    r.codVuelo,
                    r.cantidadPasajerosReserva
             FROM reservas r
             LEFT JOIN reservas ida ON ida.codReserva = r.codReservaIda AND ida.codUsuario = r.codUsuario
             WHERE r.estadoReserva = 'pendiente de pago'
               AND COALESCE(ida.fechaReserva, r.fechaReserva) <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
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
                r.codReservaIda, r.tramoReserva,
                COALESCE(ida.fechaReserva, r.fechaReserva) AS inicioPlazoPago,
                (COALESCE(ida.fechaReserva, r.fechaReserva) > DATE_SUB(NOW(), INTERVAL 30 MINUTE)) AS plazoVigente,
                r.estadoReserva,
                v.origenVuelo,
                v.destinoVuelo,
                v.fechaSalidaVuelo,
                v.horaSalidaVuelo,
                r.precioFinalReserva,
                a.nombreAerolinea
         FROM reservas r
          LEFT JOIN reservas ida ON ida.codReserva = r.codReservaIda AND ida.codUsuario = r.codUsuario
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
                r.codReservaIda, r.tramoReserva,
                COALESCE(ida.fechaReserva, r.fechaReserva) AS inicioPlazoPago,
                (COALESCE(ida.fechaReserva, r.fechaReserva) > DATE_SUB(NOW(), INTERVAL 30 MINUTE)) AS plazoVigente,
            r.estadoReserva,
            r.precioFinalReserva,
            v.codVuelo,
            v.origenVuelo,
            v.destinoVuelo,
            v.fechaSalidaVuelo,
            v.horaSalidaVuelo,
            a.nombreAerolinea
         FROM reservas r
          LEFT JOIN reservas ida ON ida.codReserva = r.codReservaIda AND ida.codUsuario = r.codUsuario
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


// Obtener todos los tramos vinculados a una reserva del usuario.
function obtenerTramosReserva($conexion, $codReserva, $codUsuario)
{
    $base = obtenerDetalleReserva($conexion, $codReserva, $codUsuario);
    if (!$base) return [];
    if ($base['codReservaIda'] === null) return [$base];
    $grupo = (int) $base['codReservaIda'];
    $q = $conexion->prepare("SELECT codReserva FROM reservas
        WHERE codUsuario = ? AND codReservaIda = ? ORDER BY codReserva");
    $q->bind_param('ii', $codUsuario, $grupo);
    $q->execute();
    $filas = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $q->close();
    return array_map(fn($f) => obtenerDetalleReserva($conexion, (int)$f['codReserva'], $codUsuario), $filas);
}

// Bloquear el grupo completo antes de cualquier cambio. La relación viene de la BD.
function modificarEstadoViaje($conexion, $codReserva, $codUsuario, $confirmar)
{
    exigirPostCsrf();
    $conexion->begin_transaction();
    try {
        $q = $conexion->prepare("SELECT codReserva, codReservaIda FROM reservas
            WHERE codReserva = ? AND codUsuario = ?");
        $q->bind_param('ii', $codReserva, $codUsuario);
        $q->execute();
        $base = $q->get_result()->fetch_assoc();
        $q->close();
        if (!$base) throw new RuntimeException('Reserva inexistente.');
        $grupo = $base['codReservaIda'];
        $clave = (int) ($grupo ?? $codReserva);
        $condicion = $grupo === null ? 'r.codReserva = ?' : 'r.codReservaIda = ?';
        $q = $conexion->prepare("SELECT r.codReserva, r.codVuelo, r.estadoReserva,
            r.tramoReserva, r.cantidadPasajerosReserva,
            (r.fechaReserva > DATE_SUB(NOW(), INTERVAL 30 MINUTE)) AS vigente,
            (TIMESTAMP(v.fechaSalidaVuelo, v.horaSalidaVuelo) >= DATE_ADD(NOW(), INTERVAL 72 HOUR)) AS cancelable,
            (TIMESTAMP(v.fechaSalidaVuelo, v.horaSalidaVuelo) > NOW()) AS futuro
            FROM reservas r JOIN vuelos v ON v.codVuelo = r.codVuelo
            WHERE r.codUsuario = ? AND $condicion ORDER BY r.codReserva FOR UPDATE");
        $q->bind_param('ii', $codUsuario, $clave);
        $q->execute();
        $filas = $q->get_result()->fetch_all(MYSQLI_ASSOC);
        $q->close();
        if (!$filas || ($confirmar && (count($filas) > 2 || (count($filas) === 1 && $filas[0]['tramoReserva'] === 'vuelta')))) {
            throw new RuntimeException('Viaje incompleto.');
        }
        foreach ($filas as $fila) {
            if ($fila['estadoReserva'] !== 'pendiente de pago' ||
                ($confirmar && (!$fila['vigente'] || !$fila['futuro'])) ||
                (!$confirmar && !$fila['cancelable'])) {
                throw new RuntimeException('El viaje no está disponible para esta operación.');
            }
        }
        $estado = $confirmar ? 'confirmada' : 'cancelada';
        $actualizar = $conexion->prepare("UPDATE reservas SET estadoReserva = ?
            WHERE codReserva = ? AND codUsuario = ? AND estadoReserva = 'pendiente de pago'");
        foreach ($filas as $fila) {
            $codigo = (int)$fila['codReserva'];
            $actualizar->bind_param('sii', $estado, $codigo, $codUsuario);
            $actualizar->execute();
            if ($actualizar->affected_rows !== 1) throw new RuntimeException('Estado modificado.');
            if (!$confirmar) {
                $devolver = $conexion->prepare("UPDATE vuelos SET asientosDisponibles = asientosDisponibles + ? WHERE codVuelo = ?");
                $cantidad = (int)$fila['cantidadPasajerosReserva'];
                $vuelo = (int)$fila['codVuelo'];
                $devolver->bind_param('ii', $cantidad, $vuelo);
                $devolver->execute();
                if ($devolver->affected_rows !== 1) throw new RuntimeException('No se devolvieron los asientos.');
                $devolver->close();
            }
        }
        $actualizar->close();
        // Una ida pagada sin vuelta pasa a ser una reserva de solo ida.
        if ($confirmar && count($filas) === 1 && $filas[0]['tramoReserva'] === 'ida') {
            $convertir = $conexion->prepare("UPDATE reservas SET codReservaIda = NULL, tramoReserva = 'soloIda' WHERE codReserva = ? AND codUsuario = ?");
            $convertir->bind_param('ii', $codReserva, $codUsuario);
            $convertir->execute();
            if ($convertir->affected_rows !== 1) throw new RuntimeException('No se pudo convertir la reserva.');
            $convertir->close();
        }
        $conexion->commit();
        return true;
    } catch (Throwable $e) {
        $conexion->rollback();
        return false;
    }
}

function confirmarReserva($conexion, $codReserva, $codUsuario)
{
    exigirPostCsrf();
    if (!cancelarReservasVencidas($conexion)) return false;
    return modificarEstadoViaje($conexion, $codReserva, $codUsuario, true);
}

function cancelarReserva($conexion, $codReserva, $codUsuario)
{
    return modificarEstadoViaje($conexion, $codReserva, $codUsuario, false);
}


// CREAR RESERVA

function crearReserva(
    $conexion,
    $codUsuario,
    $codVuelo,
    $adultos,
    $menores = 0,
    $tipoViaje = "soloIda",
    $tramo = "ida",
    $reservaIda = 0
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

        $grupo = null;
        $tramoGuardado = 'soloIda';
        $ida = null;
        if ($tipoViaje === 'idaVuelta') {
            if (!in_array($tramo, ['ida', 'vuelta'], true)) throw new RuntimeException('Tramo inválido.');
            $tramoGuardado = $tramo;
            if ($tramo === 'vuelta') {
                $grupo = (int)$reservaIda;
                $q = $conexion->prepare("SELECT r.codReserva, r.cantidadPasajerosReserva,
                    v.origenVuelo, v.destinoVuelo, v.fechaSalidaVuelo, v.horaSalidaVuelo
                    FROM reservas r JOIN vuelos v ON v.codVuelo = r.codVuelo
                    WHERE r.codReserva = ? AND r.codUsuario = ? AND r.codReservaIda = r.codReserva
                    AND r.tramoReserva = 'ida' AND r.estadoReserva = 'pendiente de pago'
                    AND r.fechaReserva > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                    AND TIMESTAMP(v.fechaSalidaVuelo, v.horaSalidaVuelo) > NOW() FOR UPDATE");
                $q->bind_param('ii', $grupo, $codUsuario);
                $q->execute();
                $ida = $q->get_result()->fetch_assoc();
                $q->close();
                if (!$ida || (int)$ida['cantidadPasajerosReserva'] !== $cantidadPasajeros) {
                    throw new RuntimeException('La ida venció o no coincide la cantidad de pasajeros.');
                }
            }
        } elseif ($tipoViaje !== 'soloIda') {
            throw new RuntimeException('Tipo de viaje inválido.');
        }

        // OBTENER Y BLOQUEAR EL VUELO

        $consultaVuelo = $conexion->prepare(
            "SELECT
                v.precioVuelo,
                v.asientosDisponibles,
                v.codAerolinea, v.origenVuelo, v.destinoVuelo, v.fechaSalidaVuelo, v.horaSalidaVuelo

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


        if ($ida && ($ida['origenVuelo'] !== $vuelo['destinoVuelo'] ||
            $ida['destinoVuelo'] !== $vuelo['origenVuelo'] ||
            ($vuelo['fechaSalidaVuelo'].' '.$vuelo['horaSalidaVuelo']) <= ($ida['fechaSalidaVuelo'].' '.$ida['horaSalidaVuelo']))) {
            throw new RuntimeException('La vuelta no corresponde al viaje de ida.');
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
                cantidadPasajerosReserva, codReservaIda, tramoReserva
            )
            VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)"
        );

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

        $codReserva = $conexion->insert_id;
        if ($tramoGuardado === "ida") {
            $q = $conexion->prepare("UPDATE reservas SET codReservaIda = codReserva WHERE codReserva = ?");
            $q->bind_param("i", $codReserva);
            $q->execute();
            $q->close();
        }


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