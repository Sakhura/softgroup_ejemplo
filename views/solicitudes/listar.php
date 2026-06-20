<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/solicitudes/listar.php
// Propósito: Historial de solicitudes con filtros.
//
// Lógica de rol:
//   Técnico / Jefe: ven TODAS las solicitudes + filtros disponibles
//   Empleado:       solo VE SUS PROPIAS solicitudes, sin filtros
//
// Filtros usan method GET:
//   Los parámetros quedan en la URL (?estado_id=1&prioridad=Alta),
//   lo que permite compartir el enlace con los filtros aplicados
//   y recargar sin perderlos. El botón 'Limpiar' va a la URL sin params.
// =============================================================

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Solicitud.php';
require_once __DIR__ . '/../../models/Estado.php';

requerirLogin();

$modeloSolicitud = new Solicitud($pdo);
$modeloEstado    = new Estado($pdo);

// Cargar datos para los selects de filtros
$estados = $modeloEstado->obtenerEstados();
$tipos   = $modeloEstado->obtenerTipos();

// Obtener solicitudes según el rol del usuario
if (tieneRol(['Tecnico', 'Jefe'])) {
    // Técnico y Jefe: pueden filtrar y ver todas las solicitudes

    // Leer filtros de la URL (?estado_id=1&prioridad=Alta&tipo_id=2)
    // FILTER_VALIDATE_INT devuelve false si no es entero válido
    $filtroEstadoId = filter_input(INPUT_GET, 'estado_id', FILTER_VALIDATE_INT) ?: null;
    $filtroPrioridad = in_array($_GET['prioridad'] ?? '', ['Alta', 'Media', 'Baja'], true)
                       ? $_GET['prioridad']
                       : null;
    $filtroTipoId = filter_input(INPUT_GET, 'tipo_id', FILTER_VALIDATE_INT) ?: null;

    $solicitudes = $modeloSolicitud->obtenerTodas(
        estadoId:  $filtroEstadoId,
        prioridad: $filtroPrioridad,
        tipoId:    $filtroTipoId
    );
} else {
    // Empleado: solo sus solicitudes, sin filtros
    $filtroEstadoId  = null;
    $filtroPrioridad = null;
    $filtroTipoId    = null;
    $solicitudes = $modeloSolicitud->obtenerPorUsuario((int) $_SESSION['usuario_id']);
}

$tituloPagina = 'Solicitudes';
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>

<!-- Barra de acciones: filtros y botón nueva solicitud -->
<div class="lista-header">
    <div class="lista-header__info">
        <span class="badge-conteo"><?= count($solicitudes) ?> solicitudes</span>
    </div>
    <a href="/softgroup/views/solicitudes/crear.php" class="btn btn-primary">
        + Nueva Solicitud
    </a>
</div>

<!-- Filtros: solo para Técnico y Jefe -->
<?php if (tieneRol(['Tecnico', 'Jefe'])): ?>
<form method="GET" class="filtros-form" id="form-filtros">
    <div class="filtros-grupo">

        <!-- Filtro por Estado -->
        <select name="estado_id" class="form-select form-select--sm"
                onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            <?php foreach ($estados as $e): ?>
                <option value="<?= (int) $e['id'] ?>"
                    <?= $filtroEstadoId === (int) $e['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($e['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- Filtro por Prioridad -->
        <select name="prioridad" class="form-select form-select--sm"
                onchange="this.form.submit()">
            <option value="">Todas las prioridades</option>
            <option value="Alta"  <?= $filtroPrioridad === 'Alta'  ? 'selected' : '' ?>>Alta</option>
            <option value="Media" <?= $filtroPrioridad === 'Media' ? 'selected' : '' ?>>Media</option>
            <option value="Baja"  <?= $filtroPrioridad === 'Baja'  ? 'selected' : '' ?>>Baja</option>
        </select>

        <!-- Filtro por Tipo -->
        <select name="tipo_id" class="form-select form-select--sm"
                onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <?php foreach ($tipos as $t): ?>
                <option value="<?= (int) $t['id'] ?>"
                    <?= $filtroTipoId === (int) $t['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- Botón limpiar: va a la URL sin parámetros -->
        <?php if ($filtroEstadoId || $filtroPrioridad || $filtroTipoId): ?>
            <a href="/softgroup/views/solicitudes/listar.php"
               class="btn btn-secundario btn-sm">
                Limpiar filtros
            </a>
        <?php endif; ?>

    </div>
</form>
<?php endif; ?>

<!-- Tabla de solicitudes -->
<?php if (empty($solicitudes)): ?>
    <div class="estado-vacio">
        <p>No hay solicitudes que mostrar.</p>
        <a href="/softgroup/views/solicitudes/crear.php" class="btn btn-primary">
            Crear la primera solicitud
        </a>
    </div>
<?php else: ?>
<div class="tabla-responsive">
    <table class="tabla">
        <thead>
            <tr>
                <th>#</th>
                <th>Título</th>
                <th>Tipo</th>
                <th>Prioridad</th>
                <th>Estado</th>
                <?php if (tieneRol(['Tecnico', 'Jefe'])): ?>
                    <th>Solicitante</th>
                <?php endif; ?>
                <th>Fecha</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($solicitudes as $sol): ?>
            <tr>
                <td class="tabla__id">#<?= (int) $sol['id'] ?></td>

                <td class="tabla__titulo">
                    <?= htmlspecialchars($sol['titulo']) ?>
                </td>

                <td>
                    <span class="badge badge-tipo">
                        <?= htmlspecialchars($sol['tipo_nombre']) ?>
                    </span>
                </td>

                <td>
                    <!-- La clase CSS depende del valor de prioridad -->
                    <span class="badge badge-prioridad badge-prioridad--<?= strtolower($sol['prioridad']) ?>">
                        <?= htmlspecialchars($sol['prioridad']) ?>
                    </span>
                </td>

                <td>
                    <!--
                        El color HEX viene directamente de la columna 'color' de la tabla estados.
                        Se aplica como inline style. Así los colores se controlan desde la BD
                        sin tocar el CSS. Si el Jefe quiere cambiar el color 'En Proceso'
                        de azul a violeta, solo hace UPDATE en la tabla estados.
                    -->
                    <span class="badge badge-estado"
                          style="background-color: <?= htmlspecialchars($sol['estado_color']) ?>">
                        <?= htmlspecialchars($sol['estado_nombre']) ?>
                    </span>
                </td>

                <?php if (tieneRol(['Tecnico', 'Jefe'])): ?>
                <td class="tabla__usuario">
                    <?= htmlspecialchars($sol['usuario_nombre'] . ' ' . $sol['usuario_apellido']) ?>
                </td>
                <?php endif; ?>

                <td class="tabla__fecha">
                    <!-- date() formatea el timestamp para mostrar fecha legible -->
                    <?= date('d/m/Y', strtotime($sol['created_at'])) ?>
                </td>

                <td>
                    <a href="/softgroup/views/solicitudes/detalle.php?id=<?= (int) $sol['id'] ?>"
                       class="btn btn-sm btn-secundario">
                        Ver detalle
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
