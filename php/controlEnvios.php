<?php

// Cada formulario recibe un token de un solo uso, guardado en la sesión.
function iniciarControlEnvios() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function campoTokenFormulario() {
    iniciarControlEnvios();
    $ahora = time();

    foreach ($_SESSION['tokensFormulario'] ?? [] as $token => $fecha) {
        if ($fecha < $ahora - 7200) {
            unset($_SESSION['tokensFormulario'][$token]);
        }
    }

    $token = bin2hex(random_bytes(32));

    $_SESSION['tokensFormulario'][$token] = $ahora;

    return '<input type="hidden" name="tokenFormulario" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function controlarEnvioFormulario() {
    iniciarControlEnvios();

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $token = $_POST['tokenFormulario'] ?? '';

    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token) || !isset($_SESSION['tokensFormulario'][$token]) || $_SESSION['tokensFormulario'][$token] < time() - 7200) {
        require_once __DIR__ . '/mensajes.php';

        redirigirConMensaje(
            'aviso',
            'Formulario no disponible',
            'El formulario ya fue enviado, venció o no es válido. Volvé a cargar la página antes de intentarlo nuevamente.',
            'index.php',
            409
        );
    }
    // La sesión permanece bloqueada hasta finalizar la solicitud.
    unset($_SESSION['tokensFormulario'][$token], $_POST['tokenFormulario']);
}
