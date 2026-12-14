<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

include("php/conexionBD.php");

// OBTENER AEROPUERTOS PARA EL BUSCADOR

$consultaAeropuertos = $conexion->query("
    SELECT
        a.codigoIATA,
        a.nombreAeropuerto,
        c.nombreCiudad,
        p.nombrePais
    FROM aeropuertos a
    INNER JOIN ciudades c ON a.codCiudad = c.codCiudad
    INNER JOIN paises p ON c.codPais = p.codPais
    ORDER BY c.nombreCiudad ASC, a.codigoIATA ASC
");

// OBTENER AEROPUERTOS PARA EL FORMULARIO DE DESTINOS

$consultaOrigenes = $conexion->query("
    SELECT
        a.codigoIATA,
        a.nombreAeropuerto,
        c.nombreCiudad,
        p.nombrePais
    FROM aeropuertos a
    INNER JOIN ciudades c ON a.codCiudad = c.codCiudad
    INNER JOIN paises p ON c.codPais = p.codPais
    ORDER BY c.nombreCiudad ASC, a.codigoIATA ASC
");
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia</title>

    <link rel="icon" href="imagenes/logo.png" type="image/png">

    <link rel="stylesheet" href="css/bootstrap.min.css">

    <link rel="stylesheet" href="css/bootstrap-icons.css">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261213pasajeros">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css"
    >
</head>

<body class="nuvia-home nuvia-navbar">

<?php include("includes/navbar.php"); ?>


<!-- =========================================
     HERO
========================================= -->
<main id="contenido-principal" tabindex="-1">

    <div class="hero">
    
        <!-- =====================================
             BUSCADOR DE VUELOS
        ===================================== -->
    
        <div id="buscador" class="contenedor-buscador">
    
            <div class="tipo-viaje">
    
                <p class="titulo-buscador">
                    Encontrá el
                    <strong>vuelo ideal</strong>
                    para tu próximo viaje
                </p>
    
                <!-- IDA Y VUELTA -->
    
                <input
                    type="radio"
                    name="tipoViaje"
                    id="ida-vuelta"
                    value="idaVuelta"
                    checked
                >
    
                <label for="ida-vuelta">
                    Ida y vuelta
                </label>
    
                <!-- SOLO IDA -->
    
                <input
                    type="radio"
                    name="tipoViaje"
                    id="solo-ida"
                    value="soloIda"
                >
    
                <label for="solo-ida">
                    Solo ida
                </label>
    
            </div>
    
    
            <!-- FORMULARIO DE BÚSQUEDA -->
    
            <form action="resultadosVuelos.php" method="GET">
    
                <input
                    type="hidden"
                    id="tipoViajeForm"
                    name="tipoViaje"
                    value="idaVuelta"
                >
    
                <div id="buscador-ing-datos">
    
                    <div class="row g-0">
    
                        <!-- ORIGEN -->
    
                        <div class="col-md-3">
    
                            <input maxlength="200"
                                type="text"
                                class="form-control"
                                name="origen"
                                placeholder="Desde"
                                list="aeropuertos"
                                autocomplete="off"
                            >
    
                        </div>
    
    
                        <!-- DESTINO -->
    
                        <div class="col-md-3">
    
                            <input maxlength="200"
                                type="text"
                                class="form-control"
                                name="destino"
                                placeholder="Hacia"
                                list="aeropuertos"
                                autocomplete="off"
                            >
    
                        </div>
    
    
                        <!-- FECHAS -->
    
                        <div class="col-md-3">
    
                            <div class="campo-fecha-buscador">
    
                                <input
                                    type="text"
                                    id="fechaViaje"
                                    class="form-control"
                                    placeholder="Seleccioná fecha"
                                    aria-label="Fechas del viaje"
                                    readonly
                                >
    
                                <button
                                    type="button"
                                    id="limpiarFecha"
                                    class="limpiar-fecha"
                                    aria-label="Eliminar fechas seleccionadas"
                                    title="Eliminar fechas"
                                    hidden
                                >
                                    &times;
                                </button>
    
                            </div>
    
                            <input
                                type="hidden"
                                id="fechaIda"
                                name="fechaIda"
                            >
    
                            <input
                                type="hidden"
                                id="fechaVuelta"
                                name="fechaVuelta"
                            >
    
                        </div>
    
    
                        <!-- CANTIDAD DE PASAJEROS -->
                        <div class="col-md-2 campo-cantidad-buscador">
                            <select name="cantidadPasajeros" class="form-select" aria-label="Cantidad de pasajeros" required>
                                <?php for ($i = 1; $i <= 10; $i++) { ?>
                                    <option value="<?= $i ?>"><?= $i ?> <?= $i === 1 ? 'pasajero' : 'pasajeros' ?></option>
                                <?php } ?>
                            </select>
                        </div>
    
                        <!-- BOTÓN BUSCAR -->
    
                        <div class="col-md-1 campo-boton-buscar">
    
                            <button
                                type="submit"
                                class="buscar"
                                aria-label="Buscar vuelos"
                            >
                                →
                            </button>
    
                        </div>
    
                    </div>
    
                </div>
    
    
                <!-- LISTA DE AEROPUERTOS -->
    
                <datalist id="aeropuertos">
    
                    <?php while ($aeropuerto = $consultaAeropuertos->fetch_assoc()) {
    
                        $nombreCompleto =
                            $aeropuerto["nombreCiudad"]
                            . " - "
                            . $aeropuerto["codigoIATA"]
                            . " - "
                            . $aeropuerto["nombreAeropuerto"];
                    ?>
    
                        <option
                            value="<?= htmlspecialchars(
                                $nombreCompleto,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        ></option>
    
                    <?php } ?>
    
                </datalist>
    
            </form>
    
        </div>
    
    
        <!-- =====================================
             DESTINOS DESTACADOS
        ===================================== -->
    
        <section id="destinos" class="destinos-destacados">
    
            <h2 class="titulo-destino">
                Viajá por el mundo
            </h2>
    
    
            <div class="carrusel-destinos">
    
                <!-- FLECHA ANTERIOR -->
    
                <button
                    type="button"
                    class="flecha-destino flecha-anterior"
                    id="destinoAnterior"
                    aria-label="Ver destino anterior"
                >
                    &#10094;
                </button>
    
    
                <!-- TARJETAS -->
    
                <div
                    class="contenedor-tarjetas"
                    id="carruselTarjetas"
                    role="region"
                    aria-label="Destinos destacados"
                >
    
                    <!-- BRASIL -->
    
                    <button
                        type="button"
                        class="tarjeta-destino"
                        onclick="abrirOferta('Río de Janeiro - GIG - Aeropuerto Internacional de Río de Janeiro-Galeão', this)"
                        aria-label="Buscar vuelos a Río de Janeiro, Brasil"
                    >
    
                        <img
                            src="imagenes/brasil.jpg"
                            alt="Brasil, Río de Janeiro"
                            title="Brasil, Río de Janeiro"
                        >
    
                        <span class="titulo-tarjeta">
                            Brasil, Río de Janeiro
                        </span>
    
                    </button>
    
    
                    <!-- BUENOS AIRES -->
    
                    <button
                        type="button"
                        class="tarjeta-destino"
                        onclick="abrirOferta('Buenos Aires - EZE - Aeropuerto Internacional Ministro Pistarini', this)"
                        aria-label="Buscar vuelos a Buenos Aires, Argentina"
                    >
    
                        <img
                            src="imagenes/bsas.jpg"
                            alt="Argentina, Buenos Aires"
                            title="Argentina, Buenos Aires"
                        >
    
                        <span class="titulo-tarjeta">
                            Argentina, Buenos Aires
                        </span>
    
                    </button>
    
    
                    <!-- MADRID -->
    
                    <button
                        type="button"
                        class="tarjeta-destino"
                        onclick="abrirOferta('Madrid - MAD - Aeropuerto Adolfo Suárez Madrid-Barajas', this)"
                        aria-label="Buscar vuelos a Madrid, España"
                    >
    
                        <img
                            src="imagenes/madrid.jpg"
                            alt="España, Madrid"
                            title="España, Madrid"
                        >
    
                        <span class="titulo-tarjeta">
                            España, Madrid
                        </span>
    
                    </button>
    
    
                    <!-- ROMA -->
    
                    <button
                        type="button"
                        class="tarjeta-destino"
                        onclick="abrirOferta('Roma - FCO - Aeropuerto Internacional Leonardo da Vinci', this)"
                        aria-label="Buscar vuelos a Roma, Italia"
                    >
    
                        <img
                            src="imagenes/roma.jpg"
                            alt="Italia, Roma"
                            title="Italia, Roma"
                        >
    
                        <span class="titulo-tarjeta">
                            Italia, Roma
                        </span>
    
                    </button>
    
                </div>
    
    
                <!-- FLECHA SIGUIENTE -->
    
                <button
                    type="button"
                    class="flecha-destino flecha-siguiente"
                    id="destinoSiguiente"
                    aria-label="Ver siguiente destino"
                >
                    &#10095;
                </button>
    
            </div>
    
    
            <!-- INDICADORES -->
    
            <div class="indicadores-destinos" id="indicadoresDestinos">
    
                <button
                    type="button"
                    class="indicador-destino activo"
                    data-destino="0"
                    aria-label="Ver Brasil"
                ></button>
    
                <button
                    type="button"
                    class="indicador-destino"
                    data-destino="1"
                    aria-label="Ver Buenos Aires"
                ></button>
    
                <button
                    type="button"
                    class="indicador-destino"
                    data-destino="2"
                    aria-label="Ver Madrid"
                ></button>
    
                <button
                    type="button"
                    class="indicador-destino"
                    data-destino="3"
                    aria-label="Ver Roma"
                ></button>
    
            </div>
    
        </section>
    
    </div>

</main>


<!-- =========================================
     FOOTER
========================================= -->

<?php include("includes/footer.php"); ?>


<!-- =========================================
     MODAL DE DESTINOS
========================================= -->


<dialog id="modalOferta" class="modal-oferta" aria-labelledby="tituloOferta">

    <div class="modal-oferta-contenido">

        <!-- CERRAR MODAL -->

        <button
            type="button"
            class="cerrar-oferta"
            onclick="cerrarOferta()"
            aria-label="Cerrar"
        >

            <span aria-hidden="true">×</span>

        </button>


        <h2 id="tituloOferta">
            Encontrá tu vuelo
        </h2>

        <p class="destino-oferta">
            Destino:
            <strong id="nombreDestinoOferta"></strong>
        </p>


        <form action="resultadosVuelos.php" method="GET">

            <!-- SOLO IDA -->

            <input
                type="hidden"
                name="tipoViaje"
                value="soloIda"
            >


            <!-- DESTINO ELEGIDO -->

            <input maxlength="200"
                type="hidden"
                name="destino"
                id="destinoOferta"
            >


            <!-- ORIGEN -->

            <div class="campo-oferta">

                <label for="origenOferta">
                    ¿Desde dónde viajás?
                </label>

                <select
                    name="origen"
                    id="origenOferta"
                    required
                >

                    <option value="">
                        Seleccioná un aeropuerto
                    </option>

                    <?php while ($origenBD = $consultaOrigenes->fetch_assoc()) {

                        $origenCompleto =
                            $origenBD["nombreCiudad"]
                            . " - "
                            . $origenBD["codigoIATA"]
                            . " - "
                            . $origenBD["nombreAeropuerto"];

                    ?>

                        <option
                            value="<?= htmlspecialchars(
                                $origenCompleto,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                            <?= htmlspecialchars(
                                $origenCompleto,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </option>

                    <?php } ?>

                </select>

            </div>


            <!-- FECHA -->

            <div class="campo-oferta">

                <label for="fechaOferta">
                    Fecha de ida
                </label>

                <input
                    type="date"
                    name="fechaIda"
                    id="fechaOferta"
                    required
                >

            </div>


            <div class="campo-oferta">
                <label for="cantidadOferta">Cantidad de pasajeros</label>
                <select name="cantidadPasajeros" id="cantidadOferta" required>
                    <?php for ($i = 1; $i <= 10; $i++) { ?>
                        <option value="<?= $i ?>"><?= $i ?> <?= $i === 1 ? 'pasajero' : 'pasajeros' ?></option>
                    <?php } ?>
                </select>
            </div>

            <!-- BUSCAR -->

            <button
                type="submit"
                class="boton-buscar-oferta"
            >
                Buscar vuelos
            </button>

        </form>

    </div>

</dialog>



<!-- =========================================
     JAVASCRIPT
========================================= -->

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>

// =========================================
// VARIABLES DEL BUSCADOR
// =========================================

const radioIdaVuelta = document.getElementById("ida-vuelta");
const radioSoloIda = document.getElementById("solo-ida");

const fechaIda = document.getElementById("fechaIda");
const fechaVuelta = document.getElementById("fechaVuelta");

const tipoViajeForm = document.getElementById("tipoViajeForm");

const campoFechaViaje = document.getElementById("fechaViaje");
const botonLimpiarFecha = document.getElementById("limpiarFecha");

let primeraFecha = null;


// =========================================
// VISIBILIDAD DEL BOTÓN LIMPIAR FECHA
// =========================================

function actualizarBotonLimpiarFecha() {

    botonLimpiarFecha.hidden =
        campoFechaViaje.value.trim() === ""
        && fechaIda.value === ""
        && fechaVuelta.value === "";

}


// =========================================
// CALENDARIO
// =========================================

const calendario = flatpickr("#fechaViaje", {

    mode: "range",

    dateFormat: "d/m/Y",

    minDate: "today",

    disableMobile: true,

    locale: {

        firstDayOfWeek: 1,

        rangeSeparator: " - ",

        weekdays: {

            shorthand: [
                "Dom", "Lun", "Mar", "Mié",
                "Jue", "Vie", "Sáb"
            ],

            longhand: [
                "Domingo",
                "Lunes",
                "Martes",
                "Miércoles",
                "Jueves",
                "Viernes",
                "Sábado"
            ]

        },

        months: {

            shorthand: [
                "Ene", "Feb", "Mar", "Abr",
                "May", "Jun", "Jul", "Ago",
                "Sep", "Oct", "Nov", "Dic"
            ],

            longhand: [
                "Enero",
                "Febrero",
                "Marzo",
                "Abril",
                "Mayo",
                "Junio",
                "Julio",
                "Agosto",
                "Septiembre",
                "Octubre",
                "Noviembre",
                "Diciembre"
            ]

        }

    },


    onChange: function(selectedDates, dateStr, instance) {

        // LIMPIAR FECHAS

        if (selectedDates.length === 0) {

            primeraFecha = null;

            fechaIda.value = "";
            fechaVuelta.value = "";

            actualizarBotonLimpiarFecha();

            return;

        }


        // SOLO IDA

        if (radioSoloIda.checked) {

            fechaIda.value = instance.formatDate(
                selectedDates[0],
                "Y-m-d"
            );

            fechaVuelta.value = "";

            actualizarBotonLimpiarFecha();

            instance.close();

            return;

        }


        // IDA Y VUELTA

        if (selectedDates.length === 1) {

            primeraFecha = selectedDates[0];

            fechaIda.value = instance.formatDate(
                primeraFecha,
                "Y-m-d"
            );

            fechaVuelta.value = "";

        }


        if (selectedDates.length === 2) {

            const ida = selectedDates[0];
            const vuelta = selectedDates[1];

            fechaIda.value = instance.formatDate(
                ida,
                "Y-m-d"
            );

            fechaVuelta.value = instance.formatDate(
                vuelta,
                "Y-m-d"
            );

            instance.close();

        }

        actualizarBotonLimpiarFecha();

    }

});


// =========================================
// LIMPIAR FECHAS DEL BUSCADOR
// =========================================

function limpiarFechasBuscador() {

    primeraFecha = null;

    calendario.clear();

    campoFechaViaje.value = "";

    fechaIda.value = "";
    fechaVuelta.value = "";

    calendario.close();

    actualizarBotonLimpiarFecha();

}


// =========================================
// BOTÓN ELIMINAR FECHAS
// =========================================

botonLimpiarFecha.addEventListener("click", function(event) {

    event.preventDefault();
    event.stopPropagation();

    limpiarFechasBuscador();

    campoFechaViaje.focus();

    calendario.close();

});


// =========================================
// CAMBIAR A SOLO IDA
// =========================================

radioSoloIda.addEventListener("change", function() {

    tipoViajeForm.value = "soloIda";

    limpiarFechasBuscador();

    calendario.set("mode", "single");

    campoFechaViaje.placeholder =
        "Seleccioná fecha de ida";

});


// =========================================
// CAMBIAR A IDA Y VUELTA
// =========================================

radioIdaVuelta.addEventListener("change", function() {

    tipoViajeForm.value = "idaVuelta";

    limpiarFechasBuscador();

    calendario.set("mode", "range");

    campoFechaViaje.placeholder =
        "Seleccioná ida y vuelta";

});


// =========================================
// RESTAURAR ESTADO AL VOLVER A LA PÁGINA
// =========================================

window.addEventListener("pageshow", function() {

    const soloIda = radioSoloIda.checked;

    const idaGuardada = fechaIda.value;
    const vueltaGuardada = fechaVuelta.value;

    tipoViajeForm.value = soloIda
        ? "soloIda"
        : "idaVuelta";

    calendario.set(
        "mode",
        soloIda ? "single" : "range"
    );

    campoFechaViaje.placeholder = soloIda
        ? "Seleccioná fecha de ida"
        : "Seleccioná ida y vuelta";

    const fechasGuardadas = [];

    if (idaGuardada !== "") {

        fechasGuardadas.push(idaGuardada);

        if (!soloIda && vueltaGuardada !== "") {

            fechasGuardadas.push(vueltaGuardada);

        }

    }

    if (fechasGuardadas.length > 0) {

        calendario.setDate(
            fechasGuardadas,
            false,
            "Y-m-d"
        );

    } else {

        calendario.clear(false);

    }

    const fechasSeleccionadas = calendario.selectedDates;

    primeraFecha = fechasSeleccionadas.length > 0
        ? fechasSeleccionadas[0]
        : null;

    fechaIda.value = fechasSeleccionadas.length > 0
        ? calendario.formatDate(fechasSeleccionadas[0], "Y-m-d")
        : "";

    fechaVuelta.value = !soloIda && fechasSeleccionadas.length > 1
        ? calendario.formatDate(fechasSeleccionadas[1], "Y-m-d")
        : "";

    actualizarBotonLimpiarFecha();

});

actualizarBotonLimpiarFecha();


// =========================================
// ABRIR MODAL DE DESTINO
// =========================================

let botonQueAbrioOferta = null;

function abrirOferta(destino, boton) {
    const modal = document.getElementById("modalOferta");

    botonQueAbrioOferta = boton;
    document.getElementById("destinoOferta").value = destino;
    document.getElementById("nombreDestinoOferta").textContent = destino;

    modal.showModal();
    document.getElementById("origenOferta").focus();
}


// =========================================
// CERRAR MODAL DE DESTINO
// =========================================

function cerrarOferta() {
    document.getElementById("modalOferta").close();
}

document.getElementById("modalOferta").addEventListener("close", () => {
    botonQueAbrioOferta?.focus();
});


// =========================================
// CARRUSEL DE DESTINOS
// =========================================

const carrusel = document.getElementById("carruselTarjetas");

const tarjetas = Array.from(
    carrusel.querySelectorAll(".tarjeta-destino")
);

const indicadores = Array.from(
    document.querySelectorAll(".indicador-destino")
);

const botonAnterior = document.getElementById("destinoAnterior");

const botonSiguiente = document.getElementById("destinoSiguiente");

const pantallaCelular = window.matchMedia("(max-width: 767px)");

const movimientoReducido = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
);

let destinoActual = 0;

let intervaloCarrusel = null;


// ACTUALIZAR INDICADORES

function actualizarIndicadores() {

    indicadores.forEach(function(indicador, indice) {

        indicador.classList.toggle(
            "activo",
            indice === destinoActual
        );

    });

}


// MOSTRAR UN DESTINO

function mostrarDestino(indice) {

    if (!pantallaCelular.matches) {
        return;
    }

    destinoActual = (
        indice + tarjetas.length
    ) % tarjetas.length;

    carrusel.scrollTo({

        left: tarjetas[destinoActual].offsetLeft -
              tarjetas[0].offsetLeft,

        behavior: movimientoReducido.matches
            ? "instant"
            : "smooth"

    });

    actualizarIndicadores();

}


// SIGUIENTE DESTINO

botonSiguiente.addEventListener("click", function() {

    mostrarDestino(destinoActual + 1);

    reiniciarCarrusel();

});


// DESTINO ANTERIOR

botonAnterior.addEventListener("click", function() {

    mostrarDestino(destinoActual - 1);

    reiniciarCarrusel();

});


// INDICADORES

indicadores.forEach(function(indicador, indice) {

    indicador.addEventListener("click", function() {

        mostrarDestino(indice);

        reiniciarCarrusel();

    });

});


// DETECTAR DESLIZAMIENTO CON EL DEDO

let temporizadorScroll;

carrusel.addEventListener("scroll", function() {

    if (!pantallaCelular.matches) {
        return;
    }

    clearTimeout(temporizadorScroll);

    temporizadorScroll = setTimeout(function() {

        let distanciaMinima = Infinity;
        let indiceMasCercano = 0;

        tarjetas.forEach(function(tarjeta, indice) {

            const posicion =
                tarjeta.offsetLeft - tarjetas[0].offsetLeft;

            const distancia = Math.abs(
                carrusel.scrollLeft - posicion
            );

            if (distancia < distanciaMinima) {

                distanciaMinima = distancia;
                indiceMasCercano = indice;

            }

        });

        destinoActual = indiceMasCercano;

        actualizarIndicadores();

    }, 100);

}, { passive: true });


// CAMBIO AUTOMÁTICO

function iniciarCarrusel() {

    detenerCarrusel();

    if (
        !pantallaCelular.matches ||
        movimientoReducido.matches ||
        document.hidden
    ) {
        return;
    }

    intervaloCarrusel = setInterval(function() {

        mostrarDestino(destinoActual + 1);

    }, 4000);

}


// DETENER CAMBIO AUTOMÁTICO

function detenerCarrusel() {

    if (intervaloCarrusel !== null) {

        clearInterval(intervaloCarrusel);

        intervaloCarrusel = null;

    }

}


// REINICIAR TEMPORIZADOR

function reiniciarCarrusel() {

    iniciarCarrusel();

}


// PAUSAR MIENTRAS EL USUARIO INTERACTÚA

carrusel.addEventListener("touchstart", detenerCarrusel, {
    passive: true
});

carrusel.addEventListener("touchend", reiniciarCarrusel, {
    passive: true
});

carrusel.addEventListener("focusin", detenerCarrusel);

carrusel.addEventListener("focusout", reiniciarCarrusel);

carrusel.addEventListener("mouseenter", detenerCarrusel);

carrusel.addEventListener("mouseleave", reiniciarCarrusel);


// CAMBIOS DE TAMAÑO DE PANTALLA

pantallaCelular.addEventListener("change", function() {

    destinoActual = 0;

    carrusel.scrollLeft = 0;

    actualizarIndicadores();

    iniciarCarrusel();

});

movimientoReducido.addEventListener("change", iniciarCarrusel);

document.addEventListener("visibilitychange", iniciarCarrusel);


// INICIAR

actualizarIndicadores();

iniciarCarrusel();

</script>


<!-- BOOTSTRAP: SE CARGA UNA SOLA VEZ -->

<script src="<?= htmlspecialchars(
    urlApp('js/bootstrap.bundle.min.js'),
    ENT_QUOTES,
    'UTF-8'
) ?>"></script>

</body>
</html>