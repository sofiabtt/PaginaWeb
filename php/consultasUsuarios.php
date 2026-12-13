<?php
require_once __DIR__ . "/controlEnvios.php";
// Archivo: PaginaWeb/php/consultasUsuarios.php

include_once __DIR__ . "/conexionBD.php";

// ==========================================
// 1. FUNCIONES PARA EL PANEL DE ADMINISTRADOR
// ==========================================

/**
 * Cantidad total de usuarios para el panel de Admin
 */
function cantidadUsuarios($conexion)
{
    $sql = "SELECT COUNT(*) AS total FROM usuarios";
    $res = mysqli_query($conexion, $sql);
    if (!$res) {
        $sql = "SELECT COUNT(*) AS total FROM usuarios";
        $res = mysqli_query($conexion, $sql);
    }
    if ($res && ($fila = mysqli_fetch_assoc($res))) {
        return (int)$fila['total'];
    }
    return 0;
}

// CONTAR USUARIOS REGISTRADOS

function contarUsuariosRegistrados($conexion)
{
    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS total

        FROM usuarios

        WHERE tipoUsuario = 'usuario'
    ");

    try {

        $consulta->execute();

        $resultado = $consulta->get_result();

        return (int) $resultado->fetch_assoc()["total"];

    } finally {

        $consulta->close();

    }
}

// ESTADO DE CUENTA PARA REPORTES

function expresionEstadoUsuarioReporte()
{
    return "CASE
        WHEN activoUsuario = 0
            THEN 'inactivo'

        WHEN verificado = 1
            THEN 'verificado'

        WHEN fechaVerificacion IS NOT NULL
             AND fechaVerificacion <= NOW()
            THEN 'vencido'

        ELSE 'pendiente'
    END";
}


// CONSTRUIR FILTROS DEL REPORTE

function filtrosUsuariosReporte($rol, $busqueda, $estado)
{
    $condiciones = ["1 = 1"];
    $tipos = "";
    $parametros = [];

    if ($rol !== "") {

        $condiciones[] = "tipoUsuario = ?";
        $tipos .= "s";
        $parametros[] = $rol;

    }

    if ($busqueda !== "") {

        $condiciones[] = "(
            nombreUsuario LIKE ?
            OR emailUsuario LIKE ?
        )";

        $tipos .= "ss";

        $texto = "%" . $busqueda . "%";

        $parametros[] = $texto;
        $parametros[] = $texto;

    }

    if ($estado !== "") {

        $condiciones[] = "("
            . expresionEstadoUsuarioReporte()
            . ") = ?";

        $tipos .= "s";
        $parametros[] = $estado;

    }

    return [
        "where" => implode(" AND ", $condiciones),
        "tipos" => $tipos,
        "parametros" => $parametros
    ];
}


// CANTIDAD DE USUARIOS FILTRADOS

