<?php


// =====================================================
// DATOS RECIBIDOS DEL BUSCADOR
// =====================================================

$tipoViaje = $_GET["tipoViaje"] ?? $_SESSION["tipoViajeReserva"] ?? "soloIda";

$origen = $_GET["origen"] ?? "";

$destino = $_GET["destino"] ?? "";

$fechaIda = $_GET["fechaIda"] ?? "";

$fechaVuelta = $_GET["fechaVuelta"] ?? "";


// =====================================================
// FILTROS
// =====================================================

$aerolinea = $_GET["aerolinea"] ?? "";

$precioMin = $_GET["precioMin"] ?? "";

$precioMax = $_GET["precioMax"] ?? "";

$horario = $_GET["horario"] ?? "";

$orden = $_GET["orden"] ?? "hora";


// =====================================================
// VALIDAR PRECIOS
// =====================================================

if (
    $precioMin !== "" &&
    (!is_numeric($precioMin) || $precioMin < 0)
) {

    $precioMin = "";

}


if (
    $precioMax !== "" &&
    (!is_numeric($precioMax) || $precioMax < 0)
) {

    $precioMax = "";

}


// =====================================================
// VUELOS POR PÁGINA
// =====================================================

$vuelosPorPagina = 1000;


// =====================================================
// OBTENER AEROLÍNEAS
// =====================================================

$aerolineas = [];


$consultaAerolineas = "

    SELECT
        codAerolinea,
        nombreAerolinea

    FROM aerolineas

    WHERE activoAerolinea = 1

    ORDER BY nombreAerolinea ASC

";


$resultadoAerolineas =
    $conexion->query(
        $consultaAerolineas
    );


while (
    $aerolineaBD =
    $resultadoAerolineas->fetch_assoc()
) {

    $aerolineas[] = $aerolineaBD;

}


// =====================================================
// FUNCIÓN PARA OBTENER VUELOS
// =====================================================

