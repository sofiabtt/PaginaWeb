<?php

require_once __DIR__ . "/paginacion.php";

// =====================================================
// DATOS RECIBIDOS DEL BUSCADOR
// =====================================================

$tipoViaje = $_GET["tipoViaje"] ?? "soloIda";
$cantidadPasajeros = (int) ($_GET["cantidadPasajeros"] ?? 1);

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
    (validarImporteFiltro($precioMin) !== "")
) {

    $precioMin = "";

}


if (
    $precioMax !== "" &&
    (validarImporteFiltro($precioMax) !== "")
) {

    $precioMax = "";

}


// =====================================================
// VUELOS POR PÁGINA
// =====================================================

$vuelosPorPagina = 4;

$paginaIda = 1;
$paginaVuelta = 1;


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
    $fechaMinima = "", 
    $buscarFechasCercanas = false,
    $parametroPaginacion = "paginaIda",
    $cantidadPasajeros = 1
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

        AND V.asientosDisponibles >= ?

        AND TIMESTAMP(V.fechaSalidaVuelo, V.horaSalidaVuelo) > NOW()

    ";


    $tipos = "i";

    $parametros = [$cantidadPasajeros];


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

        if ($buscarFechasCercanas) {

            //buscar hasta 5 días antes y 5 días después
            $condiciones .= "
                AND V.fechaSalidaVuelo BETWEEN
                    DATE_SUB(?, INTERVAL 5 DAY)
                    AND DATE_ADD(?, INTERVAL 5 DAY)
            ";

            $tipos .= "ss";

            $parametros[] = $fechaBusqueda;
            $parametros[] = $fechaBusqueda;

        } else {

            //primero se busca exclusivamente la fecha seleccionada
            $condiciones .= " AND V.fechaSalidaVuelo = ?";

            $tipos .= "s";

            $parametros[] = $fechaBusqueda;

    }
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

            AND (
                V.horaSalidaVuelo >= '18:00:00'
                OR V.horaSalidaVuelo < '06:00:00'
            )

        ";

    }


    // ORDENAR VUELOS

    if ($orden === "precio_asc") {

        $ordenSQL = "
            precioConDescuento ASC,
            V.fechaSalidaVuelo ASC,
            V.horaSalidaVuelo ASC,
            V.codVuelo ASC
        ";

    } elseif ($orden === "precio_desc") {

        $ordenSQL = "
            precioConDescuento DESC,
            V.fechaSalidaVuelo ASC,
            V.horaSalidaVuelo ASC,
            V.codVuelo ASC
        ";

    } else {

        $ordenSQL = "
            V.fechaSalidaVuelo ASC,
            V.horaSalidaVuelo ASC,
            V.codVuelo ASC
        ";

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

    $paginacion = configurarPaginacion($cantidad, $limite, $parametroPaginacion);

    $pagina = $paginacion["pagina"];
    $totalPaginas = $paginacion["totalPaginas"];
    $limite = $paginacion["porPagina"];
    $offset = $paginacion["offset"];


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


            LIMIT ? OFFSET ?

        ";


        $consultaPreparada =
            $conexion->prepare(
                $consulta
            );


        $tiposConsulta =
            $tipos . "ii";


        $parametrosConsulta =
            $parametros;


        $parametrosConsulta[] =
            $limite;

        
        $parametrosConsulta[] =
            $offset;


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

        "vuelos" => $vuelos,    

        "pagina" => $pagina,

        "totalPaginas" => $totalPaginas
    ];

}


// =====================================================
// BUSCAR VUELOS DE IDA
// =====================================================

$mensajeFechasCercanasIda = false;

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

    $vuelosPorPagina,

    "", 

    false,

    "paginaIda",
        $cantidadPasajeros

);

$vuelosIda =
    $resultadoIda["vuelos"];


$cantidadIda =
    $resultadoIda["cantidad"];

$paginaIda = $resultadoIda["pagina"];

$totalPaginasIda = $resultadoIda["totalPaginas"];

// Si no hay vuelos exactos, buscar fechas cercanas
if ($fechaIda !== "" && $cantidadIda === 0) {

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
        $vuelosPorPagina,
        "",
        true,
        "paginaIda",
        $cantidadPasajeros
    );

    $vuelosIda = $resultadoIda["vuelos"];

    $cantidadIda = $resultadoIda["cantidad"];

    $paginaIda = $resultadoIda["pagina"];

    $totalPaginasIda = $resultadoIda["totalPaginas"];

    if ($cantidadIda > 0) {
        $mensajeFechasCercanasIda = true;
    }
}

// =====================================================
// BUSCAR VUELOS DE VUELTA
// =====================================================

$vuelosVuelta = [];

$cantidadVuelta = 0;

$mensajeFechasCercanasVuelta = false;

$etapa = $_GET["etapa"] ?? "";

$reservaIda = (int) ($_GET["reservaIda"] ?? 0);

$totalPaginasVuelta = 1;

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
                    V.fechaSalidaVuelo,
                    R.cantidadPasajerosReserva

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
                $cantidadPasajeros = (int) $vueloIda['cantidadPasajerosReserva'];
                $_GET['cantidadPasajeros'] = (string) $cantidadPasajeros;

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
            $fechaMinimaVuelta, 
            false,
            "paginaVuelta",
        $cantidadPasajeros
        );

        $vuelosVuelta =
            $resultadoVuelta["vuelos"];

        $cantidadVuelta =
            $resultadoVuelta["cantidad"];

        $paginaVuelta = $resultadoVuelta["pagina"];

        $totalPaginasVuelta = $resultadoVuelta["totalPaginas"];

        //si no hay vuelos para la fecha exacta, buscar alternativas dentro de los 5 días antes y después de la fecha seleccionada

        if ($fechaVuelta !== "" && $cantidadVuelta === 0) {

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
                $fechaMinimaVuelta,
                true,
                "paginaVuelta",
        $cantidadPasajeros
            );

            $vuelosVuelta = $resultadoVuelta["vuelos"];

            $cantidadVuelta = $resultadoVuelta["cantidad"];

            $paginaVuelta = $resultadoVuelta["pagina"];

            $totalPaginasVuelta = $resultadoVuelta["totalPaginas"];

            if ($cantidadVuelta > 0) {
                $mensajeFechasCercanasVuelta = true;
            }
        }
    }

}

?>