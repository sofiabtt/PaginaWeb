<?php
require_once __DIR__ . "/php/validaciones.php";
validarEstructuraSolicitud();

session_start();

include "php/conexionBD.php";

//Si el buscador no envía las fechas, se dejan vacías para que el usuario las seleccione desde los filtros
function fechaValidaResultados($fecha) {
    if($fecha === "") {
        return true;
    }

    $fechaConvertida = DateTime::createFromFormat("!Y-m-d", $fecha);

    return $fechaConvertida !== false && $fechaConvertida->format("Y-m-d") === $fecha;
}

$hoy = date("Y-m-d");
$mensajeErrorFechas = "";

$fechaIdaRecibida = $_GET["fechaIda"] ?? "";
$fechaVueltaRecibida = $_GET["fechaVuelta"] ?? "";

if(!fechaValidaResultados($fechaIdaRecibida) || ($fechaIdaRecibida !== "" && $fechaIdaRecibida < $hoy)) {
    $_GET["fechaIda"] = "";
    $mensajeErrorFechas = "La fecha de ida no es válida. Selecciona una fecha actual o futura.";
}

if (
    !fechaValidaResultados($fechaVueltaRecibida)
    || ($fechaVueltaRecibida !== "" && $fechaVueltaRecibida < $hoy)
) {
    $_GET["fechaVuelta"] = "";
    $mensajeErrorFechas = "La fecha de vuelta no es válida. Seleccioná una fecha actual o futura.";
}

// La vuelta debe ser posterior a la ida.
if (
    ($_GET["fechaIda"] ?? "") !== ""
    && ($_GET["fechaVuelta"] ?? "") !== ""
    && $_GET["fechaVuelta"] <= $_GET["fechaIda"]
) {
    $_GET["fechaVuelta"] = "";
    $mensajeErrorFechas = "La fecha de vuelta debe ser posterior a la fecha de ida. Volvé a seleccionarla.";
}


include "php/filtrosVuelos.php";

$etapa = $_GET["etapa"] ?? "";

$reservaIda =
    isset($_GET["reservaIda"])
    ? (int) $_GET["reservaIda"]
    : 0;

$seleccionandoVuelta =
    $tipoViaje === "idaVuelta"
    && $etapa === "vuelta"
    && $reservaIda > 0;

?>

<!DOCTYPE html>

<html lang="es">


<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Vuelos</title>

    <link rel="icon" type="image/png" href="imagenes/logo.png">

    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261207">
    

    <link rel="stylesheet" href="css/estilosResultados.css?v=6">
    <link rel="stylesheet" href="css/progresoReserva.css?v=5">
</head>

<body class="nuvia-vuelos nuvia-navbar">

<?php include ("includes/navbar.php"); ?>

<main id="contenido-principal" tabindex="-1" class="contenido-resultados">

    <div class="volver-buscador">
        <a href="index.php#buscador-vuelos">
            <i class="bi bi-arrow-left"></i>
            Volver al buscador
        </a>
    </div>


    <div class="container-fluid px-4 pt-2">
        <?php if ($tipoViaje === "soloIda"): ?>

            <div class="progreso-reserva mb-5">
                <div class="progreso-titulo">
                    <h2 class="meta-valor">Obtener vuelo</h2>
                </div>

                <div class="timeline-pasos">
                    <div class="timeline-paso activo" id="pasoSoloIda1">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 1</span>
                            <div class="timeline-nombre">Elegir vuelo de ida</div>
                            <p class="timeline-detalle">
                                Seleccioná el vuelo que mejor se adapte a tu viaje.
                            </p>
                        </div>
                    </div>

                    <div class="timeline-paso" id="pasoSoloIda2">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 2</span>
                            <div class="timeline-nombre">Completar la reserva</div>
                            <p class="timeline-detalle">
                                Ingresá los datos de los pasajeros y confirmá la reserva.
                            </p>
                        </div>
                    </div>

                    <div class="timeline-paso" id="pasoSoloIda3">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 3</span>
                            <div class="timeline-nombre">Finalizar en Mis Reservas</div>
                            <p class="timeline-detalle">
                                Terminá el proceso desde la sección Mis Reservas.
                            </p>
                        </div>
                    </div>
                </div>
            
                <div class="indicador-pasos" aria-label="Paso 1 de 3">
                    <span class="paso-punto activo" aria-hidden="true"></span>
                    <span class="paso-punto" aria-hidden="true"></span>
                    <span class="paso-punto" aria-hidden="true"></span>
                </div>
