<?php

// OBTENER UN CAMPO DE TEXTO DE FORMA SEGURA

function obtenerTexto($valor) {
    return is_string($valor) ? trim($valor) : "";
}


// VALIDAR NOMBRE Y APELLIDO

function validarNombre($nombre, $maximo = 100) {
    if (!is_string($nombre)) return "Ingrese nombre y apellido válidos *";
    $nombre = trim($nombre);
    if ($nombre === "") {
        return "Ingrese nombre y apellido *";
    }
    if (mb_strlen($nombre, "UTF-8") > $maximo) {
        return "Máximo $maximo caracteres *";
    }
    if (!preg_match(
        "/^[\p{L}][\p{L}\p{M}]*(?:[-'’][\p{L}][\p{L}\p{M}]*)*(?: +[\p{L}][\p{L}\p{M}]*(?:[-'’][\p{L}][\p{L}\p{M}]*)*)+$/u",
        $nombre
    )) {
        return "Ingrese nombre y apellido válidos *";
    }
    return "";
}


function validarNombrePasajero($nombre): string {
    if (validarTexto($nombre, 100) !== '') return 'Ingrese un nombre de hasta 100 caracteres.';
    return preg_match("/^[\\p{L}][\\p{L}\\p{M}]*(?:(?: +|[-'’])[\\p{L}][\\p{L}\\p{M}]*)*$/u", $nombre)
        ? '' : 'Ingrese un nombre válido.';
}

// VALIDAR EMAIL

function validarEmail($email, $maximo = 100) {
    if (!is_string($email)) return "Ingrese un correo válido *";
    $email = trim($email);
    if ($email === "") {
        return "Ingrese un correo electrónico *";
    }
    if (mb_strlen($email, "UTF-8") > $maximo) {
        return "Máximo $maximo caracteres *";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Ingrese un correo válido *";
    }
    return "";
}


// VALIDAR TELÉFONO

function validarTelefono($telefono) {
    if (!is_string($telefono)) return "Ingrese un teléfono válido *";
    if ($telefono === "") {
        return "Ingrese un teléfono *";
    }
    if (!preg_match('/^\+?[1-9][0-9]{5,14}$/D', $telefono)) {
        return "Ingrese un teléfono válido *";
    }
    return "";
}


// VALIDAR TEXTO OBLIGATORIO

function validarTexto($texto, $maximo) {
    if (!is_string($texto) || !preg_match('//u', $texto) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texto)) return "Ingrese un texto válido *";
    $texto = trim($texto);
    if (preg_match('/^[\s\p{Z}]*$/u', $texto)) {
        return "Complete este campo *";
    }
    if (mb_strlen($texto, "UTF-8") > $maximo) {
        return "Máximo $maximo caracteres *";
    }
    return "";
}


// VALIDAR NÚMERO ENTERO POSITIVO

function validarEnteroPositivo($valor, $maximo = 2147483647) {
    return esEnteroEnRango($valor, 1, $maximo) ? '' : "Ingrese un número entero entre 1 y $maximo *";
}


// VALIDAR FECHA

function validarFecha($fecha) {
    if (!is_string($fecha)) return "Ingrese una fecha válida *";
    if ($fecha === "") {
        return "Seleccione una fecha *";
    }
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $fecha)) {
        return "Ingrese una fecha válida *";
    }
    $fechaConvertida = DateTime::createFromFormat("!Y-m-d", $fecha);
    if (
        !$fechaConvertida ||
        (int) substr($fecha, 0, 4) < 1000 ||
        $fechaConvertida->format("Y-m-d") !== $fecha
    ) {
        return "Ingrese una fecha válida *";
    }
    return "";
}

function validarHora($hora) {
    return is_string($hora) && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $hora) ? "" : "Ingrese una hora válida *";
}

function validarPrecio($precio) {
    return esEnteroEnRango($precio, 1, 9999999999) ? "" : "Ingrese un precio entero positivo de hasta 10 dígitos *";
}

function validarIATA($iata) {
    return is_string($iata) && preg_match('/^[A-Z]{3}$/D', $iata) ? "" : "El código IATA debe tener exactamente 3 letras *";
}

