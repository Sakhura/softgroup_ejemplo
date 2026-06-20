<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /models/Solicitud.php
// Propósito: Todas las operaciones SQL sobre solicitudes e historial.
//
// Conceptos clave de este modelo:
//   - Transacciones para garantizar atomicidad
//   - JOINs múltiples para devolver nombres en lugar de solo IDs
//   - LEFT JOIN en historial para incluir la primera entrada (sin estado anterior)
// =============================================================
class Solicitud {

    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // MÉTODO: crear($titulo, $descripcion, $prioridad, $tipoId, $usuarioId, $estadoId)
    //
    // Por qué usar TRANSACCIÓN aquí:
    //   Al crear una solicitud necesitamos DOS operaciones SQL:
    //     1. INSERT en solicitudes
    //     2. INSERT en historial_cambios (entrada inicial de auditoría)
    //
    //   Sin transacción: si el paso 1 funciona pero el paso 2 falla,
    //   tenemos una solicitud sin historial. El registro queda corrupto.
    //
    //   Con transacción: si cualquier paso falla, rollBack() deshace
    //   todo. O se crean los dos registros o no se crea ninguno.
    //   Esto se llama ATOMICIDAD (todo o nada).
    //
    // Retorna: int con el ID de la nueva solicitud, o false si falló.
    // ==========================================================
    public function crear(
        string $titulo,
        string $descripcion,
        string $prioridad,
        int    $tipoId,
        int    $usuarioId,
        int    $estadoId
    ): int|false {
        try {
            // Inicio de la transacción: todos los cambios son TEMPORALES
            $this->pdo->beginTransaction();

            // Paso 1: Insertar la solicitud principal
            $stmt = $this->pdo->prepare("
                INSERT INTO solicitudes
                    (titulo, descripcion, prioridad, tipo_id, usuario_id, estado_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $titulo, $descripcion, $prioridad,
                $tipoId, $usuarioId, $estadoId
            ]);

            // lastInsertId() devuelve el ID autoincremental del INSERT anterior
            $solicitudId = (int) $this->pdo->lastInsertId();

            // Paso 2: Registrar la creación en el historial
            // estado_anterior = NULL porque es la primera entrada
            // comentario = NULL porque es creación automática
            $stmt = $this->pdo->prepare("
                INSERT INTO historial_cambios
                    (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario)
                VALUES (?, ?, NULL, ?, 'Solicitud creada')
            ");
            $stmt->execute([$solicitudId, $usuarioId, $estadoId]);

            // Confirmar: los cambios se vuelven PERMANENTES en la BD
            $this->pdo->commit();

            return $solicitudId;

        } catch (PDOException $e) {
            // Si algo salió mal, deshacer TODO lo que se hizo en esta transacción
            $this->pdo->rollBack();
            error_log("Error al crear solicitud: " . $e->getMessage());
            return false;
        }
    }

    // ==========================================================
    // MÉTODO: obtenerTodas($estadoId, $prioridad, $tipoId)
    // Lista solicitudes con filtros opcionales. Para Técnico y Jefe.
    //
    // Los parámetros son opcionales (null = sin filtro).
    // Se construye la cláusula WHERE dinámicamente según qué filtros
    // se enviaron, para evitar una consulta gigante con muchos AND 1=1.
    //
    // Retorna: array de solicitudes con datos de usuario, estado y tipo.
    // ==========================================================
    public function obtenerTodas(
        ?int    $estadoId  = null,
        ?string $prioridad = null,
        ?int    $tipoId    = null
    ): array {
        // Construir la consulta base con JOINs para obtener nombres
        $sql = "
            SELECT
                s.id, s.titulo, s.prioridad, s.created_at, s.updated_at,
                e.nombre  AS estado_nombre,
                e.color   AS estado_color,
                t.nombre  AS tipo_nombre,
                u.nombre  AS usuario_nombre,
                u.apellido AS usuario_apellido
            FROM solicitudes s
            INNER JOIN estados         e ON s.estado_id  = e.id
            INNER JOIN tipos_solicitud t ON s.tipo_id    = t.id
            INNER JOIN usuarios        u ON s.usuario_id = u.id
            WHERE 1=1
        ";
        // WHERE 1=1 siempre es verdadero. Permite agregar condiciones
        // con AND sin preocuparse por si es la primera o no.

        $params = [];

        // Agregar filtros solo si fueron enviados
        if ($estadoId !== null) {
            $sql .= " AND s.estado_id = ?";
            $params[] = $estadoId;
        }
        if ($prioridad !== null) {
            $sql .= " AND s.prioridad = ?";
            $params[] = $prioridad;
        }
        if ($tipoId !== null) {
            $sql .= " AND s.tipo_id = ?";
            $params[] = $tipoId;
        }

        $sql .= " ORDER BY s.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ==========================================================
    // MÉTODO: obtenerPorUsuario($usuarioId)
    // Lista solo las solicitudes del usuario indicado. Para Empleados.
    //
    // Por qué no usar obtenerTodas() con un filtro usuario_id:
    //   Separar el método deja clara la intención y facilita agregar
    //   lógica específica para empleados en el futuro.
    // ==========================================================
    public function obtenerPorUsuario(int $usuarioId): array {
        $stmt = $this->pdo->prepare("
            SELECT
                s.id, s.titulo, s.prioridad, s.created_at, s.updated_at,
                e.nombre  AS estado_nombre,
                e.color   AS estado_color,
                t.nombre  AS tipo_nombre
            FROM solicitudes s
            INNER JOIN estados         e ON s.estado_id = e.id
            INNER JOIN tipos_solicitud t ON s.tipo_id   = t.id
            WHERE s.usuario_id = ?
            ORDER BY s.created_at DESC
        ");
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }

    // ==========================================================
    // MÉTODO: obtenerPorId($id)
    // Detalle completo de una solicitud.
    // Incluye: solicitante, técnico asignado, estado con color.
    //
    // LEFT JOIN en asignado_a: el técnico puede ser NULL (sin asignar).
    // LEFT JOIN no excluye filas sin coincidencia (a diferencia de INNER JOIN).
    //
    // Retorna: array | false si no existe.
    // ==========================================================
    public function obtenerPorId(int $id): array|false {
        $stmt = $this->pdo->prepare("
            SELECT
                s.id, s.titulo, s.descripcion, s.prioridad,
                s.estado_id, s.usuario_id, s.asignado_a,
                s.created_at, s.updated_at,
                e.nombre  AS estado_nombre,
                e.color   AS estado_color,
                t.nombre  AS tipo_nombre,
                u.nombre  AS usuario_nombre,
                u.apellido AS usuario_apellido,
                u.email   AS usuario_email,
                tec.nombre  AS tecnico_nombre,
                tec.apellido AS tecnico_apellido
            FROM solicitudes s
            INNER JOIN estados         e   ON s.estado_id  = e.id
            INNER JOIN tipos_solicitud t   ON s.tipo_id    = t.id
            INNER JOIN usuarios        u   ON s.usuario_id = u.id
            LEFT  JOIN usuarios        tec ON s.asignado_a = tec.id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // ==========================================================
    // MÉTODO: actualizarEstado($solicitudId, $nuevoEstadoId, $usuarioId, $comentario)
    //
    // TRANSACCIÓN por la misma razón que crear():
    //   1. UPDATE estado en la solicitud
    //   2. INSERT en historial_cambios (con estado anterior y comentario)
    //   Si uno falla, ambos se deshacen.
    //
    // Retorna: true si todo fue bien, false si falló.
    // ==========================================================
    public function actualizarEstado(
        int    $solicitudId,
        int    $nuevoEstadoId,
        int    $usuarioId,
        string $comentario = ''
    ): bool {
        try {
            $this->pdo->beginTransaction();

            // Obtener el estado actual ANTES de cambiarlo (necesario para historial)
            $stmt = $this->pdo->prepare("
                SELECT estado_id FROM solicitudes WHERE id = ?
            ");
            $stmt->execute([$solicitudId]);
            $estadoAnterior = (int) $stmt->fetchColumn();

            // Paso 1: Actualizar el estado en la tabla solicitudes
            $stmt = $this->pdo->prepare("
                UPDATE solicitudes SET estado_id = ? WHERE id = ?
            ");
            $stmt->execute([$nuevoEstadoId, $solicitudId]);

            // Paso 2: Registrar el cambio en historial
            // comentario puede ser null (campo opcional en el formulario)
            $stmt = $this->pdo->prepare("
                INSERT INTO historial_cambios
                    (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $solicitudId,
                $usuarioId,
                $estadoAnterior,
                $nuevoEstadoId,
                $comentario ?: null  // Si el comentario está vacío, guardar NULL
            ]);

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error al actualizar estado: " . $e->getMessage());
            return false;
        }
    }

    // ==========================================================
    // MÉTODO: obtenerHistorial($solicitudId)
    // Timeline cronológico de todos los cambios de estado de una solicitud.
    //
    // Por qué LEFT JOIN en estado_anterior:
    //   La primera entrada del historial tiene estado_anterior = NULL.
    //   Con INNER JOIN, esa fila sería excluida del resultado porque
    //   no hay coincidencia en la tabla estados para NULL.
    //   Con LEFT JOIN, la fila se incluye aunque estado_anterior sea NULL.
    //
    // Retorna: array ordenado cronológicamente (más antiguo primero).
    // ==========================================================
    public function obtenerHistorial(int $solicitudId): array {
        $stmt = $this->pdo->prepare("
            SELECT
                h.id, h.comentario, h.fecha_cambio,
                ea.nombre AS estado_anterior_nombre,
                ea.color  AS estado_anterior_color,
                en.nombre AS estado_nuevo_nombre,
                en.color  AS estado_nuevo_color,
                u.nombre  AS usuario_nombre,
                u.apellido AS usuario_apellido,
                r.nombre  AS usuario_rol
            FROM historial_cambios h
            LEFT  JOIN estados en  ON h.estado_nuevo      = en.id
            LEFT  JOIN estados ea  ON h.estado_anterior    = ea.id
            INNER JOIN usuarios u  ON h.usuario_id         = u.id
            INNER JOIN roles    r  ON u.rol_id             = r.id
            WHERE h.solicitud_id = ?
            ORDER BY h.fecha_cambio ASC
        ");
        $stmt->execute([$solicitudId]);
        return $stmt->fetchAll();
    }
}
