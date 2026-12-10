<?php

// CSRF por sesión y protección adicional contra envíos duplicados.

function tokenCsrf(): string {
    iniciarControlEnvios();

    if (empty($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrfToken'];
}

function campoCsrf(): string {
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function validarCsrf(): void {
    iniciarControlEnvios();

    $token = $_POST['csrf'] ?? null;

    if (
        !is_string($token) ||
        !isset($_SESSION['csrfToken']) ||
        !hash_equals($_SESSION['csrfToken'], $token)
    ) {
        http_response_code(403);
        exit('Solicitud inválida. Recargá el formulario e intentá nuevamente.');
    }
}

function exigirPostCsrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Esta operación requiere POST.');
    }

    validarCsrf();
}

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

    return campoCsrf() . '<input type="hidden" name="tokenFormulario" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function controlarEnvioFormulario() {
    static $controlado = false;

    iniciarControlEnvios();

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    validarCsrf();

    if ($controlado) {
        return;
    }

    $token = $_POST['tokenFormulario'] ?? '';

    if (
        !is_string($token) ||
        !preg_match('/^[a-f0-9]{64}$/D', $token) ||
        !isset($_SESSION['tokensFormulario'][$token]) ||
        $_SESSION['tokensFormulario'][$token] < time() - 7200
    ) {
        require_once __DIR__ . '/mensajes.php';

        redirigirConMensaje(
            'aviso',
            'Formulario no disponible',
            'El formulario ya fue enviado, venció o no es válido. Volvé a cargar la página antes de intentarlo nuevamente.',
            'index.php',
            409
        );

        exit;
    }

    // La sesión permanece bloqueada hasta finalizar la solicitud.
    unset($_SESSION['tokensFormulario'][$token], $_POST['tokenFormulario']);

    $controlado = true;
}