function validarContrasena($clave, $minimo = 6, $complejidad = true) {
    if (!is_string($clave) || trim($clave) === '' || !preg_match('//u', $clave)) return "Ingrese una contraseña válida *";
    if (mb_strlen($clave, "UTF-8") < $minimo) {
        return "La contraseña debe tener al menos $minimo caracteres *";
    }

    if (strlen($clave) > 72) {
        return "La contraseña es demasiado larga *";
    }

    if (strpos($clave, "\0") !== false) {
        return "La contraseña contiene caracteres no válidos *";
    }

    if ($complejidad && (!preg_match('/[A-Z]/', $clave) || !preg_match('/[0-9]/', $clave))) {
        return "Incluya al menos una letra mayúscula y un número *";
    }

    return "";
}

// Enteros canónicos: nunca convertir una entrada antes de comprobar su gramática.
function esEnteroEnRango($valor, int $minimo, int $maximo): bool {
    return (is_string($valor) || is_int($valor))
        && preg_match('/^(?:0|[1-9][0-9]*)$/D', (string) $valor)
        && filter_var($valor, FILTER_VALIDATE_INT, ['options' => [
            'min_range' => $minimo, 'max_range' => $maximo
        ]]) !== false;
}

function validarTelefonoInternacional($prefijo, $numero): string {
    return is_string($prefijo) && is_string($numero)
        && preg_match('/^\+[1-9][0-9]{0,2}$/D', $prefijo)
        && preg_match('/^[0-9]{6,14}$/D', $numero)
        && strlen($prefijo . $numero) <= 16
        ? '' : 'Ingrese un prefijo (+1 a +999) y un teléfono de 6 a 14 dígitos; máximo 15 dígitos en total *';
}

// Etiquetas fijas del servidor; se escapa el resultado completo en las vistas.
function erroresCampos(array $errores): string {
    $mensajes = [];
    foreach ($errores as $campo => $error) {
        if ($error !== '') $mensajes[] = $campo . ': ' . $error;
    }
    return implode(' ', $mensajes);
}

function validarImporteFiltro($valor): string {
    return is_string($valor) && preg_match('/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/D', $valor)
        && (float) $valor <= 9999999999 ? '' : 'Ingrese un precio entre 0 y 9999999999, con hasta dos decimales.';
}

function validarSalidaVuelo($fecha, $hora): string {
    if (validarFecha($fecha) !== '' || validarHora($hora) !== '') return 'Ingrese una fecha y hora de salida válidas.';
    return $fecha . ' ' . $hora . ':00' > date('Y-m-d H:i:s')
        ? '' : 'La fecha y hora de salida deben ser futuras.';
}

