<?php

// Hash ficticio bcrypt con el mismo costo que PASSWORD_DEFAULT en PHP 8.3.
// Nunca generar hashes dentro del camino de cuenta inexistente.
const HASH_INGRESO_FICTICIO = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

function comprobarCredenciales(?array $usuario, string $correo, string $clave, ?int $inicio = null): bool
{
    $inicio ??= hrtime(true);
    $hash = $usuario['claveUsuario'] ?? '';
    $datosValidos = filter_var($correo, FILTER_VALIDATE_EMAIL) !== false
        && strlen($correo) <= 100 && $clave !== '' && strlen($clave) <= 72
        && strpos($clave, "\0") === false;
    // Verificar siempre, incluso sin cuenta, sin clave o con una clave demasiado larga.
    $coincide = password_verify(
        $datosValidos ? $clave : 'credencial-invalida',
        $hash !== '' ? $hash : HASH_INGRESO_FICTICIO
    );
    $valido = $datosValidos && $coincide && $usuario
        && (int) $usuario['activoUsuario'] === 1
        && (int) $usuario['verificado'] === 1;

    // Igualar también hashes antiguos (costo 10) y actuales (costo 12).
    // Complementa el hash ficticio; no depende de la existencia o estado de la cuenta.
    $restante = 600000 - (int) ((hrtime(true) - $inicio) / 1000);
    if ($restante > 0) {
        usleep($restante);
    }
    return (bool) $valido;
}
