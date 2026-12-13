<?php
require_once __DIR__ . "/../php/controlEnvios.php";
controlarEnvioFormulario();

require_once __DIR__ . "/../php/validaciones.php";
validarEstructuraSolicitud();
require_once __DIR__ . '/../php/formularios.php';
prepararFormulario('usuario/perfil.php');

require_once __DIR__ . '/../includes/verificarRol.php';
verificarRol('usuario');

include "../php/consultasUsuarios.php";

$codUsuario = (int) $_SESSION["codUsuario"];

$mensaje = null;
$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = obtenerTexto($_POST["nombreUsuario"] ?? "");
    $email = obtenerTexto($_POST["emailUsuario"] ??"");
    $telefono = obtenerTexto($_POST["telefonoUsuario"] ?? "");
    $claveNueva = $_POST["claveNueva"] ?? "";
    $confirmarClave = $_POST["confirmarClave"] ?? "";

    //Validar si la contraseña se cargó
    if (($error = erroresCampos(["Nombre" => validarNombre($nombre), "Correo" => validarEmail($email), "Teléfono" => validarTelefono($telefono), "Contraseña" => $claveNueva !== "" ? validarContrasena($claveNueva, 8, false) : "", "Confirmación" => $claveNueva !== $confirmarClave ? "Las contraseñas no coinciden." : ""])) !== "") {
        // Mostrar el error.
    } elseif ($claveNueva !== "" && validarContrasena($claveNueva, 8, false) !== "") {

        $error = "La contraseña debe tener entre 8 y 72 bytes.";

    } elseif($claveNueva !== $confirmarClave) {

        $error = "Las contraseñas no coinciden.";
    
    } else {

        //Verificar que el email no esté en uso por otra cuenta
        $existente = validarEmail($email) === "" ? obtenerUsuarioPorEmail($conexion, $email) : null;

        if($existente && (int) $existente["codUsuario"] !== $codUsuario) {
            $error = "Ese email ya está en uso por otra cuenta.";
        } else {

            $actualizado = actualizarPerfilUsuario(
                $conexion,
                $codUsuario,
                $nombre,
                $email,
                $telefono,
                $claveNueva 
            );
        
            if ($actualizado) {
        
                $_SESSION["nombreUsuario"] = $nombre;
    
                $mensaje = "El perfil se actualizó correctamente.";
        
            } else {
        
                $error = "No se pudo actualizar el perfil.";
            }
    
        }

    }

}

$usuario = obtenerPerfilUsuario(
    $conexion,
    $codUsuario
);

// PRG: recuperar sólo presentación y valores no sensibles.
extract(terminarFormulario('usuario/perfil.php', [
    'mensaje' => $mensaje ?? '',
    'error' => $error ?? ''
], ['nombreUsuario', 'emailUsuario', 'telefonoUsuario']), EXTR_OVERWRITE);


if ($usuario) {
    foreach (['nombreUsuario', 'emailUsuario', 'telefonoUsuario'] as $campo) {
        if (isset($_POST[$campo])) $usuario[$campo] = $_POST[$campo];
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuvia - Mi perfil</title>
    <link rel="icon" type="image/png" href="../imagenes/logo.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/estilos.css">
    <link rel="icon" href="../imagenes/logo.png" type="image/png">

</head>

<body class="nuvia-panel nuvia-navbar">
    <?php include __DIR__ . "/../includes/navbar.php"; ?>

    <main class="contenido-admin">

        <section class="encabezado-contenido">

            <div>
                <h1>Mi perfil</h1>
                <p>Gestioná tu información personal.</p>
            </div>

        </section>

        <?php if ($mensaje) { ?>

            <div class="alert alert-success">
                <?php echo htmlspecialchars((string) $mensaje, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        <?php } ?>

        <?php if ($error) { ?>

            <div class="alert alert-danger">
                <?php echo htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        <?php } ?>

        <section class="container-fluid px-0">

            <div class="card border-0 shadow-sm mx-auto" style="max-width: 850px;">

                <div class="card-body text-center p-4 p-md-5">

                    <div class="icono rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <h2 class="h4 mb-2">
                        Mi perfil
                    </h2>

                    <p class="text-muted mb-4">
                        Gestioná tu información personal.
                    </p>

                    <!--Formulario-->
                    <form method="POST" class="text-start">
                        <?= campoTokenFormulario() ?>

                        <div class="row g-4">

                            <div class="col-md-6">

                                <label for="nombreUsuario" class="form-label fw-semibold">
                                    Nombre
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-person"></i>
                                    </span>

                                    <input maxlength="100" type="text" class="form-control" id="nombreUsuario" name="nombreUsuario" value="<?php echo htmlspecialchars($usuario["nombreUsuario"]); ?>" required>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <label for="emailUsuario" class="form-label fw-semibold">
                                    Email
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-envelope"></i>
                                    </span>

                                    <input maxlength="100" type="email" class="form-control" id="emailUsuario" name="emailUsuario" value="<?php echo htmlspecialchars($usuario["emailUsuario"]); ?>" required>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <label for="telefonoUsuario" class="form-label fw-semibold">
                                    Teléfono
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-telephone"></i>
                                    </span>

                                    <input minlength="6" pattern="\+?[1-9][0-9]{5,14}" maxlength="16" type="tel" class="form-control" id="telefonoUsuario" name="telefonoUsuario" value="<?php echo htmlspecialchars($usuario["telefonoUsuario"]); ?>" required>

                                </div>

                            </div>

                        </div>

                        <!--Contraseña-->
                        <div class="row g-4 mt-1">

                            <!--Nueva contraseña-->
                            <div class="col-md-6">

                                <label for="claveNueva" class="form-label fw-semibold">
                                    Nueva contraseña (opcional)
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-lock"></i>
                                    </span>

                                    <input maxlength="72" type="password" class="form-control" id="claveNueva" name="claveNueva" minlength="8" autocomplete="new-password">

                                    <button class="input-group-text toggle-password" type="button" data-target="claveNueva" style="cursor: pointer;" aria-label="Mostrar u ocultar contraseña">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                </div>

                            </div>

                            <!--Confirmar contraseña-->
                            <div class="col-md-6">

                                <label for="confirmarClave" class="form-label fw-semibold">
                                    Confirmar contraseña
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>

                                    <input maxlength="72" type="password" class="form-control" id="confirmarClave" name="confirmarClave" minlength="8" autocomplete="new-password">

                                    <button class="input-group-text toggle-password" type="button" data-target="confirmarClave" style="cursor: pointer;" aria-label="Mostrar u ocultar contraseña">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                </div>

                            </div>

                        </div>

                        <p class="small text-muted mt-2 mb-4">
                            Dejá estos campos en blanco si no querés cambiar tu contraseña.
                        </p>

                        <div class="text-end">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg"></i>
                                Guardar cambios
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </section>

    </main>

    <?php include __DIR__ . "/../includes/footer.php"; ?>

    <script src="../js/bootstrap.bundle.min.js"></script>

    <script>

        //Mostrar/ocultar contraseña

        document.querySelectorAll(".toggle-password").forEach(function (boton) {

            boton.addEventListener("click", function () {

                var input = document.getElementById(boton.dataset.target);
                var icono = boton.querySelector("i");

                if (input.type === "password") {

                    input.type = "text";
                    icono.classList.remove("bi-eye");
                    icono.classList.add("bi-eye-slash");

                } else {

                    input.type = "password";
                    icono.classList.remove("bi-eye-slash");
                    icono.classList.add("bi-eye");

                }

            });

        });

    </script>


</body>

</html>