function validarAeropuerto($conexion, $valor): string {
    if (validarTexto($valor, 200) !== '') return 'Seleccione un aeropuerto válido (máximo 200 caracteres).';
    $stmt = $conexion->prepare("SELECT a.codAeropuerto FROM aeropuertos a
        INNER JOIN ciudades c ON a.codCiudad = c.codCiudad
        WHERE CONCAT(c.nombreCiudad, ' - ', a.codigoIATA, ' - ', a.nombreAeropuerto) = ?");
    $stmt->bind_param('s', $valor);
    $stmt->execute();
    $existe = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $existe ? '' : 'Seleccione un aeropuerto existente.';
}

function validarTarjetaSimulada($numero, $vencimiento, $codigo): string {
    $errores = [];

    $numero = is_string($numero) ? str_replace(' ', '', $numero) : '';

    if (!preg_match('/^[0-9]{16}$/D', $numero)) {
        $errores['Número de tarjeta'] = 'Ingrese los 16 dígitos de la tarjeta.';
    }

    if (!is_string($vencimiento) || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/D', $vencimiento, $partes)) {
        $errores['Vencimiento'] = 'Use MM/AA.';
    } elseif ('20' . $partes[2] . '-' . $partes[1] < date('Y-m')) {
        $errores['Vencimiento'] = 'La tarjeta está vencida.';
    }

    if (!is_string($codigo) || !preg_match('/^[0-9]{3,4}$/D', $codigo)) {
        $errores['Código de seguridad'] = 'Ingrese 3 o 4 dígitos.';
    }

    return erroresCampos($errores);
}

function primerError(...$errores) {
    foreach ($errores as $error) {
        if ($error !== "") return $error;
    }
    return "";
}

function validarCodigoExistente($conexion, $codigo, $tipo) {
    if (validarEnteroPositivo($codigo) !== "") return "Seleccione una opción válida *";
    $consultas = [
        "pais" => "SELECT codPais FROM paises WHERE codPais = ?",
        "aerolinea" => "SELECT codAerolinea FROM aerolineas WHERE codAerolinea = ? AND activoAerolinea = 1"
    ];
    if (!isset($consultas[$tipo])) return "Seleccione una opción válida *";
    $stmt = $conexion->prepare($consultas[$tipo]);
    $id = (int) $codigo;
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $existe = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $existe ? "" : "Seleccione una opción válida *";
}


function validarEstructuraSolicitud() {
    $listas = in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['vueloElegido.php', 'guardarReservaTemporal.php'], true)
        ? [
            'nombreAdulto', 
            'apellidoAdulto', 
            'emailAdulto', 
            'fechaAdulto', 
            'nombreMenor', 
            'apellidoMenor', 
            'emailMenor', 
            'fechaMenor'
            ] : [];

    foreach ([$_GET, $_POST] as $indice => $datos) {
        foreach ($datos as $campo => $valor) {

            if ($campo === 'cantidadPasajeros' && !esEnteroEnRango($valor, 1, 10)) {
                require_once __DIR__ . '/mensajes.php';
                redirigirConMensaje('error', 'Cantidad inválida', 'Seleccione entre 1 y 10 pasajeros.', 'index.php', 400);
            }

            //valida identificadores
            if ((in_array($campo, ['id', 'codVuelo', 'codNovedad', 'codPromocion', 'codUsuario', 'reserva', 'reservaIda', 'pagina', 'pag', 'paginaIda', 'paginaVuelta', 'paginaReservas', 'paginaVuelos'], true))
                && !esEnteroEnRango($valor, in_array($campo, ['reserva', 'reservaIda'], true) ? 0 : 1, 2147483647)) {
                require_once __DIR__ . '/mensajes.php';

                redirigirConMensaje(
                    'error',
                    'Solicitud inválida',
                    'El identificador proporcionado no es válido.',
                    'index.php',
                    400
                );
            }

            //valida listas de pasajeros
            if ($indice === 1 && in_array($campo, $listas, true) && (!is_array($valor) || !array_is_list($valor) || count($valor) > 10)) {
                require_once __DIR__ . '/mensajes.php';

                redirigirConMensaje(
                    'error',
                    'Datos de pasajeros inválidos',
                    'Los datos enviados para los pasajeros no tienen un formato válido.',
                    'index.php',
                    400
                );
            }

            //valida cada elemento de las listas 
            if (is_array($valor) && $indice === 1 && in_array($campo, $listas, true) && count($valor) <= 10) {
                foreach ($valor as $elemento) {
                    if (!is_string($elemento) || strlen($elemento) > 1000 || !preg_match('//u', $elemento) || strpos($elemento, "\0") !== false) {
                        require_once __DIR__ . '/mensajes.php';

                        redirigirConMensaje(
                            'error',
                            'Datos de pasajeros inválidos',
                            'Uno o más datos de los pasajeros no son válidos.',
                            'index.php',
                            400
                        );
                    }
                }
            } elseif (!is_string($valor) || strlen($valor) > 20000 || strpos($valor, "\0") !== false || !preg_match('//u', $valor)) {
                require_once __DIR__ . '/mensajes.php';

                redirigirConMensaje(
                    'error',
                    'Solicitud inválida',
                    'Los datos enviados no tienen un formato válido.',
                    'index.php',
                    400
                );
            }
        }
    }
    $errorFiltros = errorFiltros($_GET);
    if ($errorFiltros !== '') {
        require_once __DIR__ . '/mensajes.php';
        redirigirConMensaje('error', 'Filtros inválidos', $errorFiltros, 'index.php', 400);
    }
}


