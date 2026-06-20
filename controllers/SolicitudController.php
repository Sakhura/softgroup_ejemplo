<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /controllers/SolicitudController.php
// Propósito: Crear solicitudes y actualizar su estado.
//
// Diferencia entre validación JS (cliente) y PHP (servidor):
//   JS: comodidad del usuario, feedback inmediato, puede desactivarse
//   PHP: seguridad real, última línea de defensa, no se puede evadir
//   AMBAS son necesarias. Una no reemplaza a la otra.
// =============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Solicitud.php';
require_once __DIR__ . '/../models/Estado.php';

// Solo usuarios autenticados pueden usar este controlador
requerirLogin();

$modeloSolicitud = new Solicitud($pdo);
$modeloEstado    = new Estado($pdo);

// Detectar la acción solicitada mediante el parámetro GET ?action=
$action = $_GET['action'] ?? '';

// Enrutar a la función correspondiente
switch ($action) {
    case 'crear':
        procesarCrear();
        break;
    case 'actualizar_estado':
        procesarActualizarEstado();
        break;
    default:
        // Acción desconocida: redirigir al listado
        header('Location: /softgroup/views/solicitudes/listar.php');
        exit;
}

// =============================================================
// FUNCIÓN: procesarCrear()
// Valida y crea una nueva solicitud.
// =============================================================
function procesarCrear(): void {
    global $modeloSolicitud, $modeloEstado;

    // Solo aceptar POST (no GET)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /softgroup/views/solicitudes/crear.php');
        exit;
    }

    // --- Obtener y sanitizar datos del formulario ---
    // htmlspecialchars NO es el lugar correcto aquí; se aplica al MOSTRAR.
    // Aquí solo limpiamos espacios extremos.
    $titulo      = trim($_POST['titulo']      ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $prioridad   = trim($_POST['prioridad']   ?? '');
    $tipoId      = (int) ($_POST['tipo_id']   ?? 0);

    // --- Validaciones del servidor ---
    $errores = [];

    // TÍTULO: requerido, entre 5 y 200 caracteres
    // mb_strlen() cuenta correctamente caracteres multibyte (tildes, ñ)
    // strlen() contaría los bytes, dando un número incorrecto con UTF-8
    if (empty($titulo)) {
        $errores[] = "El título es requerido.";
    } elseif (mb_strlen($titulo) < 5) {
        $errores[] = "El título debe tener al menos 5 caracteres.";
    } elseif (mb_strlen($titulo) > 200) {
        $errores[] = "El título no puede superar los 200 caracteres.";
    }

    // DESCRIPCIÓN: requerida, mínimo 10 caracteres
    if (empty($descripcion)) {
        $errores[] = "La descripción es requerida.";
    } elseif (mb_strlen($descripcion) < 10) {
        $errores[] = "La descripción debe tener al menos 10 caracteres.";
    }

    // TIPO: debe ser un entero positivo y existir en la BD
    // Validación cruzada: no basta con que sea un número; debe existir.
    // Previene que alguien manipule el HTML y envíe tipo_id=999.
    if ($tipoId <= 0) {
        $errores[] = "Debes seleccionar un tipo de solicitud válido.";
    } else {
        // Verificar existencia en la BD
        $tipoExiste = $modeloEstado->obtenerTipos();
        $tiposValidos = array_column($tipoExiste, 'id');
        if (!in_array($tipoId, array_map('intval', $tiposValidos), true)) {
            $errores[] = "El tipo de solicitud seleccionado no es válido.";
        }
    }

    // PRIORIDAD: debe ser exactamente uno de los valores permitidos
    // in_array() con tercer parámetro true = comparación estricta (tipo y valor)
    // Evita que alguien envíe prioridad='alta' (minúsculas) o prioridad='Alta '
    $prioridadesValidas = ['Alta', 'Media', 'Baja'];
    if (!in_array($prioridad, $prioridadesValidas, true)) {
        $errores[] = "La prioridad seleccionada no es válida.";
    }

    // Si hay errores, volver al formulario con los mensajes Y los datos ingresados
    if (!empty($errores)) {
        // Guardar los datos en sesión para re-rellenar el formulario
        // El usuario no pierde lo que escribió
        $_SESSION['form_data_sol'] = [
            'titulo'      => $titulo,
            'descripcion' => $descripcion,
            'prioridad'   => $prioridad,
            'tipo_id'     => $tipoId,
        ];
        $_SESSION['flash'] = ['tipo' => 'error', 'mensajes' => $errores];
        header('Location: /softgroup/views/solicitudes/crear.php');
        exit;
    }

    // --- Obtener el ID del estado 'Pendiente' ---
    // No hardcodeamos estado_id = 1 porque si re-insertan los datos, el ID puede cambiar.
    $estadoPendiente = $modeloEstado->obtenerEstadoPorNombre('Pendiente');
    if (!$estadoPendiente) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["Error interno: estado 'Pendiente' no encontrado."]
        ];
        header('Location: /softgroup/views/solicitudes/crear.php');
        exit;
    }

    // --- Crear la solicitud ---
    $solicitudId = $modeloSolicitud->crear(
        titulo:      $titulo,
        descripcion: $descripcion,
        prioridad:   $prioridad,
        tipoId:      $tipoId,
        usuarioId:   (int) $_SESSION['usuario_id'],
        estadoId:    (int) $estadoPendiente['id']
    );

    if (!$solicitudId) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["Error al crear la solicitud. Inténtalo de nuevo."]
        ];
        header('Location: /softgroup/views/solicitudes/crear.php');
        exit;
    }

    // Éxito: limpiar datos del formulario y redirigir al detalle
    unset($_SESSION['form_data_sol']);
    $_SESSION['flash'] = [
        'tipo'     => 'exito',
        'mensajes' => ["Solicitud #{$solicitudId} creada exitosamente."]
    ];
    header("Location: /softgroup/views/solicitudes/detalle.php?id={$solicitudId}");
    exit;
}

