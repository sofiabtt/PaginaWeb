<?php

// OBTENER UN CAMPO DE TEXTO DE FORMA SEGURA

function obtenerTexto($valor) {
    return is_string($valor) ? trim($valor) : "";
}


// VALIDAR NOMBRE Y APELLIDO

function validarNombre($nombre, $maximo = 100) {
    if ($nombre === "") {
        return "Ingrese nombre y apellido *";
    }
    if (mb_strlen($nombre, "UTF-8") > $maximo) {
        return "Máximo $maximo caracteres *";
    }
    if (!preg_match(
        "/^[\p{L}]+(?:[-'’][\p{L}]+)*(?: +[\p{L}]+(?:[-'’][\p{L}]+)*)+$/u",
        $nombre
    )) {
        return "Ingrese nombre y apellido válidos *";
    }
    return "";
}


// VALIDAR EMAIL

function validarEmail($email, $maximo = 100) {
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
    if ($telefono === "") {
        return "Ingrese un teléfono *";
    }
    if (!preg_match('/^\+?[0-9]{6,15}$/D', $telefono)) {
        return "Ingrese un teléfono válido *";
    }
    return "";
}


// VALIDAR TEXTO OBLIGATORIO

function validarTexto($texto, $maximo) {
    if ($texto === "") {
        return "Complete este campo *";
    }
    if (mb_strlen($texto, "UTF-8") > $maximo) {
        return "Máximo $maximo caracteres *";
    }
    return "";
}


// VALIDAR NÚMERO ENTERO POSITIVO

function validarEnteroPositivo($valor, $maximo = 2147483647) {
    if (filter_var(
        $valor,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1,
                "max_range" => $maximo
            ]
        ]
    ) === false) {
        return "Ingrese un número entero válido *";
    }
    return "";
}


// VALIDAR FECHA

function validarFecha($fecha) {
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
    return preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $hora) ? "" : "Ingrese una hora válida *";
}

function validarPrecio($precio) {
    return preg_match('/^[0-9]{1,10}$/D', $precio) && (float) $precio > 0 ? "" : "Ingrese un precio entero positivo de hasta 10 dígitos *";
}

function validarIATA($iata) {
    return preg_match('/^[A-Z]{3}$/D', $iata) ? "" : "El código IATA debe tener exactamente 3 letras *";
}

function validarContrasena($clave, $minimo = 6, $complejidad = true) {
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

            //valida identificadores
            if ($campo === 'id' && (!is_string($valor) || validarEnteroPositivo($valor) !== '')) {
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
}