// Filtros GET legítimos: se validan antes de construir consultas o convertir números.
function errorFiltros(array $datos): string {
    $errores = [];
    foreach (['origen', 'destino', 'buscar', 'busqueda'] as $campo) {
        if (isset($datos[$campo]) && (!is_string($datos[$campo]) || mb_strlen($datos[$campo]) > 200)) {
            $errores[$campo] = 'Máximo 200 caracteres.';
        }
    }
    foreach (['fecha', 'fechaIda', 'fechaVuelta', 'desde', 'hasta'] as $campo) {
        if (!isset($datos[$campo]) || $datos[$campo] === '') continue;
        $errores[$campo] = validarFecha($datos[$campo]);
        if ($errores[$campo] === '' && in_array($campo, ['fecha', 'fechaIda', 'fechaVuelta'], true)
            && $datos[$campo] < date('Y-m-d')) $errores[$campo] = 'Seleccione una fecha actual o futura.';
    }
    if (!empty($datos['desde']) && !empty($datos['hasta']) && $datos['desde'] > $datos['hasta']) {
        $errores['Período'] = 'La fecha desde no puede ser posterior a la fecha hasta.';
    }
    // Se conserva la regla de Nuvia: regreso en una fecha posterior a la ida.
    if (!empty($datos['fechaIda']) && !empty($datos['fechaVuelta']) && $datos['fechaVuelta'] <= $datos['fechaIda']) {
        $errores['Regreso'] = 'La vuelta debe ser posterior a la ida.';
    }
    foreach (['precioMin', 'precioMax'] as $campo) {
        if (isset($datos[$campo]) && $datos[$campo] !== '') $errores[$campo] = validarImporteFiltro($datos[$campo]);
    }
    if (isset($datos['precioMin'], $datos['precioMax']) && $datos['precioMin'] !== '' && $datos['precioMax'] !== ''
        && validarImporteFiltro($datos['precioMin']) === '' && validarImporteFiltro($datos['precioMax']) === ''
        && (float) $datos['precioMin'] > (float) $datos['precioMax']) $errores['Precio'] = 'El mínimo no puede superar al máximo.';
    if (isset($datos['aerolinea']) && $datos['aerolinea'] !== '' && !esEnteroEnRango($datos['aerolinea'], 0, 2147483647)) {
        $errores['Aerolínea'] = 'Seleccione una aerolínea válida.';
    }
    foreach ([
        'tipoViaje' => ['soloIda', 'idaVuelta'], 'tramo' => ['ida', 'vuelta'],
        'etapa' => ['', 'vuelta'], 'horario' => ['', 'manana', 'tarde', 'noche'],
        'orden' => ['hora', 'precio_asc', 'precio_desc'],
        'rol' => ['', 'usuario', 'ceo', 'administrador']
    ] as $campo => $opciones) {
        if (isset($datos[$campo]) && !in_array($datos[$campo], $opciones, true)) $errores[$campo] = 'Seleccione una opción válida.';
    }
    if (
        isset($datos['estadoCuenta'])
        && !in_array(
            $datos['estadoCuenta'],
            [
                '',
                'verificado',
                'pendiente',
                'vencido',
                'inactivo'
            ],
            true
        )
    ) {
        $errores['Estado de cuenta'] =
            'Seleccione un estado válido.';
    }
    if (
        isset($datos['estadoVuelo'])
        && !in_array(
            $datos['estadoVuelo'],
            [
                '',
                'disponible',
                'agotado',
                'finalizado',
                'baja',
                'no_disponible'
            ],
            true
        )
    ) {
        $errores['Estado del vuelo'] =
            'Seleccione un estado válido.';
    }
    return erroresCampos($errores);
}


function parametrosNavegacion(): array
{
    return array_intersect_key($_GET, array_flip([

        'pagina',
        'pag',
        'paginaIda',
        'paginaVuelta',
        'paginaReservas',
        'paginaVuelos',

        'id',
        'codVuelo',
        'reserva',
        'reservaIda',
        'desdeReserva',
        'cantidadPasajeros',
        'tipoViaje',
        'tramo',
        'etapa',

        'origen',
        'destino',
        'fecha',
        'fechaIda',
        'fechaVuelta',
        'desde',
        'hasta',

        'buscar',
        'busqueda',
        'aerolinea',
        'precioMin',
        'precioMax',
        'horario',
        'orden',
        'estado',
        'rol',
        'imprimir',
        'estadoCuenta',
        'estadoVuelo'


    ]));
}
