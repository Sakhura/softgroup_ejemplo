<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/solicitudes/detalle.php
// Propósito: Detalle completo + timeline del historial + cambio de estado.
//
// Control de acceso por rol:
//   Empleado:        solo puede ver SUS propias solicitudes
//   Técnico / Jefe:  puede ver cualquier solicitud y cambiar su estado
//
// Validación segura del parámetro GET:
//   FILTER_VALIDATE_INT con min_range:1 rechaza 0, negativos y strings.
//   Devuelve false si inválido (no null como FILTER_DEFAULT).
// =============================================================

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Solicitud.php';
require_once __DIR__ . '/../../models/Estado.php';

requerirLogin();

// Validar el parámetro ?id= de la URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

// Si el id es inválido (0, negativo, string), redirigir
if (!$id) {
    header('Location: /softgroup/views/solicitudes/listar.php');
    exit;
}

$modeloSolicitud = new Solicitud($pdo);
$modeloEstado    = new Estado($pdo);

// Obtener los datos de la solicitud
$solicitud = $modeloSolicitud->obtenerPorId($id);

// Si no existe la solicitud con ese ID
if (!$solicitud) {
    $_SESSION['flash'] = ['tipo' => 'error', 'mensajes' => ["La solicitud #$id no existe."]];
    header('Location: /softgroup/views/solicitudes/listar.php');
    exit;
}

// CONTROL DE ACCESO PARA EMPLEADOS:
// Un Empleado solo puede ver sus propias solicitudes.
// Si intenta acceder a /detalle.php?id=5 (de otro usuario), redirigir.
if (
    tieneRol(['Empleado']) &&
    (int) $solicitud['usuario_id'] !== (int) $_SESSION['usuario_id']
) {
    $_SESSION['flash'] = [
        'tipo'     => 'error',
        'mensajes' => ["No tienes permiso para ver esa solicitud."]
    ];
    header('Location: /softgroup/views/solicitudes/listar.php');
    exit;
}

// Obtener historial cronológico de cambios de estado
$historial = $modeloSolicitud->obtenerHistorial($id);

// Cargar estados para el formulario de cambio (solo Técnico y Jefe)
$estados = tieneRol(['Tecnico', 'Jefe']) ? $modeloEstado->obtenerEstados() : [];

$tituloPagina = 'Detalle Solicitud #' . $id;
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>

<!-- Breadcrumb / navegación de vuelta -->
<div class="detalle-nav">
    <a href="/softgroup/views/solicitudes/listar.php" class="btn-volver">
        ← Volver al listado
    </a>
</div>

