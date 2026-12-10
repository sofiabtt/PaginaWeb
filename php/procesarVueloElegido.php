<?php
require_once __DIR__ . "/../php/validaciones.php";

// 1. CALCULAR EDAD (Validación estricta y segura en PHP)
function calcularEdad($fechaNacimiento)
{
    if (empty($fechaNacimiento)) {
        return false;
    }

    try {
        // Validar formato real AAAA-MM-DD (evita fechas inexistentes como 31 de febrero)
        $nacimiento = DateTime::createFromFormat('Y-m-d', $fechaNacimiento);
        $hoy = new DateTime();

        if (!$nacimiento || $nacimiento->format('Y-m-d') !== $fechaNacimiento) {
            return false;
        }

        // Si la fecha es posterior a hoy (fecha futura), es inválida
        if ($nacimiento > $hoy) {
            return false;
        }

        $edad = $hoy->diff($nacimiento)->y;

        // No puede tener más de 115 años (fecha incoherente)
        if ($edad > 115) {
            return false;
        }

        return $edad;

    } catch (Exception $e) {
        return false;
    }
}


// RECUPERAR VALOR DE UN ARRAY
function valorArray($array, $indice)
{
    return htmlspecialchars($array[$indice] ?? "");
}


// 2. VALIDAR ADULTOS
function validarAdultos(
    $nombres,
    $apellidos,
    $emails,
    $fechas,
    $cantidad
) {
    for ($i = 0; $i < $cantidad; $i++) {
        $nombre   = trim($nombres[$i] ?? "");
        $apellido = trim($apellidos[$i] ?? "");
        $email    = trim($emails[$i] ?? "");
        $fecha    = trim($fechas[$i] ?? "");

        // Campos vacíos
        if ($nombre === "" || $apellido === "" || $email === "" || $fecha === "") {
            return "Completá todos los datos de los pasajeros adultos.";
        }

        // Email válido
        if (validarEmail($email, 254) !== "") {
            return "Ingresá un correo electrónico válido.";
        }

        if (validarNombre($nombre . " " . $apellido, 200) !== "" || mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100) {
            return "Ingresá nombres y apellidos válidos.";
        }

        // Validación de fecha y edad
        $edad = calcularEdad($fecha);

        if ($edad === false) {
            return "La fecha de nacimiento de uno de los adultos no es válida o es una fecha futura.";
        }

        // El pasajero titular (el primero) debe ser mayor de 18 años
        if ($i === 0 && $edad < 18) {
            return "El pasajero principal de la reserva debe ser mayor de 18 años.";
        }

        // Los adultos acompañantes deben tener al menos 12 años
        if ($edad < 12) {
            return "Uno de los pasajeros cargados como adulto tiene menos de 12 años.";
        }
    }

    return "";
}


// 3. VALIDAR MENORES
function validarMenores(
    $nombres,
    $apellidos,
    $emails,
    $fechas,
    $cantidad
) {
    for ($i = 0; $i < $cantidad; $i++) {
        $nombre   = trim($nombres[$i] ?? "");
        $apellido = trim($apellidos[$i] ?? "");
        $email    = trim($emails[$i] ?? "");
        $fecha    = trim($fechas[$i] ?? "");

        // Campos vacíos
        if ($nombre === "" || $apellido === "" || $email === "" || $fecha === "") {
            return "Completá todos los datos de los pasajeros menores.";
        }

        // Email
        if (validarEmail($email, 254) !== "") {
            return "Ingresá un correo electrónico válido.";
        }

        if (validarNombre($nombre . " " . $apellido, 200) !== "" || mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100) {
            return "Ingresá nombres y apellidos válidos.";
        }

        // Validación de fecha y edad
        $edad = calcularEdad($fecha);

        if ($edad === false) {
            return "La fecha de nacimiento de uno de los menores no es válida o es una fecha futura.";
        }

        // Menor de 12 años
        if ($edad >= 12) {
            return "Uno de los pasajeros cargados como menor tiene 12 años o más (debe cargarse como adulto).";
        }
    }

    return "";
}

// Validar antes de convertir: no aceptar decimales, exponentes, signos, arrays o booleanos.
function esEnteroReserva($valor, int $minimo, int $maximo): bool
{
    return (is_int($valor) || is_string($valor))
        && preg_match('/^(?:0|[1-9][0-9]*)$/D', (string) $valor)
        && filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimo, 'max_range' => $maximo]
        ]) !== false;
}

function validarCantidadesReserva($adultos, $menores): string
{
    if (!esEnteroReserva($adultos, 1, 10) || !esEnteroReserva($menores, 0, 10)
        || (int) $adultos + (int) $menores > 10) {
        return 'La reserva debe tener al menos un adulto y como máximo 10 pasajeros, con cantidades enteras no negativas.';
    }
    return '';
}

