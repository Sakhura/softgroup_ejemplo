<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /models/Estado.php
// Propósito: Consultas sobre las tablas catálogo del sistema:
//            estados, roles y tipos_solicitud.
//
// Por qué juntar los tres en un modelo:
//   Son tablas de referencia que raramente cambian y solo se leen
//   (no se crean ni modifican desde la aplicación). Agruparlas evita
//   crear tres archivos con un solo método cada uno.
// =============================================================
class Estado {

    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // MÉTODO: obtenerEstados()
    // Devuelve todos los estados con id, nombre, color y orden.
    //
    // Por qué ORDER BY orden y no ORDER BY id o nombre:
    //   El campo 'orden' permite un orden lógico (Pendiente → En Proceso
    //   → Resuelto → Cerrado) que no coincide ni con el ID ni el alfabético.
    // ==========================================================
    public function obtenerEstados(): array {
        $stmt = $this->pdo->query("
            SELECT id, nombre, color, orden
            FROM estados
            ORDER BY orden ASC
        ");
        return $stmt->fetchAll();
    }

    // ==========================================================
    // MÉTODO: obtenerEstadoPorId($id)
    // Busca un estado por su ID.
    //
    // Lo usa: SolicitudController para verificar que el estado_id
    // enviado desde un formulario realmente exista en la BD.
    // Esta validación "cruzada" previene que un usuario manipule
    // el HTML y envíe un ID inventado.
    //
    // Retorna: array con datos del estado | false si no existe.
    // ==========================================================
    public function obtenerEstadoPorId(int $id): array|false {
        $stmt = $this->pdo->prepare("
            SELECT id, nombre, color FROM estados WHERE id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // ==========================================================
    // MÉTODO: obtenerEstadoPorNombre($nombre)
    // Busca un estado por su nombre exacto.
    //
    // Lo usa: SolicitudController al crear una solicitud nueva,
    // para obtener el id del estado 'Pendiente' sin hardcodearlo.
    //
    // Por qué no hardcodear el id (ej: estado_id = 1):
    //   Si alguien re-inserta los datos con distinto orden, el ID
    //   podría cambiar. Buscar por nombre 'Pendiente' es más robusto.
    //
    // Retorna: array | false
    // ==========================================================
    public function obtenerEstadoPorNombre(string $nombre): array|false {
        $stmt = $this->pdo->prepare("
            SELECT id, nombre, color FROM estados WHERE nombre = ?
        ");
        $stmt->execute([$nombre]);
        return $stmt->fetch();
    }

    // ==========================================================
    // MÉTODO: obtenerTipos()
    // Devuelve solo los tipos de solicitud con activo = 1.
    //
    // Respeta el borrado lógico: los tipos deshabilitados no
    // aparecen en el formulario de crear solicitud, pero las
    // solicitudes que ya los usaron siguen intactas en la BD.
    // ==========================================================
    public function obtenerTipos(): array {
        $stmt = $this->pdo->query("
            SELECT id, nombre FROM tipos_solicitud
            WHERE activo = 1
            ORDER BY nombre ASC
        ");
        return $stmt->fetchAll();
    }

    // ==========================================================
    // MÉTODO: obtenerRoles()
    // Devuelve todos los roles para poblar el select al crear usuarios.
    // ==========================================================
    public function obtenerRoles(): array {
        $stmt = $this->pdo->query("
            SELECT id, nombre FROM roles ORDER BY id ASC
        ");
        return $stmt->fetchAll();
    }
}
