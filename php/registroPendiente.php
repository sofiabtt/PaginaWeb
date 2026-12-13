<?php

require_once __DIR__ . '/controlEnvios.php';


// COMPROBAR SI EL CORREO ESTÁ DISPONIBLE

function correoDisponibleParaRegistro($conexion, $email): bool
{
    $consulta = $conexion->prepare("
        SELECT u.codUsuario

        FROM usuarios u

        WHERE u.emailUsuario = ?

          AND NOT (
              u.tipoUsuario = 'usuario'
              AND u.verificado = 0
              AND u.tokenVerificacion IS NOT NULL
              AND u.fechaVerificacion IS NOT NULL
              AND u.fechaVerificacion <= NOW()

              AND NOT EXISTS (
                  SELECT 1
                  FROM reservas r
                  WHERE r.codUsuario = u.codUsuario
              )

              AND NOT EXISTS (
                  SELECT 1
                  FROM preferenciasPago pp
                  WHERE pp.codUsuario = u.codUsuario
              )

              AND NOT EXISTS (
                  SELECT 1
                  FROM aerolineas a
                  WHERE a.codUsuario = u.codUsuario
              )
          )
    ");

    $consulta->bind_param("s", $email);

    try {

        $consulta->execute();

        return $consulta->get_result()->num_rows === 0;

    } finally {

        $consulta->close();

    }
}


// ELIMINAR REGISTRO PENDIENTE VENCIDO

function eliminarRegistroPendienteVencido($conexion, $email): void
{
    exigirPostCsrf();

    $consulta = $conexion->prepare("
        DELETE FROM usuarios

        WHERE emailUsuario = ?

          AND tipoUsuario = 'usuario'
          AND verificado = 0
          AND tokenVerificacion IS NOT NULL
          AND fechaVerificacion IS NOT NULL
          AND fechaVerificacion <= NOW()

          AND NOT EXISTS (
              SELECT 1
              FROM reservas r
              WHERE r.codUsuario = usuarios.codUsuario
          )

          AND NOT EXISTS (
              SELECT 1
              FROM preferenciasPago pp
              WHERE pp.codUsuario = usuarios.codUsuario
          )

          AND NOT EXISTS (
              SELECT 1
              FROM aerolineas a
              WHERE a.codUsuario = usuarios.codUsuario
          )
    ");

    $consulta->bind_param("s", $email);

    try {

        $consulta->execute();

    } finally {

        $consulta->close();

    }
}