function validarDatosReserva($datos): string
{
    if (!is_array($datos) || !esEnteroReserva($datos['codVuelo'] ?? null, 1, 2147483647)) {
        return 'El vuelo seleccionado no es válido.';
    }
    $error = validarCantidadesReserva($datos['adultos'] ?? null, $datos['menores'] ?? null);
    if ($error !== '') return $error;

    foreach (['Adulto' => (int) $datos['adultos'], 'Menor' => (int) $datos['menores']] as $tipo => $cantidad) {
        foreach (['nombre', 'apellido', 'email', 'fecha'] as $campo) {
            $lista = $datos[$campo . $tipo] ?? [];
            if (!is_array($lista) || !array_is_list($lista) || count($lista) !== $cantidad) {
                return 'Los datos deben coincidir con la cantidad de pasajeros.';
            }
            foreach ($lista as $valor) {
                if (!is_string($valor) || strlen($valor) > 1000
                    || strpos($valor, "\0") !== false || !preg_match('//u', $valor)) {
                    return 'Los datos de los pasajeros no son válidos.';
                }
            }
        }
    }
    $error = validarAdultos($datos['nombreAdulto'], $datos['apellidoAdulto'],
        $datos['emailAdulto'], $datos['fechaAdulto'], (int) $datos['adultos']);
    if ($error !== '') return $error;
    $error = validarMenores($datos['nombreMenor'] ?? [], $datos['apellidoMenor'] ?? [],
        $datos['emailMenor'] ?? [], $datos['fechaMenor'] ?? [], (int) $datos['menores']);
    if ($error !== '') return $error;

    $tipoViaje = $datos['tipoViaje'] ?? 'soloIda';
    $tramo = $datos['tramo'] ?? 'ida';
    if (!in_array($tipoViaje, ['soloIda', 'idaVuelta'], true)
        || !in_array($tramo, ['ida', 'vuelta'], true)
        || ($tipoViaje === 'soloIda' && $tramo !== 'ida')
        || !esEnteroReserva($datos['reservaIda'] ?? 0, $tramo === 'vuelta' ? 1 : 0, 2147483647)) {
        return 'El tipo de viaje o el tramo no es válido.';
    }
    foreach (['origen', 'destino', 'fechaIda', 'fechaVuelta'] as $campo) {
        $valor = $datos[$campo] ?? '';
        if (!is_string($valor) || mb_strlen($valor) > 200 || strpos($valor, "\0") !== false) {
            return 'Los datos del viaje no son válidos.';
        }
        if (str_starts_with($campo, 'fecha') && $valor !== '' && validarFecha($valor) !== '') {
            return 'Las fechas del viaje no son válidas.';
        }
    }
    if (($datos['fechaIda'] ?? '') !== '' && ($datos['fechaVuelta'] ?? '') !== ''
        && $datos['fechaVuelta'] <= $datos['fechaIda']) {
        return 'La vuelta debe ser posterior a la ida.';
    }
    return '';
}

// Consulta de solo lectura al guardar el borrador. La compra vuelve a comprobar
// disponibilidad bajo bloqueo, porque los asientos pueden cambiar entre pasos.
function validarDisponibilidadReserva($conexion, array $datos): string
{
    $consulta = $conexion->prepare(
        'SELECT v.asientosDisponibles FROM vuelos v
         INNER JOIN aerolineas a ON a.codAerolinea = v.codAerolinea
         WHERE v.codVuelo = ? AND v.activoVuelo = 1 AND a.activoAerolinea = 1
           AND TIMESTAMP(v.fechaSalidaVuelo, v.horaSalidaVuelo) > NOW()'
    );
    $id = (int) $datos['codVuelo'];
    $consulta->bind_param('i', $id);
    $consulta->execute();
    $vuelo = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if (!$vuelo) return 'El vuelo no existe o ya no está disponible.';
    if ((int) $datos['adultos'] + (int) $datos['menores'] > (int) $vuelo['asientosDisponibles']) {
        return 'No hay suficientes asientos disponibles.';
    }
    return '';
}

// Guardar únicamente datos validados y normalizados, sin copiar precio/descuento del POST.
function guardarReservaTemporal($conexion, array $datos): string
{
    $error = validarDatosReserva($datos);
    if ($error !== '') return $error;
    $error = validarDisponibilidadReserva($conexion, $datos);
    if ($error !== '') return $error;

    $reserva = [
        'codVuelo' => (int) $datos['codVuelo'],
        'adultos' => (int) $datos['adultos'],
        'menores' => (int) $datos['menores'],
        'tipoViaje' => $datos['tipoViaje'] ?? 'soloIda',
        'tramo' => $datos['tramo'] ?? 'ida',
        'reservaIda' => (int) ($datos['reservaIda'] ?? 0),
    ];
    foreach (['origen', 'destino', 'fechaIda', 'fechaVuelta'] as $campo) {
        $reserva[$campo] = $datos[$campo] ?? '';
    }
    foreach (['nombreAdulto', 'apellidoAdulto', 'emailAdulto', 'fechaAdulto',
              'nombreMenor', 'apellidoMenor', 'emailMenor', 'fechaMenor'] as $campo) {
        $reserva[$campo] = $datos[$campo] ?? [];
    }
    $_SESSION['reservaTemporal'] = $reserva;
    return '';
}