function obtenerVuelos(
    $conexion,
    $origenBusqueda,
    $destinoBusqueda,
    $fechaBusqueda,
    $aerolinea,
    $precioMin,
    $precioMax,
    $horario,
    $orden,
    $limite,
    $fechaMinima = ""
) {


    // =================================================
    // PROMOCIONES APROBADAS Y ACTIVAS
    // =================================================

    $joinPromociones = "

        LEFT JOIN (

            SELECT
                codAerolinea,
                MAX(descuentoPromocion) AS descuentoPromocion

            FROM promociones

            WHERE estadoPromocion = 'Aprobada'
              AND activoPromocion = 1

            GROUP BY codAerolinea

        ) P ON P.codAerolinea = V.codAerolinea

    ";


    // =================================================
    // PRECIO CON DESCUENTO
    // =================================================

    $precioFinalSQL = "

        ROUND(
            V.precioVuelo *
            (1 - COALESCE(P.descuentoPromocion, 0) / 100),
            2
        )

    ";


    // =================================================
    // CONDICIONES GENERALES
    // =================================================

    $condiciones = "

        V.activoVuelo = 1

        AND A.activoAerolinea = 1

        AND V.asientosDisponibles > 0

        AND V.fechaSalidaVuelo >= CURDATE()

    ";


    $tipos = "";

    $parametros = [];


    // =================================================
    // FILTRO POR ORIGEN
    // =================================================

    if ($origenBusqueda !== "") {

        $condiciones .= " AND V.origenVuelo LIKE ?";

        $tipos .= "s";

        $parametros[] = "%" . $origenBusqueda . "%";

    }


    // =================================================
    // FILTRO POR DESTINO
    // =================================================

    if ($destinoBusqueda !== "") {

        $condiciones .= " AND V.destinoVuelo LIKE ?";

        $tipos .= "s";

        $parametros[] = "%" . $destinoBusqueda . "%";

    }


    // =================================================
    // FILTRO POR FECHA
    // =================================================

    if ($fechaBusqueda !== "") {

        $condiciones .= " AND V.fechaSalidaVuelo = ?";

        $tipos .= "s";

        $parametros[] = $fechaBusqueda;

    }


    // =================================================
    // FECHA MÍNIMA PARA EL VUELO DE VUELTA
    // =================================================

    if ($fechaMinima !== "") {

        $condiciones .= " AND V.fechaSalidaVuelo > ?";

        $tipos .= "s";

        $parametros[] = $fechaMinima;

    }


    // =================================================
    // FILTRO POR AEROLÍNEA
    // =================================================

    if (
        $aerolinea !== "" &&
        ctype_digit($aerolinea)
    ) {

        $condiciones .= "

            AND V.codAerolinea = ?

        ";

        $tipos .= "i";

        $parametros[] = (int) $aerolinea;

    }


    // =================================================
    // PRECIO MÍNIMO CON DESCUENTO
    // =================================================

    if ($precioMin !== "") {

        $condiciones .= "

            AND $precioFinalSQL >= ?

        ";

        $tipos .= "d";

        $parametros[] = (float) $precioMin;

    }


    // =================================================
    // PRECIO MÁXIMO CON DESCUENTO
    // =================================================

    if ($precioMax !== "") {

        $condiciones .= "

            AND $precioFinalSQL <= ?

        ";

        $tipos .= "d";

        $parametros[] = (float) $precioMax;

    }


    // =================================================
    // FILTRO POR HORARIO
    // =================================================

    if ($horario === "manana") {

        $condiciones .= "

            AND V.horaSalidaVuelo >= '06:00'

            AND V.horaSalidaVuelo < '12:00'

        ";

    }


    if ($horario === "tarde") {

        $condiciones .= "

            AND V.horaSalidaVuelo >= '12:00'

            AND V.horaSalidaVuelo < '18:00'

        ";

    }


    if ($horario === "noche") {

        $condiciones .= "

            AND V.horaSalidaVuelo >= '18:00'

            AND V.horaSalidaVuelo <= '23:59'

        ";

    }


    // =================================================
    // ORDENAR VUELOS
    // =================================================

    if ($orden === "precio_asc") {

        $ordenSQL = "precioConDescuento ASC";

    } elseif ($orden === "precio_desc") {

        $ordenSQL = "precioConDescuento DESC";

    } else {

        $ordenSQL =
            "V.fechaSalidaVuelo ASC, V.horaSalidaVuelo ASC";

    }


    // =================================================
    // CONTAR VUELOS
    // =================================================

    $consultaCantidad = "

        SELECT
            COUNT(*) AS cantidad

        FROM vuelos V

        INNER JOIN aerolineas A

            ON V.codAerolinea =
               A.codAerolinea

        $joinPromociones

        WHERE $condiciones

    ";


    $consultaCantidadPreparada =
        $conexion->prepare(
            $consultaCantidad
        );


    $parametrosCantidad = [];


    $parametrosCantidad[] =
        $tipos;


    foreach (
        $parametros as $indice => $valor
    ) {

        $parametrosCantidad[] =
            &$parametros[$indice];

    }


    if ($tipos !== "") {

        call_user_func_array(
            [
                $consultaCantidadPreparada,
                "bind_param"
            ],
            $parametrosCantidad
        );

    }


    $consultaCantidadPreparada->execute();


    $resultadoCantidad =
        $consultaCantidadPreparada->get_result();


    $datosCantidad =
        $resultadoCantidad->fetch_assoc();


    $cantidad =
        (int) $datosCantidad["cantidad"];


    $consultaCantidadPreparada->close();


    // =================================================
    // OBTENER VUELOS
    // =================================================

    $vuelos = [];


    if ($cantidad > 0) {


        $consulta = "

            SELECT

                V.codVuelo,

                V.codAerolinea,

                V.origenVuelo,

                V.destinoVuelo,

                V.fechaSalidaVuelo,

                V.horaSalidaVuelo,

                V.precioVuelo,

                V.asientosDisponibles,

                A.nombreAerolinea,

                COALESCE(
                    P.descuentoPromocion,
                    0
                ) AS descuentoPromocion,

                $precioFinalSQL AS precioConDescuento


            FROM vuelos V


            INNER JOIN aerolineas A

                ON V.codAerolinea =
                   A.codAerolinea


            $joinPromociones


            WHERE $condiciones


            ORDER BY $ordenSQL


            LIMIT ?

        ";


        $consultaPreparada =
            $conexion->prepare(
                $consulta
            );


        $tiposConsulta =
            $tipos . "i";


        $parametrosConsulta =
            $parametros;


        $parametrosConsulta[] =
            $limite;


        $parametrosBind = [];


        $parametrosBind[] =
            $tiposConsulta;


        foreach (
            $parametrosConsulta
            as $indice => $valor
        ) {

            $parametrosBind[] =
                &$parametrosConsulta[$indice];

        }


        call_user_func_array(

            [
                $consultaPreparada,
                "bind_param"
            ],

            $parametrosBind

        );


        $consultaPreparada->execute();


        $resultado =
            $consultaPreparada->get_result();


        while (
            $vuelo =
            $resultado->fetch_assoc()
        ) {

            $vuelos[] =
                $vuelo;

        }


        $consultaPreparada->close();

    }


    return [

        "cantidad" => $cantidad,

        "vuelos" => $vuelos

    ];

}


