<?php
require_once __DIR__ . "/../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../php/formularios.php';
prepararFormulario('admin/perfilAdmin.php');

require_once __DIR__ . '/../includes/verificarRol.php';
verificarRol('administrador');

include "../php/conexionBD.php";
include "../php/consultasUsuarios.php";

$codAdmin = $_SESSION["codUsuario"];

// SI SE ENVIO EL FORMULARIO

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = obtenerTexto(($_POST["nombreUsuario"] ?? ""));
    $email = obtenerTexto(($_POST["emailUsuario"] ?? ""));
    $telefono = obtenerTexto(($_POST["telefonoUsuario"] ?? ""));

    //Verificar que el mail ingresado no esté en uso por otra cuenta
    $existente = validarEmail($email) === "" ? obtenerUsuarioPorEmail($conexion, $email) : null;

    if (($mensaje = erroresCampos(["Nombre" => validarNombre($nombre), "Correo" => validarEmail($email), "Teléfono" => validarTelefono($telefono)])) !== "") {
        $error = true;
    } elseif ($existente && (int) $existente["codUsuario"] !== $codAdmin) {
        
        $mensaje = "Ese email ya está en uso por otra cuenta.";
        $error = true;

    } else {
        // ACTUALIZAR DATOS DEL ADMIN

        if (modificarUsuario($conexion, $codAdmin, $nombre, $email, $telefono)) {
            // REDIRIGIR DESPUES DE GUARDAR
            header("Location: perfilAdmin.php?actualizado=1");
            exit;
        } else {
            $mensaje = "Ocurrió un error al actualizar los datos.";
            $error = true;
        }
    }
}

// MOSTRAR MENSAJE SOLO SI SE ACABA DE ACTUALIZAR
if (isset($_GET["actualizado"])) {
    $mensaje = "Los datos se actualizaron correctamente.";
}

// BUSCAR LOS DATOS DEL ADMIN
$admin = obtenerUsuario($conexion, $codAdmin);

// PRG: recuperar sólo presentación y valores no sensibles.
extract(terminarFormulario('admin/perfilAdmin.php', [
    'mensaje' => $mensaje ?? '',
    'error' => $error ?? ''
], ['nombreUsuario', 'emailUsuario', 'telefonoUsuario']), EXTR_OVERWRITE);


if ($admin) {
    foreach (['nombreUsuario', 'emailUsuario', 'telefonoUsuario'] as $campo) {
        if (isset($_POST[$campo])) $admin[$campo] = $_POST[$campo];
    }
}

?>

<!DOCTYPE html>

<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title> Nuvia - Administrador </title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(urlApp('imagenes/logo.png'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/bootstrap-icons.css'), ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('css/estilos.css'), ENT_QUOTES, 'UTF-8') ?>">
    
</head>

<body class="nuvia-panel nuvia-navbar">
    <?php include __DIR__ . "/includes/navbarAdmin.php"; ?> 

    <main class="contenido-admin">
        <section class="encabezado-contenido">
            <div>
                <h1>
                    Mi perfil
                </h1>

                <p>
                    Gestioná tus datos personales.
                </p>
            </div>
        </section>

        <?php if (!empty($mensaje)) { ?>

            <div class="alert <?php echo isset($error) ? 'alert-danger' : 'alert-success'; ?>" role="alert">
                <?php echo htmlspecialchars((string) $mensaje, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        <?php } ?>


        <!-- PERFIL -->
        <section class="container-fluid px-0">
            <div class="card border-0 shadow-sm mx-auto tarjeta-perfil">
                <div class="card-body text-center p-4 p-md-5">
                    <div
                        class="icono rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
                        
                    >
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <h2 class="h4 mb-2">
                        Perfil de administrador
                    </h2>

                    <p class="text-muted mb-4">
                        Gestioná la información de tu cuenta.
                    </p>

                    <!-- FORMULARIO -->
                    <form
                        method="POST"
                        action="perfilAdmin.php"
                        class="text-start"
                    >
                        <?= campoTokenFormulario() ?>
                        <div class="row g-4">
                            <!-- NOMBRE -->
                            <div class="col-md-6">
                                <label
                                    for="nombreUsuario"
                                    class="form-label fw-semibold"
                                >
                                    Nombre
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-person"></i>
                                    </span>

                                    <input maxlength="100"
                                        type="text"
                                        class="form-control"
                                        id="nombreUsuario"
                                        name="nombreUsuario"
                                        value="<?php echo htmlspecialchars($admin["nombreUsuario"]); ?>"
                                        required
                                    >
                                </div>
                            </div>

                            <!-- EMAIL -->
                            <div class="col-md-6">
                                <label
                                    for="emailUsuario"
                                    class="form-label fw-semibold"
                                >
                                    Email
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-envelope"></i>
                                    </span>

                                    <input maxlength="100"
                                        type="email"
                                        class="form-control"
                                        id="emailUsuario"
                                        name="emailUsuario"
                                        value="<?php echo htmlspecialchars($admin["emailUsuario"]); ?>"
                                        required
                                    >
                                </div>
                            </div>

                            <!-- TELEFONO -->
                            <div class="col-md-6">
                                <label
                                    for="telefonoUsuario"
                                    class="form-label fw-semibold"
                                >
                                    Teléfono
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-telephone"></i>
                                    </span>

                                    <input minlength="6" pattern="\+?[1-9][0-9]{5,14}" maxlength="16"
                                        type="tel"
                                        class="form-control"
                                        id="telefonoUsuario"
                                        name="telefonoUsuario"
                                        value="<?php echo htmlspecialchars($admin["telefonoUsuario"]); ?>"
                                        required
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- CONTRASEÑA -->
                        <div
                            class="alert mt-4 mb-4 d-flex align-items-center gap-3"
                        >
                            <i class="bi bi-lock-fill fs-4"></i>
                            <div>
                                <strong>
                                    Contraseña
                                </strong>
                                <div class="small text-muted">
                                    Por seguridad, la contraseña no puede
                                    modificarse en este perfil.
                                </div>
                            </div>
                        </div>

                        <!-- BOTON -->
                        <div class="text-end">
                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                <i class="bi bi-check-lg"></i>
                                Guardar cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="<?= htmlspecialchars(urlApp('js/bootstrap.bundle.min.js'), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>

</html>