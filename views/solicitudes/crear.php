<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/solicitudes/crear.php
// Propósito: Formulario para crear una nueva solicitud.
//
// Características:
//   - Doble validación: JS en cliente + PHP en servidor
//   - Re-rellena los campos si el servidor rechaza el formulario
//   - Contador de caracteres en la descripción
//   - Spinner para prevenir doble envío
// =============================================================

// Cargar configuración y verificar autenticación
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Estado.php';

// Cualquier usuario autenticado puede crear solicitudes
requerirLogin();

// Cargar los tipos de solicitud para el select
$modeloEstado = new Estado($pdo);
$tipos = $modeloEstado->obtenerTipos();

// Recuperar datos del formulario si el servidor los rechazó
// El controlador guarda los datos en $_SESSION['form_data_sol']
// para que el usuario no pierda lo que escribió
$formData = $_SESSION['form_data_sol'] ?? [];
unset($_SESSION['form_data_sol']);

// Variables de cada campo (vacías si es nuevo, con datos si hubo error)
$vTitulo      = $formData['titulo']      ?? '';
$vDescripcion = $formData['descripcion'] ?? '';
$vPrioridad   = $formData['prioridad']   ?? 'Media';
$vTipoId      = (int) ($formData['tipo_id'] ?? 0);

// Título de página para el partial header.php
$tituloPagina = 'Nueva Solicitud';
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>

<div class="form-page">
    <div class="form-card">
        <div class="form-card__header">
            <h2>Crear Nueva Solicitud</h2>
            <p>Completa todos los campos para registrar tu solicitud.</p>
        </div>

        <!--
            novalidate: desactiva HTML5 nativo, controlamos nosotros con JS.
            action apunta al controlador con ?action=crear.
        -->
        <form id="form-crear"
              method="POST"
              action="/softgroup/controllers/SolicitudController.php?action=crear"
              novalidate>

            <!-- TÍTULO -->
            <div class="form-group">
                <label for="titulo" class="form-label">
                    Título <span class="form-requerido">*</span>
                </label>
                <input
                    type="text"
                    id="titulo"
                    name="titulo"
                    class="form-input"
                    placeholder="Resumen breve de la solicitud (5-200 caracteres)"
                    maxlength="200"
                    value="<?= htmlspecialchars($vTitulo) ?>"
                    required
                >
                <span class="form-error" id="error-titulo" role="alert"></span>
            </div>

            <!-- TIPO DE SOLICITUD -->
            <div class="form-group">
                <label for="tipo_id" class="form-label">
                    Tipo de Solicitud <span class="form-requerido">*</span>
                </label>
                <select id="tipo_id" name="tipo_id" class="form-select" required>
                    <option value="">-- Selecciona un tipo --</option>
                    <?php foreach ($tipos as $tipo): ?>
                        <!--
                            Marcar como 'selected' el tipo que el usuario eligió antes.
                            Comparación con (int) para asegurar mismo tipo de dato.
                            El operador ternario: condición ? 'selected' : '' (vacío)
                        -->
                        <option value="<?= (int) $tipo['id'] ?>"
                            <?= $vTipoId === (int) $tipo['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tipo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="form-error" id="error-tipo_id" role="alert"></span>
            </div>

            <!-- PRIORIDAD -->
            <div class="form-group">
                <label for="prioridad" class="form-label">
                    Prioridad <span class="form-requerido">*</span>
                </label>
                <select id="prioridad" name="prioridad" class="form-select" required>
                    <option value="Alta"  <?= $vPrioridad === 'Alta'  ? 'selected' : '' ?>>Alta</option>
                    <option value="Media" <?= $vPrioridad === 'Media' ? 'selected' : '' ?>>Media</option>
                    <option value="Baja"  <?= $vPrioridad === 'Baja'  ? 'selected' : '' ?>>Baja</option>
                </select>
                <span class="form-error" id="error-prioridad" role="alert"></span>
            </div>

            <!-- DESCRIPCIÓN con contador de caracteres -->
            <div class="form-group">
                <label for="descripcion" class="form-label">
                    Descripción <span class="form-requerido">*</span>
                </label>
                <textarea
                    id="descripcion"
                    name="descripcion"
                    class="form-textarea"
                    placeholder="Describe detalladamente el problema o necesidad (mínimo 10 caracteres)"
                    rows="5"
                    maxlength="3000"
                    required
                ><?= htmlspecialchars($vDescripcion) ?></textarea>
                <!-- El contador se actualiza en tiempo real con JS -->
                <div class="form-contador">
                    <span id="contador-desc">0</span> / 3000 caracteres
                </div>
                <span class="form-error" id="error-descripcion" role="alert"></span>
            </div>

            <!-- Botones de acción -->
            <div class="form-acciones">
                <a href="/softgroup/views/solicitudes/listar.php"
                   class="btn btn-secundario">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-primary" id="btn-submit">
                    <span class="btn__texto">Crear Solicitud</span>
                    <span class="btn__spinner" hidden aria-hidden="true"></span>
                </button>
            </div>

        </form>
    </div>
</div>

<script>
// ============================================================
// Contador de caracteres para el textarea de descripción
// ============================================================
const textarea   = document.getElementById('descripcion');
const contadorEl = document.getElementById('contador-desc');
const MAX        = 3000;

function actualizarContador() {
    const len = textarea.value.length;
    contadorEl.textContent = len;
    // Cambiar color cuando se acerca al límite (>2800)
    contadorEl.style.color = len > 2800 ? '#F59E0B' : '';
}

// Inicializar con el valor actual (si el form se re-rellenó)
actualizarContador();
// Actualizar en cada tecla
textarea.addEventListener('input', actualizarContador);

// ============================================================
// Validación del formulario antes de enviar
// ============================================================
document.getElementById('form-crear').addEventListener('submit', function(e) {
    limpiarTodosLosErrores(this);
    let valido = true;

    const titulo      = document.getElementById('titulo');
    const tipoId      = document.getElementById('tipo_id');
    const prioridad   = document.getElementById('prioridad');
    const descripcion = document.getElementById('descripcion');

    // Validar título
    if (!validarRequerido(titulo)) {
        mostrarError('titulo', 'El título es requerido.');
        valido = false;
    } else if (!validarLongitudMinima(titulo, 5)) {
        mostrarError('titulo', 'El título debe tener al menos 5 caracteres.');
        valido = false;
    } else if (!validarLongitudMaxima(titulo, 200)) {
        mostrarError('titulo', 'El título no puede superar los 200 caracteres.');
        valido = false;
    }

    // Validar tipo
    if (!tipoId.value) {
        mostrarError('tipo_id', 'Debes seleccionar un tipo de solicitud.');
        valido = false;
    }

    // Validar descripción
    if (!validarRequerido(descripcion)) {
        mostrarError('descripcion', 'La descripción es requerida.');
        valido = false;
    } else if (!validarLongitudMinima(descripcion, 10)) {
        mostrarError('descripcion', 'La descripción debe tener al menos 10 caracteres.');
        valido = false;
    }

    if (!valido) {
        // Scroll al primer campo con error y enfocarlo
        const primerError = this.querySelector('.form-input--error, .form-select--error, .form-textarea--error');
        if (primerError) {
            primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            primerError.focus();
        }
        e.preventDefault();
        return;
    }

    // Formulario válido: spinner
    const btn = document.getElementById('btn-submit');
    btn.disabled = true;
    btn.querySelector('.btn__texto').hidden = true;
    btn.querySelector('.btn__spinner').hidden = false;
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