// =============================================================
// FUNCIÓN: procesarActualizarEstado()
// Valida y actualiza el estado de una solicitud existente.
// Solo Técnico y Jefe pueden hacer esto.
// =============================================================
function procesarActualizarEstado(): void {
    global $modeloSolicitud, $modeloEstado;

    // Solo Técnico y Jefe pueden cambiar estados
    requerirRol(['Tecnico', 'Jefe']);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /softgroup/views/solicitudes/listar.php');
        exit;
    }

    // Obtener y validar los datos
    // FILTER_VALIDATE_INT con min_range:
    //   Rechaza 0, negativos, strings y flotantes.
    //   Devuelve false si no es válido (no null).
    $solicitudId  = filter_input(INPUT_POST, 'solicitud_id',  FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $nuevoEstadoId = filter_input(INPUT_POST, 'nuevo_estado_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $comentario   = trim($_POST['comentario'] ?? '');

    if (!$solicitudId || !$nuevoEstadoId) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["Datos de actualización inválidos."]
        ];
        header("Location: /softgroup/views/solicitudes/listar.php");
        exit;
    }

    // Verificar que la solicitud existe
    $solicitud = $modeloSolicitud->obtenerPorId($solicitudId);
    if (!$solicitud) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["La solicitud no existe."]
        ];
        header('Location: /softgroup/views/solicitudes/listar.php');
        exit;
    }

    // Verificar que el nuevo estado existe
    $estadoNuevo = $modeloEstado->obtenerEstadoPorId($nuevoEstadoId);
    if (!$estadoNuevo) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["El estado seleccionado no es válido."]
        ];
        header("Location: /softgroup/views/solicitudes/detalle.php?id={$solicitudId}");
        exit;
    }

    // No permitir cambiar al mismo estado (validación también en JS)
    if ((int) $solicitud['estado_id'] === $nuevoEstadoId) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["La solicitud ya tiene el estado '{$estadoNuevo['nombre']}'."]
        ];
        header("Location: /softgroup/views/solicitudes/detalle.php?id={$solicitudId}");
        exit;
    }

    // Actualizar el estado
    $ok = $modeloSolicitud->actualizarEstado(
        solicitudId:   $solicitudId,
        nuevoEstadoId: $nuevoEstadoId,
        usuarioId:     (int) $_SESSION['usuario_id'],
        comentario:    $comentario
    );

    if ($ok) {
        $_SESSION['flash'] = [
            'tipo'     => 'exito',
            'mensajes' => ["Estado actualizado a '{$estadoNuevo['nombre']}' correctamente."]
        ];
    } else {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["Error al actualizar el estado. Inténtalo de nuevo."]
        ];
    }

    header("Location: /softgroup/views/solicitudes/detalle.php?id={$solicitudId}");
    exit;
}