// =====================================================
// BUSCAR VUELOS DE IDA
// =====================================================

$resultadoIda = obtenerVuelos(

    $conexion,

    $origen,

    $destino,

    $fechaIda,

    $aerolinea,

    $precioMin,

    $precioMax,

    $horario,

    $orden,

    $vuelosPorPagina

);


$vuelosIda =
    $resultadoIda["vuelos"];


$cantidadIda =
    $resultadoIda["cantidad"];

// =====================================================
// BUSCAR VUELOS DE VUELTA
// =====================================================

$vuelosVuelta = [];

$cantidadVuelta = 0;

$etapa = $_GET["etapa"] ?? "";

$reservaIda = (int) ($_GET["reservaIda"] ?? 0);


if ($tipoViaje === "idaVuelta") {

    // Datos originales del buscador

    $origenVuelta = $destino;

    $destinoVuelta = $origen;

    $fechaMinimaVuelta = $fechaIda;

    $buscarVuelta = true;


    // SI YA RESERVÓ EL VUELO DE IDA

    if ($etapa === "vuelta") {

        $buscarVuelta = false;

        if (
            $reservaIda > 0
            && isset($_SESSION["codUsuario"])
        ) {

            $codUsuario = (int) $_SESSION["codUsuario"];

            $consultaIda = $conexion->prepare("
                SELECT
                    V.origenVuelo,
                    V.destinoVuelo,
                    V.fechaSalidaVuelo

                FROM reservas R

                INNER JOIN vuelos V
                    ON R.codVuelo = V.codVuelo

                WHERE R.codReserva = ?
                  AND R.codUsuario = ?
                  AND (
                      R.estadoReserva = 'confirmada'
                      OR (
                          R.estadoReserva = 'pendiente de pago'
                          AND R.fechaReserva >
                              DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                      )
                  )
            ");

            $consultaIda->bind_param(
                "ii",
                $reservaIda,
                $codUsuario
            );

            $consultaIda->execute();

            $vueloIda = $consultaIda
                ->get_result()
                ->fetch_assoc();

            $consultaIda->close();


            if ($vueloIda) {

                $origenVuelta =
                    $vueloIda["destinoVuelo"];

                $destinoVuelta =
                    $vueloIda["origenVuelo"];

                $fechaMinimaVuelta =
                    $vueloIda["fechaSalidaVuelo"];

                $buscarVuelta = true;

            }

        }

    }


    // OBTENER VUELOS DE VUELTA

    if ($buscarVuelta) {

        $resultadoVuelta = obtenerVuelos(
            $conexion,
            $origenVuelta,
            $destinoVuelta,
            $fechaVuelta,
            $aerolinea,
            $precioMin,
            $precioMax,
            $horario,
            $orden,
            $vuelosPorPagina,
            $fechaMinimaVuelta
        );

        $vuelosVuelta =
            $resultadoVuelta["vuelos"];

        $cantidadVuelta =
            $resultadoVuelta["cantidad"];

    }

}

?>