<div class="detalle-grid">

    <!-- COLUMNA IZQUIERDA: datos de la solicitud -->
    <div class="detalle-principal">
        <div class="card">
            <!-- Encabezado con ID y badges -->
            <div class="card__header">
                <div>
                    <span class="detalle-id">Solicitud #<?= (int) $solicitud['id'] ?></span>
                    <h2 class="detalle-titulo"><?= htmlspecialchars($solicitud['titulo']) ?></h2>
                </div>
                <div class="detalle-badges">
                    <span class="badge badge-prioridad badge-prioridad--<?= strtolower($solicitud['prioridad']) ?>">
                        <?= htmlspecialchars($solicitud['prioridad']) ?>
                    </span>
                    <span class="badge badge-estado"
                          style="background-color: <?= htmlspecialchars($solicitud['estado_color']) ?>">
                        <?= htmlspecialchars($solicitud['estado_nombre']) ?>
                    </span>
                </div>
            </div>

            <!-- Metadatos -->
            <div class="detalle-meta">
                <div class="detalle-meta__item">
                    <span class="detalle-meta__label">Tipo</span>
                    <span><?= htmlspecialchars($solicitud['tipo_nombre']) ?></span>
                </div>
                <div class="detalle-meta__item">
                    <span class="detalle-meta__label">Solicitante</span>
                    <span>
                        <?= htmlspecialchars($solicitud['usuario_nombre'] . ' ' . $solicitud['usuario_apellido']) ?>
                    </span>
                </div>
                <div class="detalle-meta__item">
                    <span class="detalle-meta__label">Creado</span>
                    <span><?= date('d/m/Y H:i', strtotime($solicitud['created_at'])) ?></span>
                </div>
                <div class="detalle-meta__item">
                    <span class="detalle-meta__label">Actualizado</span>
                    <span><?= date('d/m/Y H:i', strtotime($solicitud['updated_at'])) ?></span>
                </div>
                <?php if ($solicitud['tecnico_nombre']): ?>
                <div class="detalle-meta__item">
                    <span class="detalle-meta__label">Técnico asignado</span>
                    <span>
                        <?= htmlspecialchars($solicitud['tecnico_nombre'] . ' ' . $solicitud['tecnico_apellido']) ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Descripción completa -->
            <div class="detalle-descripcion">
                <h3>Descripción</h3>
                <!--
                    nl2br() convierte los saltos de línea (\n) en <br>.
                    htmlspecialchars() escapa < > & " para prevenir XSS.
                    Siempre htmlspecialchars() ANTES de nl2br() para no
                    escapar los <br> que acabamos de generar.
                -->
                <p><?= nl2br(htmlspecialchars($solicitud['descripcion'])) ?></p>
            </div>
        </div>

        <!-- FORMULARIO DE CAMBIO DE ESTADO -->
        <!-- Solo visible para Técnico y Jefe -->
        <?php if (tieneRol(['Tecnico', 'Jefe'])): ?>
        <div class="card card--cambio-estado">
            <h3>Cambiar Estado</h3>
            <form id="form-estado"
                  method="POST"
                  action="/softgroup/controllers/SolicitudController.php?action=actualizar_estado"
                  novalidate>

                <!-- ID de la solicitud (oculto) -->
                <input type="hidden" name="solicitud_id" value="<?= (int) $solicitud['id'] ?>">
                <!-- ID del estado actual (para validación JS: evitar seleccionar el mismo) -->
                <input type="hidden" id="estado-actual-id" value="<?= (int) $solicitud['estado_id'] ?>">

                <div class="form-group">
                    <label for="nuevo_estado_id" class="form-label">Nuevo Estado</label>
                    <select id="nuevo_estado_id" name="nuevo_estado_id" class="form-select">
                        <?php foreach ($estados as $e): ?>
                            <!--
                                Pre-seleccionar el estado actual.
                                El usuario ve dónde está ahora y elige a dónde cambiar.
                            -->
                            <option value="<?= (int) $e['id'] ?>"
                                <?= (int) $e['id'] === (int) $solicitud['estado_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($e['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-error" id="error-nuevo_estado_id" role="alert"></span>
                </div>

                <div class="form-group">
                    <label for="comentario" class="form-label">
                        Comentario <span class="form-opcional">(opcional)</span>
                    </label>
                    <textarea id="comentario" name="comentario"
                              class="form-textarea"
                              placeholder="Agrega una nota sobre el cambio..."
                              rows="3"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" id="btn-cambiar-estado">
                    Actualizar Estado
                </button>

            </form>
        </div>

        <script>
        // Validación JS: no permitir seleccionar el mismo estado actual
        document.getElementById('form-estado').addEventListener('submit', function(e) {
            const estadoActualId  = parseInt(document.getElementById('estado-actual-id').value);
            const nuevoEstadoId   = parseInt(document.getElementById('nuevo_estado_id').value);

            if (estadoActualId === nuevoEstadoId) {
                mostrarError('nuevo_estado_id', 'Selecciona un estado diferente al actual.');
                e.preventDefault();
                return;
            }

            // Confirmación antes de enviar para prevenir cambios accidentales
            if (!confirm('¿Confirmas el cambio de estado?')) {
                e.preventDefault();
            }
        });
        </script>
        <?php endif; ?>

    </div><!-- /detalle-principal -->

    <!-- COLUMNA DERECHA: timeline del historial -->
    <div class="detalle-historial">
        <div class="card">
            <h3>Historial de Cambios</h3>

            <?php if (empty($historial)): ?>
                <p class="texto-vacio">Sin historial registrado.</p>
            <?php else: ?>
            <ol class="timeline" aria-label="Historial de cambios de estado">
                <?php foreach ($historial as $evento): ?>
                <li class="timeline__item">
                    <!--
                        El punto de color usa el color del NUEVO estado.
                        Inline style porque el color viene dinámicamente de la BD.
                    -->
                    <div class="timeline__punto"
                         style="background-color: <?= htmlspecialchars($evento['estado_nuevo_color'] ?? '#6B7280') ?>">
                    </div>

                    <div class="timeline__contenido">
                        <!-- Quién hizo el cambio y cuándo -->
                        <div class="timeline__meta">
                            <strong>
                                <?= htmlspecialchars($evento['usuario_nombre'] . ' ' . $evento['usuario_apellido']) ?>
                            </strong>
                            <span class="badge badge-rol">
                                <?= htmlspecialchars($evento['usuario_rol']) ?>
                            </span>
                            <time class="timeline__fecha">
                                <?= date('d/m/Y H:i', strtotime($evento['fecha_cambio'])) ?>
                            </time>
                        </div>

                        <!-- Descripción del cambio -->
                        <div class="timeline__descripcion">
                            <?php if ($evento['estado_anterior_nombre']): ?>
                                Estado cambiado de
                                <span class="badge badge-estado badge-sm"
                                      style="background-color: <?= htmlspecialchars($evento['estado_anterior_color']) ?>">
                                    <?= htmlspecialchars($evento['estado_anterior_nombre']) ?>
                                </span>
                                a
                                <span class="badge badge-estado badge-sm"
                                      style="background-color: <?= htmlspecialchars($evento['estado_nuevo_color']) ?>">
                                    <?= htmlspecialchars($evento['estado_nuevo_nombre']) ?>
                                </span>
                            <?php else: ?>
                                <!-- Primera entrada del historial: no hay estado anterior -->
                                <span class="badge badge-estado badge-sm"
                                      style="background-color: <?= htmlspecialchars($evento['estado_nuevo_color']) ?>">
                                    <?= htmlspecialchars($evento['estado_nuevo_nombre']) ?>
                                </span>
                                — Solicitud creada
                            <?php endif; ?>
                        </div>

                        <!-- Comentario opcional del técnico -->
                        <?php if ($evento['comentario'] && $evento['comentario'] !== 'Solicitud creada'): ?>
                            <div class="timeline__comentario">
                                <?= htmlspecialchars($evento['comentario']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
    </div><!-- /detalle-historial -->

</div><!-- /detalle-grid -->

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
