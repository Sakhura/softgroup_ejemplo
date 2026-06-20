<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/auth/login.php
// Propósito: Formulario de inicio de sesión.
//
// Esta es la ÚNICA vista que:
//   - No usa header.php/footer.php (tiene su propio HTML completo)
//   - Es accesible sin autenticación
//   - Si hay sesión activa, redirige al listado
// =============================================================

require_once __DIR__ . '/../../config/session.php';

// Si ya está autenticado, no tiene sentido mostrar el login
if (estaAutenticado()) {
    header('Location: /softgroup/views/solicitudes/listar.php');
    exit;
}

// Leer y borrar flash message
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Recuperar email del intento anterior para pre-rellenar el campo
// (mejor UX: el usuario no tiene que escribir el email de nuevo si falló)
$emailPrevio = $_SESSION['email_previo'] ?? '';
unset($_SESSION['email_previo']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — SoftGroup</title>
    <link rel="stylesheet" href="/softgroup/assets/css/style.css">
</head>
<body class="login-body">

<div class="login-container">

    <!-- Panel izquierdo: branding -->
    <div class="login-brand" aria-hidden="true">
        <div class="login-brand__logo">SG</div>
        <h2 class="login-brand__titulo">SoftGroup Ltda.</h2>
        <p class="login-brand__desc">Módulo de Gestión de Solicitudes Internas</p>
    </div>

    <!-- Panel derecho: formulario -->
    <div class="login-form-panel">
        <div class="login-card">
            <h1 class="login-card__titulo">Iniciar Sesión</h1>
            <p class="login-card__subtitulo">Ingresa tus credenciales para continuar</p>

            <!-- Flash message de error (ej: credenciales incorrectas) -->
            <?php if ($flash): ?>
                <div class="flash flash--<?= htmlspecialchars($flash['tipo']) ?>" role="alert">
                    <?php foreach ($flash['mensajes'] as $msg): ?>
                        <p><?= htmlspecialchars($msg) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!--
                novalidate: desactiva la validación HTML5 nativa del navegador.
                Usamos nuestro JS para control total sobre los mensajes y estilos.
                Sin novalidate, cada navegador mostraría sus propios mensajes
                con estilos que no podemos personalizar.
            -->
            <form id="form-login"
                  method="POST"
                  action="/softgroup/controllers/AuthController.php"
                  novalidate>

                <!-- Campo Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        placeholder="usuario@softgroup.cl"
                        autocomplete="email"
                        <!-- value pre-rellena el email del intento fallido anterior -->
                        value="<?= htmlspecialchars($emailPrevio) ?>"
                        required
                    >
                    <!-- Contenedor del mensaje de error de este campo -->
                    <!-- JS escribe el mensaje en este span -->
                    <span class="form-error" id="error-email" role="alert"></span>
                </div>

                <!-- Campo Contraseña -->
                <div class="form-group">
                    <label for="password" class="form-label">Contraseña</label>
                    <div class="form-input-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="Tu contraseña"
                            autocomplete="current-password"
                            required
                        >
                        <!-- Botón para mostrar/ocultar la contraseña -->
                        <!-- JS alterna input.type entre 'password' y 'text' -->
                        <button type="button"
                                class="btn-toggle-password"
                                id="toggle-password"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false">
                            <!-- Ícono "ojo" -->
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <span class="form-error" id="error-password" role="alert"></span>
                </div>

                <!--
                    Botón con spinner:
                    Al hacer click, JS deshabilita el botón y muestra el spinner.
                    Esto previene el doble envío (el usuario hace doble clic accidentalmente).
                    El spinner da feedback visual de que algo está pasando.
                -->
                <button type="submit" class="btn btn-primary btn-block" id="btn-submit">
                    <span class="btn__texto">Iniciar Sesión</span>
                    <span class="btn__spinner" hidden aria-hidden="true"></span>
                </button>

            </form>
        </div>
    </div>
</div>

<!-- Scripts al final del body (ver footer.php para explicación) -->
<script src="/softgroup/assets/js/validaciones.js"></script>
<script>
// Validación del formulario de login
document.getElementById('form-login').addEventListener('submit', function(e) {
    // Limpiar errores anteriores
    limpiarTodosLosErrores(this);
    let valido = true;

    const email    = document.getElementById('email');
    const password = document.getElementById('password');

    // Validar email
    if (!validarRequerido(email)) {
        mostrarError('email', 'El correo electrónico es requerido.');
        valido = false;
    } else if (!validarFormatoEmail(email.value)) {
        mostrarError('email', 'Ingresa un correo electrónico válido.');
        valido = false;
    }

    // Validar contraseña
    if (!validarRequerido(password)) {
        mostrarError('password', 'La contraseña es requerida.');
        valido = false;
    }

    if (!valido) {
        // Scroll al primer campo con error y poner el foco
        const primerError = this.querySelector('.form-input--error');
        if (primerError) {
            primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            primerError.focus();
        }
        e.preventDefault(); // Cancelar el envío del formulario
        return;
    }

    // Formulario válido: mostrar spinner y deshabilitar botón
    const btn = document.getElementById('btn-submit');
    btn.disabled = true;
    btn.querySelector('.btn__texto').hidden = true;
    btn.querySelector('.btn__spinner').hidden = false;
    // El formulario se envía normalmente (no se llama e.preventDefault())
});

// Toggle mostrar/ocultar contraseña
document.getElementById('toggle-password').addEventListener('click', function() {
    const input = document.getElementById('password');
    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    this.setAttribute('aria-pressed', mostrar);
    this.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
});
</script>

</body>
</html>
