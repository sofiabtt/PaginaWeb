<?php
require_once __DIR__ . "/../php/validaciones.php";

// 1. CALCULAR EDAD (Validación estricta y segura en PHP)
function calcularEdad($fechaNacimiento)
{
    if (validarFecha($fechaNacimiento) !== "") {
        return false;
    }

    try {
        // Validar formato real AAAA-MM-DD (evita fechas inexistentes como 31 de febrero)
        $nacimiento = DateTime::createFromFormat('!Y-m-d', $fechaNacimiento);
        $hoy = new DateTime('today');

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


// OBTENER ERRORES INDIVIDUALES DE LOS PASAJEROS

function obtenerErroresPasajeros(
    $nombres,
    $apellidos,
    $emails,
    $fechas,
    $cantidad,
    bool $adultos
): array {

    $errores = [];

    if (!esEnteroEnRango($cantidad, $adultos ? 1 : 0, 10)) {
        return [
            "general" => "Cantidad de pasajeros inválida."
        ];
    }

    foreach ([$nombres, $apellidos, $emails, $fechas] as $lista) {

        if (
            !is_array($lista)
            || !array_is_list($lista)
            || count($lista) !== (int) $cantidad
        ) {
            return [
                "general" => "Los datos deben coincidir con la cantidad de pasajeros."
            ];
        }
    }

    for ($i = 0; $i < (int) $cantidad; $i++) {

        $nombre = obtenerTexto($nombres[$i]);
        $apellido = obtenerTexto($apellidos[$i]);
        $email = obtenerTexto($emails[$i]);
        $fecha = obtenerTexto($fechas[$i]);

        $edad = calcularEdad($fecha);

        $errorEdad = "";

        if ($edad === false) {

            $errorEdad = "Fecha de nacimiento inválida.";

        } elseif ($adultos && $edad < ($i === 0 ? 18 : 12)) {

            $errorEdad = $i === 0
                ? "El titular debe tener al menos 18 años."
                : "El acompañante adulto debe tener al menos 12 años.";

        } elseif (!$adultos && $edad >= 12) {

            $errorEdad = "El menor debe tener menos de 12 años.";

        }

        $errores[$i] = [
            "nombre" => $nombre === ""
                ? "Ingrese el nombre."
                : (validarNombrePasajero($nombre) !== ""
                    ? "Nombre inválido." : ""),

            "apellido" => $apellido === ""
                ? "Ingrese el apellido."
                : (validarNombrePasajero($apellido) !== ""
                    ? "Apellido inválido." : ""),

            "email" => $email === ""
                ? "Ingrese el correo."
                : (validarEmail($email, 254) !== ""
                    ? "Correo inválido." : ""),

            "fecha" => $fecha === ""
                ? "Ingrese la fecha de nacimiento."
                : $errorEdad
        ];

    }

    return $errores;
}


// VALIDAR TODOS LOS PASAJEROS

function validarPasajeros(
    $nombres,
    $apellidos,
    $emails,
    $fechas,
    $cantidad,
    bool $adultos
): string {

    $errores = obtenerErroresPasajeros(
        $nombres,
        $apellidos,
        $emails,
        $fechas,
        $cantidad,
        $adultos
    );

    if (isset($errores["general"])) {
        return $errores["general"];
    }

    $mensajes = [];

    foreach ($errores as $i => $campos) {

        $etiqueta = ($adultos ? "Adulto " : "Menor ") . ($i + 1);

        $mensajes[$etiqueta] = erroresCampos([
            "Nombre" => $campos["nombre"],
            "Apellido" => $campos["apellido"],
            "Correo" => $campos["email"],
            "Nacimiento" => $campos["fecha"]
        ]);

    }

    return erroresCampos($mensajes);
}

function validarAdultos($nombres, $apellidos, $emails, $fechas, $cantidad) {
    return validarPasajeros($nombres, $apellidos, $emails, $fechas, $cantidad, true);
}

function validarMenores($nombres, $apellidos, $emails, $fechas, $cantidad) {
    return validarPasajeros($nombres, $apellidos, $emails, $fechas, $cantidad, false);
}

// Validar antes de convertir: no aceptar decimales, exponentes, signos, arrays o booleanos.
function esEnteroReserva($valor, int $minimo, int $maximo): bool
{
    return esEnteroEnRango($valor, $minimo, $maximo);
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
    if (isset($datos['cantidadPasajeros']) && (
        !esEnteroEnRango($datos['cantidadPasajeros'], 1, 10)
        || (int) $datos['adultos'] + (int) $datos['menores'] !== (int) $datos['cantidadPasajeros']
    )) {
        return 'La suma de adultos y menores debe coincidir con la cantidad de pasajeros seleccionada.';
    }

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
    $error = erroresCampos([
        'Adultos' => validarAdultos($datos['nombreAdulto'], $datos['apellidoAdulto'],
            $datos['emailAdulto'], $datos['fechaAdulto'], (int) $datos['adultos']),
        'Menores' => validarMenores($datos['nombreMenor'] ?? [], $datos['apellidoMenor'] ?? [],
            $datos['emailMenor'] ?? [], $datos['fechaMenor'] ?? [], (int) $datos['menores'])
    ]);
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
        if (str_starts_with($campo, 'fecha') && $valor !== '' && (validarFecha($valor) !== '' || $valor < date('Y-m-d'))) {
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
        $reserva[$campo] = array_map('trim', $datos[$campo] ?? []);
    }
    $_SESSION['reservaTemporal'] = $reserva;
    return '';
}