</div>

        <?php elseif ($tipoViaje === "idaVuelta"): ?>

            <div class="progreso-reserva progreso-ida-vuelta mb-5">
                <div class="progreso-titulo">
                    <h2 class="meta-valor">Obtener vuelo</h2>
                </div>

                <div class="timeline-pasos cinco-pasos">

                    <div class="timeline-paso <?php echo $seleccionandoVuelta ? 'completado' : 'activo'; ?>">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 1</span>
                            <div class="timeline-nombre">Elegir vuelo de ida</div>
                            <p class="timeline-detalle">
                                Seleccioná el vuelo de ida.
                            </p>
                        </div>
                    </div>

                    <div class="timeline-paso <?php echo $seleccionandoVuelta ? 'completado' : ''; ?>">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 2</span>
                            <div class="timeline-nombre">Completar reserva de ida</div>
                            <p class="timeline-detalle">
                                Cargá los pasajeros y reservá la ida.
                            </p>
                        </div>
                    </div>

                    <div class="timeline-paso <?php echo $seleccionandoVuelta ? 'activo' : ''; ?>">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 3</span>
                            <div class="timeline-nombre">Elegir vuelo de vuelta</div>
                            <p class="timeline-detalle">
                                Seleccioná el vuelo de regreso.
                            </p>
                        </div>
                    </div>

                    <div class="timeline-paso">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 4</span>
                            <div class="timeline-nombre">Completar reserva de vuelta</div>
                            <p class="timeline-detalle">
                                Cargá los pasajeros y reservá la vuelta.
                            </p>
                        </div>
                    </div>

                    <div class="timeline-paso">
                        <span class="timeline-punto"></span>
                        <div class="timeline-contenido">
                            <span class="timeline-etiqueta">Paso 5</span>
                            <div class="timeline-nombre">Finalizar en Mis Reservas</div>
                            <p class="timeline-detalle">
                                Confirmá las reservas para completar el viaje.
                            </p>
                        </div>
                    </div>

                </div>
            
                <div class="indicador-pasos" aria-label="Paso <?php echo $seleccionandoVuelta ? 3 : 1; ?> de 5">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="paso-punto <?php echo $i === ($seleccionandoVuelta ? 3 : 1) ? 'activo' : ($i < ($seleccionandoVuelta ? 3 : 1) ? 'completado' : ''); ?>" aria-hidden="true"></span>
                    <?php endfor; ?>
                </div>
