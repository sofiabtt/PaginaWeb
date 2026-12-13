<?php

// Intercambia el enlace de correo por una autorización limitada a esta sesión.
// El token recibido nunca se conserva en formularios, flashes ni redirecciones.

function autorizarEnlaceCuenta($conexion, string $uso, string $ruta): ?array {

    switch ($uso) {

        case 'recuperacion':

            $columna = 'tokenRecuperacion';
            $vencimiento = 'expiracionTokenRecuperacion';
            $condicion = '';

            break;

        case 'claveCeo':

            $columna = 'tokenVerificacion';
            $vencimiento = 'fechaVerificacion';
            $condicion = " AND tipoUsuario = 'ceo' AND activoUsuario = 1";

            break;

        case 'verificacionUsuario':

            $columna = 'tokenVerificacion';
            $vencimiento = 'fechaVerificacion';
            $condicion = " AND tipoUsuario = 'usuario' AND verificado = 0";

            break;

        default:

            return null;

    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');

    if (
        ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
        && isset($_GET['token'])
    ) {

        unset($_SESSION['autorizacionesCuenta'][$uso]);

        $token = $_GET['token'];

        if (
            is_string($token)
            && preg_match('/^[a-f0-9]{64}$/D', $token)
        ) {

            $stmt = $conexion->prepare(
                "SELECT codUsuario, $vencimiento AS vence
                 FROM usuarios
                 WHERE $columna = ?
                 AND $vencimiento > NOW()
                 $condicion"
            );

            $stmt->bind_param('s', $token);
            $stmt->execute();

            $fila = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if ($fila) {

                $_SESSION['autorizacionesCuenta'][$uso] = [
                    'id' => $fila['codUsuario'],
                    'huella' => hash('sha256', $token),
                    'vence' => $fila['vence']
                ];

            }

        }

        header('Location: ' . urlApp($ruta), true, 303);
        exit;

    }

    $permiso = $_SESSION['autorizacionesCuenta'][$uso] ?? null;

    if (!$permiso || $permiso['vence'] <= date('Y-m-d H:i:s')) {

        unset($_SESSION['autorizacionesCuenta'][$uso]);

        return null;

    }

    $stmt = $conexion->prepare(
        "SELECT codUsuario, nombreUsuario, emailUsuario,
                $columna AS secreto
         FROM usuarios
         WHERE codUsuario = ?
         AND $vencimiento > NOW()
         $condicion"
    );

    $stmt->bind_param('i', $permiso['id']);
    $stmt->execute();

    $fila = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        !$fila
        || !is_string($fila['secreto'])
        || !hash_equals(
            $permiso['huella'],
            hash('sha256', $fila['secreto'])
        )
    ) {

        unset($_SESSION['autorizacionesCuenta'][$uso]);

        return null;

    }

    unset($fila['secreto']);

    return $fila;

}