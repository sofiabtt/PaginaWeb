<?php

require_once __DIR__ . "/validaciones.php";

function configurarPaginacion(
    $totalRegistros,
    $porPagina = 10,
    $parametro = "pagina"
)
{
    validarEstructuraSolicitud();

    $totalRegistros = max(0, (int) $totalRegistros);

    $porPagina = max(1, (int) $porPagina);

    $totalPaginas = max(
        1,
        (int) ceil($totalRegistros / $porPagina)
    );

    $pagina = filter_input(
        INPUT_GET,
        $parametro,
        FILTER_VALIDATE_INT
    );

    if (!$pagina || $pagina < 1) {

        $pagina = 1;

    }

    $pagina = min($pagina, $totalPaginas);

    $offset = ($pagina - 1) * $porPagina;

    return [

        "pagina" => $pagina,

        "porPagina" => $porPagina,

        "totalPaginas" => $totalPaginas,

        "offset" => $offset

    ];
}