function cantidadUsuariosReporte(
    $conexion,
    $rol = "",
    $busqueda = "",
    $estado = ""
)
{
    $filtros = filtrosUsuariosReporte(
        $rol,
        $busqueda,
        $estado
    );

    $where = $filtros["where"];
    $tipos = $filtros["tipos"];
    $parametros = $filtros["parametros"];

    $consulta = $conexion->prepare("
        SELECT COUNT(*) AS total

        FROM usuarios

        WHERE $where
    ");

    try {

        if ($tipos !== "") {

            $consulta->bind_param(
                $tipos,
                ...$parametros
            );

        }

        $consulta->execute();

        return (int) $consulta
            ->get_result()
            ->fetch_assoc()["total"];

    } finally {

        $consulta->close();

    }
}


// OBTENER USUARIOS FILTRADOS Y PAGINADOS

function obtenerUsuariosReporte(
    $conexion,
    $porPagina,
    $inicio,
    $rol = "",
    $busqueda = "",
    $estado = ""
)
{
    $filtros = filtrosUsuariosReporte(
        $rol,
        $busqueda,
        $estado
    );

    $where = $filtros["where"];

    $expresionEstado = expresionEstadoUsuarioReporte();

    $tipos = $filtros["tipos"] . "ii";

    $parametros = array_merge(
        $filtros["parametros"],
        [(int) $porPagina, (int) $inicio]
    );

    $consulta = $conexion->prepare("
        SELECT
            codUsuario,
            nombreUsuario,
            emailUsuario,
            telefonoUsuario,
            tipoUsuario,
            verificado,
            activoUsuario,

            $expresionEstado AS estadoCuenta

        FROM usuarios

        WHERE $where

        ORDER BY codUsuario DESC

        LIMIT ? OFFSET ?
    ");

    try {

        $consulta->bind_param(
            $tipos,
            ...$parametros
        );

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}

// ==========================================
// 2. FUNCIONES DE LOGIN Y AUTENTICACIÓN
// ==========================================

/**
 * Obtener usuario por email para inicio de sesión (Usada en validarIngreso.php)
 */
function obtenerUsuarioPorEmail($conexion, $email)
{
    $consulta = $conexion->prepare(
        "SELECT codUsuario, nombreUsuario, emailUsuario, claveUsuario,
                tipoUsuario, verificado, activoUsuario
         FROM usuarios WHERE emailUsuario = ? LIMIT 1"
    );
    $consulta->bind_param("s", $email);
    $consulta->execute();
    $usuario = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    return $usuario;
}

// ==========================================
// 3. FUNCIONES DE PERFIL Y EDICIÓN DE USUARIO
// ==========================================

function obtenerUsuario($conexion, $codUsuario)
{
    $consulta = $conexion->prepare("
        SELECT
            nombreUsuario,
            emailUsuario,
            telefonoUsuario

        FROM usuarios

        WHERE codUsuario = ?

        LIMIT 1
    ");

    try {

        $consulta->bind_param("i", $codUsuario);

        $consulta->execute();

        return $consulta->get_result()->fetch_assoc();

    } finally {

        $consulta->close();

    }
}

function modificarUsuario(
    $conexion,
    $codUsuario,
    $nombre,
    $email,
    $telefono
) {
    exigirPostCsrf();

    $stmt = $conexion->prepare("
        UPDATE usuarios

        SET
            nombreUsuario = ?,
            emailUsuario = ?,
            telefonoUsuario = ?

        WHERE codUsuario = ?
          AND activoUsuario = 1
          AND verificado = 1
    ");

    try {

        $stmt->bind_param(
            "sssi",
            $nombre,
            $email,
            $telefono,
            $codUsuario
        );

        if (!$stmt->execute()) {
            return false;
        }

        if ($stmt->affected_rows === 1) {
            return true;
        }

        // Permitir guardar sin haber modificado los datos.

        $consulta = $conexion->prepare("
            SELECT codUsuario

            FROM usuarios

            WHERE codUsuario = ?
              AND activoUsuario = 1
              AND verificado = 1

            LIMIT 1
        ");

        try {

            $consulta->bind_param("i", $codUsuario);

            $consulta->execute();

            return $consulta->get_result()->num_rows === 1;

        } finally {

            $consulta->close();

        }

    } finally {

        $stmt->close();

    }
}

function modificarContraseñaUsuario($conexion, $codUsuario, $claveNueva)
{
    exigirPostCsrf();
    $hash = password_hash($claveNueva, PASSWORD_DEFAULT);

    $sql = "UPDATE usuarios SET claveUsuario = ? WHERE codUsuario = ?";
    $consulta = mysqli_prepare($conexion, $sql);
    if (!$consulta) {
        $sql = "UPDATE usuarios SET claveUsuario = ? WHERE codUsuario = ?";
        $consulta = mysqli_prepare($conexion, $sql);
    }

    if (!$consulta) {
        return false;
    }

    mysqli_stmt_bind_param($consulta, "si", $hash, $codUsuario);
    $resultado = mysqli_stmt_execute($consulta);
    mysqli_stmt_close($consulta);

    return $resultado;
}

function obtenerUsuariosPaginados($conexion, $porPagina, $inicio)
{
    $consulta = $conexion->prepare("
        SELECT
            codUsuario,
            nombreUsuario,
            emailUsuario,
            telefonoUsuario,
            verificado,
            activoUsuario,

            CASE
                WHEN verificado = 0
                     AND fechaVerificacion IS NOT NULL
                     AND fechaVerificacion <= NOW()
                THEN 1
                ELSE 0
            END AS verificacionVencida

        FROM usuarios

        WHERE tipoUsuario = 'usuario'

        ORDER BY codUsuario DESC

        LIMIT ? OFFSET ?
    ");

    $consulta->bind_param(
        "ii",
        $porPagina,
        $inicio
    );

    try {

        $consulta->execute();

        return $consulta->get_result();

    } finally {

        $consulta->close();

    }
}

function obtenerPerfilUsuario($conexion, $codUsuario)
{
    $consulta = $conexion->prepare(
        "SELECT nombreUsuario,
                emailUsuario,
                telefonoUsuario
         FROM usuarios
         WHERE codUsuario = ?
           AND tipoUsuario = 'usuario'"
    );

    if (!$consulta) {
        $consulta = $conexion->prepare(
            "SELECT nombreUsuario,
                    emailUsuario,
                    telefonoUsuario
             FROM usuarios
             WHERE codUsuario = ?
               AND tipoUsuario = 'usuario'"
        );
    }

    if (!$consulta) return null;

    $consulta->bind_param("i", $codUsuario);
    $consulta->execute();
    $resultado = $consulta->get_result();

    return $resultado ? $resultado->fetch_assoc() : null;
}

function actualizarPerfilUsuario($conexion, $codUsuario, $nombre, $email, $telefono, $claveNueva)
{
    exigirPostCsrf();
    if ($claveNueva !== "") {
        $hash = password_hash($claveNueva, PASSWORD_DEFAULT);
        $actualizar = $conexion->prepare(
            "UPDATE usuarios
             SET nombreUsuario = ?,
                 emailUsuario = ?,
                 telefonoUsuario = ?,
                 claveUsuario = ?
             WHERE codUsuario = ?
               AND tipoUsuario = 'usuario'"
        );
        if (!$actualizar) {
            $actualizar = $conexion->prepare(
                "UPDATE usuarios
                 SET nombreUsuario = ?,
                     emailUsuario = ?,
                     telefonoUsuario = ?,
                     claveUsuario = ?
                 WHERE codUsuario = ?
                   AND tipoUsuario = 'usuario'"
            );
        }
        if (!$actualizar) return false;

        $actualizar->bind_param("ssssi", $nombre, $email, $telefono, $hash, $codUsuario);
    } else {
        $actualizar = $conexion->prepare(
            "UPDATE usuarios
             SET nombreUsuario = ?,
                 emailUsuario = ?,
                 telefonoUsuario = ?
             WHERE codUsuario = ?
               AND tipoUsuario = 'usuario'"
        );
        if (!$actualizar) {
            $actualizar = $conexion->prepare(
                "UPDATE usuarios
                 SET nombreUsuario = ?,
                     emailUsuario = ?,
                     telefonoUsuario = ?
                 WHERE codUsuario = ?
                   AND tipoUsuario = 'usuario'"
            );
        }
        if (!$actualizar) return false;

        $actualizar->bind_param("sssi", $nombre, $email, $telefono, $codUsuario);
    }

    return $actualizar->execute();
}

function contarEstadosRegistro($conexion)
{
    $consulta = $conexion->prepare("
        SELECT

            COUNT(CASE
                WHEN verificado = 1
                     AND activoUsuario = 1
                THEN 1
            END) AS verificados,

            COUNT(CASE
                WHEN verificado = 0
                     AND activoUsuario = 1
                     AND fechaVerificacion > NOW()
                THEN 1
            END) AS pendientes

        FROM usuarios

        WHERE tipoUsuario = 'usuario'
    ");

    try {

        $consulta->execute();

        return $consulta->get_result()->fetch_assoc();

    } finally {

        $consulta->close();

    }
}

// ACTUALIZAR PERFIL DEL CEO

function actualizarPerfilCeo(
    $conexion,
    $codUsuario,
    $nombre,
    $email,
    $telefono,
    $claveActual,
    $claveNueva
)
{
    exigirPostCsrf();

    $conexion->begin_transaction();

    try {

        // Obtener y bloquear la cuenta durante la actualización.

        $consulta = $conexion->prepare("
            SELECT emailUsuario, claveUsuario

            FROM usuarios

            WHERE codUsuario = ?
              AND tipoUsuario = 'ceo'
              AND activoUsuario = 1
              AND verificado = 1

            FOR UPDATE
        ");

        try {

            $consulta->bind_param("i", $codUsuario);

            $consulta->execute();

            $ceo = $consulta->get_result()->fetch_assoc();

        } finally {

            $consulta->close();

        }

        if (!$ceo) {

            $conexion->rollback();

            return "cuentaInvalida";

        }

        $cambiaEmail = $email !== $ceo["emailUsuario"];

        $cambiaClave = $claveNueva !== "";


        // Verificar contraseña actual para cambios sensibles.

        if ($cambiaEmail || $cambiaClave) {

            if ($claveActual === "") {

                $conexion->rollback();

                return "claveRequerida";

            }

            if (
                strlen($claveActual) > 72
                || !password_verify(
                    $claveActual,
                    $ceo["claveUsuario"]
                )
            ) {

                $conexion->rollback();

                return "claveIncorrecta";

            }

        }


        // Actualizar datos personales.

        if (!modificarUsuario(
            $conexion,
            $codUsuario,
            $nombre,
            $email,
            $telefono
        )) {

            $conexion->rollback();

            return "error";

        }


        // Actualizar contraseña si corresponde.

        if ($cambiaClave) {

            if (!modificarContraseñaUsuario(
                $conexion,
                $codUsuario,
                $claveNueva
            )) {

                $conexion->rollback();

                return "error";

            }

        }


        // Invalidar enlaces anteriores de recuperación.

        if ($cambiaEmail || $cambiaClave) {

            $consulta = $conexion->prepare("
                UPDATE usuarios

                SET
                    tokenRecuperacion = NULL,
                    expiracionTokenRecuperacion = NULL

                WHERE codUsuario = ?
            ");

            try {

                $consulta->bind_param("i", $codUsuario);

                if (!$consulta->execute()) {

                    $conexion->rollback();

                    return "error";

                }

            } finally {

                $consulta->close();

            }

        }

        $conexion->commit();

        return "correcto";

    } catch (Throwable $e) {

        $conexion->rollback();

        if ((int) $e->getCode() === 1062) {

            return "emailDuplicado";

        }

        error_log($e->getMessage());

        return "error";

    }
}