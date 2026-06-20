<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/usuarios/gestionar.php
// Propósito: Panel de gestión de usuarios. Exclusivo del Jefe.
//
// Funciones:
//   - Listar todos los usuarios (activos e inactivos)
//   - Crear nuevo usuario con formulario
//   - Activar/desactivar usuarios (borrado lógico)
//
// Por qué obtenerTodos(false) y no obtenerTodos(true):
//   Con false se muestran los inactivos. Si usáramos true,
//   los deshabilitados desaparecerían y nadie podría reactivarlos.
// =============================================================

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Usuario.php';
require_once __DIR__ . '/../../models/Estado.php';

// Solo el Jefe puede acceder aquí
// Si un Técnico o Empleado escribe esta URL, redirige con HTTP 403
requerirRol(['Jefe']);

$modeloUsuario = new Usuario($pdo);
$modeloEstado  = new Estado($pdo);

// Obtener todos los usuarios (activos e inactivos)
$usuarios = $modeloUsuario->obtenerTodos(false);

// Obtener roles para el select del formulario
$roles = $modeloEstado->obtenerRoles();

$tituloPagina = 'Gestión de Usuarios';
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>

<div class="gestion-grid">

    <!-- COLUMNA IZQUIERDA: Tabla de usuarios -->
    <div class="gestion-tabla-col">
        <div class="card">
            <div class="card__header">
                <h2>Usuarios del Sistema</h2>
                <span class="badge-conteo"><?= count($usuarios) ?> usuarios</span>
            </div>

            <?php if (empty($usuarios)): ?>
                <p class="texto-vacio">No hay usuarios registrados.</p>
            <?php else: ?>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                        <!--
                            Fila con opacidad reducida para usuarios inactivos.
                            style="opacity: 0.5" como señal visual sin texto extra.
                            No usamos display:none porque queremos que el Jefe los vea.
                        -->
                        <tr <?= !$u['activo'] ? 'style="opacity: 0.5"' : '' ?>>

                            <td class="tabla__usuario">
                                <!-- Avatar con la inicial del nombre -->
                                <!-- Color diferente para activo/inactivo -->
                                <div class="usuario-avatar usuario-avatar--<?= $u['activo'] ? 'activo' : 'inactivo' ?>">
                                    <?= htmlspecialchars(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) ?>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></strong>
                                    <br>
                                    <small>Desde <?= date('d/m/Y', strtotime($u['created_at'])) ?></small>
                                </div>
                            </td>

                            <td><?= htmlspecialchars($u['email']) ?></td>

                            <td>
                                <span class="badge badge-rol">
                                    <?= htmlspecialchars($u['rol']) ?>
                                </span>
                            </td>

                            <td>
                                <!-- Badge dinámico según estado activo -->
                                <span class="badge <?= $u['activo'] ? 'badge-activo' : 'badge-inactivo' ?>">
                                    <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                // Verificar si este usuario es el Jefe que está en sesión
                                $esMiCuenta = (int) $u['id'] === (int) $_SESSION['usuario_id'];
                                ?>

                                <?php if ($esMiCuenta): ?>
                                    <!-- Para la propia cuenta del Jefe: texto en lugar de botón -->
                                    <!-- Coincide con la protección del controlador -->
                                    <span class="texto-mi-cuenta">Tu cuenta</span>

                                <?php else: ?>
                                    <!--
                                        TOGGLE con formulario POST, no con enlace GET.
                                        Por qué POST y no GET:
                                          Un enlace GET (<a href="...?toggle&id=5">) puede ser
                                          disparado por cualquier <img src="..."> en un email
                                          (ataque CSRF). El Jefe cargaría el email y sin saberlo
                                          ejecutaría la acción.
                                          Un form POST no puede dispararse con <img>.
                                    -->
                                    <form method="POST"
                                          action="/softgroup/controllers/UsuarioController.php?action=toggle_activo"
                                          style="display: inline"
                                          onsubmit="return confirm('¿Confirmas el cambio de estado?')">
                                        <input type="hidden" name="usuario_id" value="<?= (int) $u['id'] ?>">
                                        <?php if ($u['activo']): ?>
                                            <!-- Usuario activo: botón para deshabilitar -->
                                            <button type="submit" class="btn btn-sm btn-peligro">
                                                Deshabilitar
                                            </button>
                                        <?php else: ?>
                                            <!-- Usuario inactivo: botón para habilitar -->
                                            <button type="submit" class="btn btn-sm btn-secundario">
                                                Habilitar
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- COLUMNA DERECHA: Formulario crear usuario -->
    <div class="gestion-form-col">
        <div class="card">
            <h2>Nuevo Usuario</h2>

            <form id="form-usuario"
                  method="POST"
                  action="/softgroup/controllers/UsuarioController.php?action=crear"
                  novalidate>

                <!-- Nombre -->
                <div class="form-group">
                    <label for="nombre" class="form-label">Nombre *</label>
                    <input type="text" id="nombre" name="nombre"
                           class="form-input" placeholder="Juan" required>
                    <span class="form-error" id="error-nombre" role="alert"></span>
                </div>

                <!-- Apellido -->
                <div class="form-group">
                    <label for="apellido" class="form-label">Apellido *</label>
                    <input type="text" id="apellido" name="apellido"
                           class="form-input" placeholder="Pérez" required>
                    <span class="form-error" id="error-apellido" role="alert"></span>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" id="email" name="email"
                           class="form-input" placeholder="juan@softgroup.cl"
                           autocomplete="off" required>
                    <span class="form-error" id="error-email" role="alert"></span>
                </div>

                <!-- Rol -->
                <div class="form-group">
                    <label for="rol_id" class="form-label">Rol *</label>
                    <select id="rol_id" name="rol_id" class="form-select" required>
                        <option value="">-- Selecciona un rol --</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>">
                                <?= htmlspecialchars($r['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-error" id="error-rol_id" role="alert"></span>
                </div>

                <!-- Contraseña con indicador de fortaleza -->
                <div class="form-group">
                    <label for="password" class="form-label">Contraseña *</label>
                    <input type="password" id="password" name="password"
                           class="form-input" placeholder="Mínimo 8 chars, 1 mayúscula, 1 número"
                           autocomplete="new-password" required>
                    <!-- Indicador de fortaleza: 3 barras de color -->
                    <div class="password-fortaleza" id="password-fortaleza" aria-hidden="true">
                        <div class="password-fortaleza__barra" id="barra-1"></div>
                        <div class="password-fortaleza__barra" id="barra-2"></div>
                        <div class="password-fortaleza__barra" id="barra-3"></div>
                    </div>
                    <span class="form-error" id="error-password" role="alert"></span>
                </div>

                <!-- Confirmación contraseña -->
                <div class="form-group">
                    <label for="password2" class="form-label">Confirmar Contraseña *</label>
                    <input type="password" id="password2" name="password2"
                           class="form-input" placeholder="Repite la contraseña"
                           autocomplete="new-password" required>
                    <span class="form-error" id="error-password2" role="alert"></span>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="btn-crear">
                    <span class="btn__texto">Crear Usuario</span>
                    <span class="btn__spinner" hidden aria-hidden="true"></span>
                </button>

            </form>
        </div>
    </div>

</div><!-- /gestion-grid -->

<script>
// ============================================================
// Indicador de fortaleza de contraseña
// 3 barras que cambian de color según los criterios cumplidos
// ============================================================
document.getElementById('password').addEventListener('input', function() {
    const val = this.value;
    const tieneLength    = val.length >= 8;
    const tieneMayuscula = /[A-Z]/.test(val);
    const tieneNumero    = /[0-9]/.test(val);

    // Contar criterios cumplidos
    const nivel = [tieneLength, tieneMayuscula, tieneNumero].filter(Boolean).length;

    // Colores según nivel:
    //   1 criterio → rojo
    //   2 criterios → amarillo
    //   3 criterios → verde
    const colores = {
        0: '',          // Sin color (campo vacío)
        1: '#EF4444',   // Rojo
        2: '#F59E0B',   // Amarillo
        3: '#10B981'    // Verde
    };

    const color = val.length === 0 ? '' : colores[nivel];

    // Aplicar color a las barras activas
    for (let i = 1; i <= 3; i++) {
        const barra = document.getElementById('barra-' + i);
        barra.style.backgroundColor = (i <= nivel && nivel > 0) ? color : '#E5E7EB';
    }
});

// ============================================================
// Validación del formulario de crear usuario
// ============================================================
document.getElementById('form-usuario').addEventListener('submit', function(e) {
    limpiarTodosLosErrores(this);
    let valido = true;

    const nombre    = document.getElementById('nombre');
    const apellido  = document.getElementById('apellido');
    const email     = document.getElementById('email');
    const rolId     = document.getElementById('rol_id');
    const password  = document.getElementById('password');
    const password2 = document.getElementById('password2');

    // Regex para nombres: solo letras españolas y espacios
    const reNombre = /^[a-záéíóúüñ\s]+$/i;

    if (!validarRequerido(nombre)) {
        mostrarError('nombre', 'El nombre es requerido.');
        valido = false;
    } else if (!validarPatron(nombre, reNombre)) {
        mostrarError('nombre', 'El nombre solo puede contener letras y espacios.');
        valido = false;
    }

    if (!validarRequerido(apellido)) {
        mostrarError('apellido', 'El apellido es requerido.');
        valido = false;
    } else if (!validarPatron(apellido, reNombre)) {
        mostrarError('apellido', 'El apellido solo puede contener letras y espacios.');
        valido = false;
    }

    if (!validarRequerido(email)) {
        mostrarError('email', 'El email es requerido.');
        valido = false;
    } else if (!validarFormatoEmail(email.value)) {
        mostrarError('email', 'Ingresa un email válido.');
        valido = false;
    }

    if (!rolId.value) {
        mostrarError('rol_id', 'Debes seleccionar un rol.');
        valido = false;
    }

    const resultPassword = validarPasswordSegura(password);
    if (!resultPassword.esValida) {
        mostrarError('password', resultPassword.mensaje);
        valido = false;
    }

    if (password.value !== password2.value) {
        mostrarError('password2', 'Las contraseñas no coinciden.');
        valido = false;
    }

    if (!valido) {
        e.preventDefault();
        const primerError = this.querySelector('.form-input--error, .form-select--error');
        if (primerError) {
            primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            primerError.focus();
        }
        return;
    }

    // Spinner
    const btn = document.getElementById('btn-crear');
    btn.disabled = true;
    btn.querySelector('.btn__texto').hidden = true;
    btn.querySelector('.btn__spinner').hidden = false;
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