</div>

        <?php endif; ?>


        <!--ENCABEZADO -->

        <div class="encabezado-vuelos mb-5">

            <h1 class="titulo-resultados">

                <?php if ($tipoViaje === "idaVuelta"): ?>

                    Vuelos de ida y vuelta

                <?php else: ?>

                    Vuelos de ida

                <?php endif; ?>

            </h1>

            <p class="cantidad-resultados"><i class="bi bi-people" aria-hidden="true"></i>
                <?= $cantidadPasajeros ?> <?= $cantidadPasajeros === 1 ? 'pasajero' : 'pasajeros' ?>
            </p>
            <?php if ($origen !== "" || $destino !== ""): ?>
            <div class="resumen-vuelo">

                <div class="resumen-aeropuerto">

                    <span class="codigo-aeropuerto">

                        <?php

                        echo htmlspecialchars(
                            explode(" - ", $origen)[1] ?? $origen
                        );

                        ?>

                    </span>

                    <span class="ciudad-aeropuerto">

                        <?php

                        echo htmlspecialchars(
                            explode(" - ", $origen)[0] ?? $origen
                        );

                        ?>

                    </span>


                    <?php if ($fechaIda !== ""): ?>

                        <span class="fecha-aeropuerto">

                            <i class="bi bi-calendar3"></i>

                            <?php

                            echo htmlspecialchars(
                                $fechaIda
                            );

                            ?>

                        </span>

                    <?php endif; ?>

                </div>


                <div class="flecha-ruta">

                    <i class="bi bi-arrow-right"></i>

                </div>


                <div class="resumen-aeropuerto">

                    <span class="codigo-aeropuerto">

                        <?php

                        echo htmlspecialchars(
                            explode(" - ", $destino)[1] ?? $destino
                        );

                        ?>

                    </span>

                    <span class="ciudad-aeropuerto">

                        <?php

                        echo htmlspecialchars(
                            explode(" - ", $destino)[0] ?? $destino
                        );

                        ?>

                    </span>


                    <?php if (
                        $tipoViaje === "idaVuelta"
                        && $fechaVuelta !== ""
                    ): ?>

                        <span class="fecha-aeropuerto">

                            <i class="bi bi-calendar3"></i>

                            <?php

                            echo htmlspecialchars(
                                $fechaVuelta
                            );

                            ?>

                        </span>

                    <?php endif; ?>

                </div>

            </div>
            <?php endif; ?>
        </div>



        <div class="row g-4">


            <!-- FILTROS-->

            <aside class="col-lg-3">

                <!-- Filtros desplegables solo en pantallas menores a lg -->
                <button class="btn btn-nuvia w-100 d-lg-none mb-3" type="button"
                        data-bs-toggle="collapse" data-bs-target="#panelFiltros"
                        aria-expanded="false" aria-controls="panelFiltros">
                    <i class="bi bi-funnel"></i> Filtrar vuelos
                    <i class="bi bi-chevron-down ms-2"></i>
                </button>

                <div class="collapse d-lg-block" id="panelFiltros">
                    <div class="card filtros-vuelos border-0 shadow-sm">


                    <div class="card-body p-4">


                        <h2 class="h5 mb-4">


                            <i class="bi bi-funnel"></i>


                            Filtrar vuelos


                        </h2>



                        <form
                            action="resultadosVuelos.php"
                            method="GET"
                        >


                            <input type="hidden" name="cantidadPasajeros" value="<?= $cantidadPasajeros ?>">

                            <!-- TIPO DE VIAJE -->

                            <input
                                type="hidden"
                                name="tipoViaje"
                                value="<?php

                                echo htmlspecialchars(
                                    $tipoViaje
                                );

                                ?>"
                            >


                            <!-- ORIGEN -->

                            <input maxlength="200"
                                type="hidden"
                                name="origen"
                                value="<?php

                                echo htmlspecialchars(
                                    $origen
                                );

                                ?>"
                            >


                            <!-- DESTINO -->

                            <input maxlength="200"
                                type="hidden"
                                name="destino"
                                value="<?php

                                echo htmlspecialchars(
                                    $destino
                                );

                                ?>"
                            >

                            <!-- FECHAS -->
                            <?php if ($mensajeErrorFechas !== "") { ?>
                                <div class="alert alert-warning" role="alert">
                                    <?php echo htmlspecialchars($mensajeErrorFechas, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php } ?>

                            <?php 
                                //En la etapa de vuelta, la fecha de ida corresponde al vuelo ya reservado (no se puede moficar)
                            if($etapa === "vuelta" && isset($fechaMinimaVuelta) && $fechaMinimaVuelta !== "") {
                                $fechaIda = $fechaMinimaVuelta;
                            } 

                            $fechaMinimaIdaInput = date("Y-m-d");

                            $fechaBaseVuelta = ($etapa === "vuelta" && isset($fechaMinimaVuelta) && $fechaMinimaVuelta !== "") ? $fechaMinimaVuelta : $fechaIda;

                            $fechaMinimaVueltaInput = $fechaBaseVuelta !== "" ? date("Y-m-d", strtotime($fechaBaseVuelta . ' +1 day')) : date("Y-m-d", strtotime("+1 day"));
                            ?>

                            <?php if($etapa === "vuelta") { ?>
                                
                                <input 
                                    type="hidden" 
                                    name="fechaIda" 
                                    value="<?php echo htmlspecialchars($fechaIda, ENT_QUOTES, 'UTF-8'); ?>"
                                >

                                <div class="mb-4">
                                    <label for="fechaVuelta" class="form-label fw-bold">
                                        Fecha de vuelta
                                    </label>

                                    <input 
                                        type="date" 
                                        class="form-control" 
                                        id="fechaVuelta" 
                                        name="fechaVuelta" 
                                        value="<?php echo htmlspecialchars($fechaVuelta, ENT_QUOTES, 'UTF-8'); ?>" 
                                        min="<?php echo $fechaMinimaVueltaInput; ?>"
                                    >
                                </div>

                            <?php } else { ?>
                                
                                <div class="mb-4">
                                    <label for="fechaIda" class="form-label fw-bold">
                                        Fecha de ida
                                    </label>

                                    <input 
                                        type="date" 
                                        class="form-control" 
                                        id="fechaIda" 
                                        name="fechaIda" 
                                        value="<?php echo htmlspecialchars($fechaIda, ENT_QUOTES, 'UTF-8'); ?>" 
                                        min="<?php echo $fechaMinimaIdaInput; ?>"
                                    >
                                </div>

                                <?php if ($tipoViaje === "idaVuelta") { ?>
                                    <div class="mb-4">
                                        <label for="fechaVuelta" class="form-label fw-bold">
                                            Fecha de vuelta
                                        </label>

                                        <input 
                                            type="date" 
                                            class="form-control" 
                                            id="fechaVuelta" 
                                            name="fechaVuelta" 
                                            value="<?php echo htmlspecialchars($fechaVuelta, ENT_QUOTES, 'UTF-8'); ?>" 
                                            min="<?php echo $fechaMinimaVueltaInput; ?>"
                                        >
                                    </div>
                                    
                                <?php } else { ?>
                                    <input type="hidden" name="fechaVuelta" value="">
                                <?php } ?>

                            <?php } ?>


                            <?php if ($etapa !== ""): ?>

                                <input
                                    type="hidden"
                                    name="etapa"
                                    value="<?php echo htmlspecialchars($etapa); ?>"
                                >

                            <?php endif; ?>

                            <?php if ($reservaIda > 0): ?>

                                <input
                                    type="hidden"
                                    name="reservaIda"
                                    value="<?php echo $reservaIda; ?>"
                                >

                            <?php endif; ?>


                            <!-- AEROLÍNEA -->

                            <div class="mb-4">


                                <label
                                    for="aerolinea"
                                    class="form-label fw-bold"
                                >

                                    Aerolínea

                                </label>


                                <select
                                    class="form-select"
                                    id="aerolinea"
                                    name="aerolinea"
                                >


                                    <option value="">

                                        Todas

                                    </option>


                                    <?php foreach (
                                        $aerolineas
                                        as $aerolineaBD
                                    ): ?>


                                        <option
                                            value="<?php

                                            echo $aerolineaBD[
                                                "codAerolinea"
                                            ];

                                            ?>"

                                            <?php

                                            if (
                                                $aerolinea ==
                                                $aerolineaBD[
                                                    "codAerolinea"
                                                ]
                                            ) {

                                                echo "selected";

                                            }

                                            ?>
                                        >


                                            <?php

                                            echo htmlspecialchars(
                                                $aerolineaBD[
                                                    "nombreAerolinea"
                                                ]
                                            );

                                            ?>


                                        </option>


                                    <?php endforeach; ?>


                                </select>


                            </div>



                            <!-- PRECIO -->

                            <div class="mb-4">


                                <label
                                    class="form-label fw-bold"
                                >

                                    Precio

                                </label>


                                <div class="filtro-precios">


                                    <div>


                                        <input step="0.01" max="9999999999"
                                            type="number"
                                            class="form-control"
                                            name="precioMin"
                                            placeholder="Desde"
                                            min="0"
                                            value="<?php

                                            echo htmlspecialchars(
                                                $precioMin
                                            );

                                            ?>"
                                        >


                                    </div>


                                    <div>


                                        <input step="0.01" max="9999999999"
                                            type="number"
                                            class="form-control"
                                            name="precioMax"
                                            placeholder="Hasta"
                                            min="0"
                                            value="<?php

                                            echo htmlspecialchars(
                                                $precioMax
                                            );

                                            ?>"
                                        >


                                    </div>


                                </div>


                            </div>



                            <!-- HORARIO -->

                            <div class="mb-4">


                                <label
                                    for="horario"
                                    class="form-label fw-bold"
                                >

                                    Horario

                                </label>


                                <select
                                    class="form-select"
                                    id="horario"
                                    name="horario"
                                >


                                    <option value="">

                                        Todos

                                    </option>


                                    <option
                                        value="manana"

                                        <?php

                                        if (
                                            $horario ===
                                            "manana"
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        Mañana

                                    </option>


                                    <option
                                        value="tarde"

                                        <?php

                                        if (
                                            $horario ===
                                            "tarde"
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        Tarde

                                    </option>


                                    <option
                                        value="noche"

                                        <?php

                                        if (
                                            $horario ===
                                            "noche"
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        Noche

                                    </option>


                                </select>


                            </div>



                            <!-- ORDEN -->

                            <div class="mb-4">


                                <label
                                    for="orden"
                                    class="form-label fw-bold"
                                >

                                    Ordenar por

                                </label>


                                <select
                                    class="form-select"
                                    id="orden"
                                    name="orden"
                                >


                                    <option
                                        value="hora"

                                        <?php

                                        if (
                                            $orden ===
                                            "hora"
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        Horario

                                    </option>


                                    <option
                                        value="precio_asc"

                                        <?php

                                        if (
                                            $orden ===
                                            "precio_asc"
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        Precio: menor a mayor

                                    </option>


                                    <option
                                        value="precio_desc"

                                        <?php

                                        if (
                                            $orden ===
                                            "precio_desc"
                                        ) {

                                            echo "selected";

                                        }

                                        ?>
                                    >

                                        Precio: mayor a menor

                                    </option>


                                </select>


                            </div>



                            <button
                                type="submit"
                                class="btn btn-nuvia w-100"
                            >

                                Aplicar filtros

                            </button>


                        </form>


                    </div>


                </div>

                </div> <!-- panelFiltros -->

            </aside>



            <!-- RESULTADOS-->

            <section class="col-lg-9">


                <!-- IDA-->

                <div class="mb-4" id="vuelo-ida">


                    <h2 class="h4 mb-1">


                        <i
                            class="bi bi-arrow-right"
                        ></i>


                        Vuelo de ida


                    </h2>


                </div>

                <?php if ($mensajeFechasCercanasIda): ?>
                    <div class="alert alert-info mb-4" role="alert">
                        No encontramos vuelos para la fecha seleccionada.
                        Te mostramos vuelos disponibles en fechas cercanas.
                    </div>
                <?php endif; ?>

                <?php if (
                    $cantidadIda > 0
                ): ?>


                    <div
                        class="d-flex flex-column gap-3 mb-5"
                    >


                        <?php foreach (
                            $vuelosIda
                            as $vuelo
                        ): ?>


                            <div
                                class="card vuelo-card border-0 shadow-sm"
                            >


                                <div
                                    class="card-body p-4"
                                >


                                    <div
                                        class="row align-items-center g-4"
                                    >


                                        <div
                                            class="col-lg-9"
                                        >


                                            <div
                                                class="d-flex align-items-center gap-2 mb-3"
                                            >


                                                <i
                                                    class="bi bi-airplane aerolinea-icono"
                                                ></i>


                                                <span
                                                    class="aerolinea"
                                                >


                                                    <?php

                                                    echo htmlspecialchars(
                                                        $vuelo[
                                                            "nombreAerolinea"
                                                        ]
                                                    );

                                                    ?>


                                                </span>


                                            </div>



                                            <div
                                                class="row align-items-center"
                                            >


                                                <div
                                                    class="col-md-5"
                                                >


                                                    <strong
                                                        class="ruta-ciudad"
                                                    >


                                                        <?php

                                                        echo htmlspecialchars(
                                                            $vuelo[
                                                                "origenVuelo"
                                                            ]
                                                        );

                                                        ?>


                                                    </strong>


                                                    <span
                                                        class="ruta-label"
                                                    >

                                                        Salida

                                                    </span>


                                                </div>



                                                <div
                                                    class="col-md-2 text-center"
                                                >


                                                    <div
                                                        class="linea-vuelo"
                                                    >


                                                        <i
                                                            class="bi bi-airplane-fill"
                                                        ></i>


                                                    </div>


                                                </div>



                                                <div
                                                    class="col-md-5"
                                                >


                                                    <strong
                                                        class="ruta-ciudad"
                                                    >


                                                        <?php

                                                        echo htmlspecialchars(
                                                            $vuelo[
                                                                "destinoVuelo"
                                                            ]
                                                        );

                                                        ?>


                                                    </strong>


                                                    <span
                                                        class="ruta-label"
                                                    >

                                                        Llegada

                                                    </span>


                                                </div>


                                            </div>



                                            <div
                                                class="d-flex flex-wrap gap-4 mt-4"
                                            >


                                                <div
                                                    class="dato-vuelo"
                                                >


                                                    <i
                                                        class="bi bi-calendar3"
                                                    ></i>


                                                    <span>


                                                        <?php

                                                        echo htmlspecialchars(
                                                            $vuelo[
                                                                "fechaSalidaVuelo"
                                                            ]
                                                        );

                                                        ?>


                                                    </span>


                                                </div>



                                                <div
                                                    class="dato-vuelo"
                                                >


                                                    <i
                                                        class="bi bi-clock"
                                                    ></i>


                                                    <span>


                                                        <?php

                                                        echo htmlspecialchars(
                                                            substr($vuelo[
                                                                "horaSalidaVuelo"
                                                            ], 0, 5)
                                                        );

                                                        ?>


                                                    </span>


                                                </div>



                                                <div
                                                    class="dato-vuelo"
                                                >


                                                    <i
                                                        class="bi bi-person"
                                                    ></i>


                                                    <span>


                                                        <?php

                                                        echo htmlspecialchars(
                                                            $vuelo[
                                                                "asientosDisponibles"
                                                            ]
                                                        );

                                                        ?>


                                                        asientos


                                                    </span>


                                                </div>


                                            </div>


                                        </div>



                                        <div
                                            class="col-lg-3"
                                        >


                                            <div
                                                class="precio-vuelo"
                                            >


                                                <span
                                                    class="precio-label"
                                                >

                                                    Precio

                                                </span>


                                                <?php if ($vuelo["descuentoPromocion"] > 0): ?>

                                                <div class="mb-1">

                                                    <span class="badge bg-success">
                                                        <?php echo $vuelo["descuentoPromocion"]; ?>% OFF
                                                    </span>

                                                </div>

                                                <div class="text-muted text-decoration-line-through">

                                                    $ <?php echo number_format(
                                                        $vuelo["precioVuelo"],
                                                        2,
                                                        ",",
                                                        "."
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>

                                            <strong>

                                                $ <?php echo number_format(
                                                    $vuelo["precioConDescuento"],
                                                    2,
                                                    ",",
                                                    "."
                                                ); ?>

                                            </strong>


                                                <a
                                                    href="vueloElegido.php?cantidadPasajeros=<?= $cantidadPasajeros ?>&amp;codVuelo=<?php echo $vuelo['codVuelo']; ?>&tramo=ida&tipoViaje=<?php echo urlencode($tipoViaje); ?>&origen=<?php echo urlencode($origen); ?>&destino=<?php echo urlencode($destino); ?>&fechaIda=<?php echo urlencode($fechaIda); ?>&fechaVuelta=<?php echo urlencode($fechaVuelta); ?>"
                                                    class="btn btn-nuvia"
                                                >
                                                    Elegir vuelo
                                                </a>

                                            </div>


                                        </div>


                                    </div>


                                </div>


                            </div>


                        <?php endforeach; ?>


                    </div>

                    <?php
                        $pagina = $paginaIda;
                        $totalPaginas = $totalPaginasIda;
                        $parametroPaginacion = "paginaIda";
                        $anclaPaginacion = "#vuelo-ida";

                        include "php/paginacionVista.php";
                    ?>

                <?php else: ?>


                    <div
                        class="card sin-vuelos border-0 shadow-sm mb-5"
                    >


                        <div
                            class="card-body py-5 text-center"
                        >


                            <i
                                class="bi bi-airplane icono-sin-vuelos"
                            ></i>


                            <h2 class="h5">

                                No encontramos vuelos de ida

                            </h2>


                            <p class="text-muted mb-0">
                                No hay vuelos disponibles para esta ruta
                                en la fecha seleccionada ni en fechas cercanas.
                            </p>


                        </div>


                    </div>


                <?php endif; ?>



                <!-- VUELTA-->

                <?php if ($tipoViaje === "idaVuelta"): ?>


                    <hr class="my-5">


                    <div
                        id="vuelo-vuelta"
                        class="mb-4"
                    >


                        <h2 class="h4 mb-1">


                            <i
                                class="bi bi-arrow-left"
                            ></i>


                            Vuelo de vuelta


                        </h2>


                    </div>

                    <?php if ($mensajeFechasCercanasVuelta): ?>
                        <div class="alert alert-info mb-4" role="alert">
                            No encontramos vuelos de vuelta para la fecha seleccionada.
                            Te mostramos vuelos disponibles en fechas cercanas.
                        </div>
                    <?php endif; ?>

                    <?php if (
                        $cantidadVuelta > 0
                    ): ?>


                        <div
                            class="d-flex flex-column gap-3"
                        >


                            <?php foreach (
                                $vuelosVuelta
                                as $vuelo
                            ): ?>


                                <div
                                    class="card vuelo-card border-0 shadow-sm"
                                >


                                    <div
                                        class="card-body p-4"
                                    >


                                        <div
                                            class="row align-items-center g-4"
                                        >


                                            <div
                                                class="col-lg-9"
                                            >


                                                <div
                                                    class="d-flex align-items-center gap-2 mb-3"
                                                >


                                                    <i
                                                        class="bi bi-airplane aerolinea-icono"
                                                    ></i>


                                                    <span
                                                        class="aerolinea"
                                                    >


                                                        <?php

                                                        echo htmlspecialchars(
                                                            $vuelo[
                                                                "nombreAerolinea"
                                                            ]
                                                        );

                                                        ?>


                                                    </span>


                                                </div>



                                                <div
                                                    class="row align-items-center"
                                                >


                                                    <div
                                                        class="col-md-5"
                                                    >


                                                        <strong
                                                            class="ruta-ciudad"
                                                        >


                                                            <?php

                                                            echo htmlspecialchars(
                                                                $vuelo[
                                                                    "origenVuelo"
                                                                ]
                                                            );

                                                            ?>


                                                        </strong>


                                                        <span
                                                            class="ruta-label"
                                                        >

                                                            Salida

                                                        </span>


                                                    </div>



                                                    <div
                                                        class="col-md-2 text-center"
                                                    >


                                                        <div
                                                            class="linea-vuelo"
                                                        >


                                                            <i
                                                                class="bi bi-airplane-fill"
                                                            ></i>


                                                        </div>


                                                    </div>



                                                    <div
                                                        class="col-md-5"
                                                    >


                                                        <strong
                                                            class="ruta-ciudad"
                                                        >


                                                            <?php

                                                            echo htmlspecialchars(
                                                                $vuelo[
                                                                    "destinoVuelo"
                                                                ]
                                                            );

                                                            ?>


                                                        </strong>


                                                        <span
                                                            class="ruta-label"
                                                        >

                                                            Llegada

                                                        </span>


                                                    </div>


                                                </div>



                                                <div
                                                    class="d-flex flex-wrap gap-4 mt-4"
                                                >


                                                    <div
                                                        class="dato-vuelo"
                                                    >


                                                        <i
                                                            class="bi bi-calendar3"
                                                        ></i>


                                                        <span>


                                                            <?php

                                                            echo htmlspecialchars(
                                                                $vuelo[
                                                                    "fechaSalidaVuelo"
                                                                ]
                                                            );

                                                            ?>


                                                        </span>


                                                    </div>



                                                    <div
                                                        class="dato-vuelo"
                                                    >


                                                        <i
                                                            class="bi bi-clock"
                                                        ></i>


                                                        <span>


                                                            <?php

                                                            echo htmlspecialchars(
                                                                substr($vuelo[
                                                                    "horaSalidaVuelo"
                                                                ], 0, 5)
                                                            );

                                                            ?>


                                                        </span>


                                                    </div>



                                                    <div
                                                        class="dato-vuelo"
                                                    >


                                                        <i
                                                            class="bi bi-person"
                                                        ></i>


                                                        <span>


                                                            <?php

                                                            echo htmlspecialchars(
                                                                $vuelo[
                                                                    "asientosDisponibles"
                                                                ]
                                                            );

                                                            ?>


                                                            asientos


                                                        </span>


                                                    </div>


                                                </div>


                                            </div>



                                            <div
                                                class="col-lg-3"
                                            >


                                                <div
                                                    class="precio-vuelo"
                                                >


                                                    <span
                                                        class="precio-label"
                                                    >

                                                        Precio

                                                    </span>


                                                    <?php if ($vuelo["descuentoPromocion"] > 0): ?>

                                                    <div class="mb-1">

                                                        <span class="badge bg-success">
                                                            <?php echo $vuelo["descuentoPromocion"]; ?>% OFF
                                                        </span>

                                                    </div>

                                                    <div class="text-muted text-decoration-line-through">

                                                        $ <?php echo number_format(
                                                            $vuelo["precioVuelo"],
                                                            2,
                                                            ",",
                                                            "."
                                                        ); ?>

                                                    </div>

                                                <?php endif; ?>

                                                <strong>

                                                    $ <?php echo number_format(
                                                        $vuelo["precioConDescuento"],
                                                        2,
                                                        ",",
                                                        "."
                                                    ); ?>

                                                </strong>


                                                    <a
                                                        href="vueloElegido.php?cantidadPasajeros=<?= $cantidadPasajeros ?>&amp;codVuelo=<?php echo $vuelo['codVuelo']; ?>&tramo=vuelta&tipoViaje=<?php echo urlencode($tipoViaje); ?>&origen=<?php echo urlencode($origen); ?>&destino=<?php echo urlencode($destino); ?>&fechaIda=<?php echo urlencode($fechaIda); ?>&fechaVuelta=<?php echo urlencode($fechaVuelta); ?>&etapa=vuelta&reservaIda=<?php echo $reservaIda; ?>"
                                                        class="btn btn-nuvia"
                                                    >
                                                        Elegir vuelo
                                                    </a>


                                                </div>


                                            </div>


                                        </div>


                                    </div>


                                </div>


                            <?php endforeach; ?>

                            <?php
                                $pagina = $paginaVuelta;
                                $totalPaginas = $totalPaginasVuelta;
                                $parametroPaginacion = "paginaVuelta";
                                $anclaPaginacion = "#vuelo-vuelta";

                                include "php/paginacionVista.php";
                            ?>

                        </div>


                    <?php else: ?>


                        <div
                            class="card sin-vuelos border-0 shadow-sm"
                        >


                            <div
                                class="card-body py-5 text-center"
                            >


                                <i
                                    class="bi bi-airplane icono-sin-vuelos"
                                ></i>


                                <h2 class="h5">

                                    No encontramos vuelos de vuelta

                                </h2>


                                <p class="text-muted mb-0">
                                    No hay vuelos disponibles para esta ruta
                                    en la fecha seleccionada ni en fechas cercanas.
                                </p>


                            </div>


                        </div>


                    <?php endif; ?>


                <?php endif; ?>


            </section>


        </div>


    </div>


</main>

<?php include "includes/footer.php"; ?>

<script src="js/bootstrap.bundle.min.js"></script>

</body>

</html>