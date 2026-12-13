<?php

require_once __DIR__ . '/controlEnvios.php';

function claveFormulario(string $ruta): string {

    $id = $_GET['id']
        ?? $_GET['codVuelo']
        ?? $_POST['id']
        ?? $_POST['codNovedad']
        ?? $_POST['codVuelo']
        ?? '';

    return $ruta . ($id !== '' ? ':' . $id : '');
}


// Sólo datos de presentación.
// Nunca se vuelve a ejecutar un POST guardado.

function guardarFormulario(
    string $ruta,
    array $estado,
    array $campos
): void {

    iniciarControlEnvios();

    $datos = [];

    foreach ($campos as $campo) {

        // No guardar datos sensibles.

        if (preg_match(
            '/clave|contrasena|token|csrf|codigoVerificacion|numeroTarjeta|vencimiento|codigoSeguridad/i',
            $campo
        )) {
            continue;
        }

        if (isset($_POST[$campo])) {
            $datos[$campo] = $_POST[$campo];
        }
    }

    $_SESSION['formularios'][claveFormulario($ruta)] = [
        'datos' => $datos,
        'estado' => $estado,
        'creado' => time()
    ];
}


function prepararFormulario(string $ruta): void {

    iniciarControlEnvios();

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        return;
    }

    $flash = $_SESSION['formularios'][claveFormulario($ruta)] ?? [];

    unset($_SESSION['formularios'][claveFormulario($ruta)]);

    if (($flash['creado'] ?? 0) < time() - 900) {
        $flash = [];
    }

    // La solicitud sigue siendo GET.
    // Estos valores se usan sólo al dibujar los campos.

    $_POST = $flash['datos'] ?? [];

    $GLOBALS['estadoFormularios'][$ruta] =
        $flash['estado'] ?? [];
}


function terminarFormulario(
    string $ruta,
    array $estado,
    array $campos = [],
    array $contexto = []
): array {

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

        guardarFormulario($ruta, $estado, $campos);

        require_once __DIR__ . '/conexionBD.php';

        // Sólo identificadores de navegación explícitos.

        $contexto = array_intersect_key(
            $contexto,
            array_flip(['id', 'codVuelo'])
        );

        $url = urlApp($ruta)
            . ($contexto ? '?' . http_build_query($contexto) : '');

        header('Location: ' . $url, true, 303);

        exit;
    }

    $guardado = $GLOBALS['estadoFormularios'][$ruta] ?? [];

    unset($GLOBALS['estadoFormularios'][$ruta]);

    return array_replace(
        $estado,
        array_intersect_key($guardado, $estado)
    );
}