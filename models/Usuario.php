<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /models/Usuario.php
// Propósito: Centralizar TODAS las operaciones SQL sobre la tabla usuarios.
//
// Regla de oro de los modelos:
//   NUNCA imprimen HTML, redirigen ni acceden a $_SESSION.
//   Solo reciben datos, consultan la BD y devuelven resultados.
//
// Patrón de inyección de dependencias:
//   El modelo recibe $pdo en el constructor en lugar de crear la conexión
//   internamente. Ventaja: si queremos cambiar la BD o hacer pruebas,
//   podemos pasar una conexión diferente sin modificar el modelo.
// =============================================================
class Usuario {

    // La conexión PDO se guarda como propiedad privada.
    // private: solo accesible desde dentro de esta clase.
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // MÉTODO: obtenerPorEmail($email)
    // Busca un usuario por su email con JOIN a la tabla roles
    // para obtener el nombre del rol en una sola consulta.
    //
    // Lo usa: AuthController al procesar el formulario de login.
    // Retorna: array con los datos del usuario | false si no existe.
    // ==========================================================
    public function obtenerPorEmail(string $email): array|false {
        // Prepared statement: el ? es un marcador de posición.
        // PDO reemplaza el ? con el valor de forma segura (escapa caracteres
        // peligrosos), previniendo SQL Injection.
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.nombre, u.apellido, u.email,
                   u.password, u.activo, r.nombre AS rol
            FROM usuarios u
            INNER JOIN roles r ON u.rol_id = r.id
            WHERE u.email = ?
            LIMIT 1
        ");
        // execute() recibe un array con los valores para los ?
        $stmt->execute([$email]);
        // fetch() devuelve un array asociativo o false si no hay resultados
        return $stmt->fetch();
    }

    // ==========================================================
    // MÉTODO: obtenerPorId($id)
    // Devuelve los datos de un usuario por su ID, incluyendo el rol.
    // Retorna: array | false
    // ==========================================================
    public function obtenerPorId(int $id): array|false {
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.nombre, u.apellido, u.email,
                   u.activo, u.created_at, r.nombre AS rol, u.rol_id
            FROM usuarios u
            INNER JOIN roles r ON u.rol_id = r.id
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // ==========================================================
    // MÉTODO: obtenerTodos($soloActivos)
    // Lista usuarios con filtro opcional por estado activo.
    //
    // $soloActivos = true  → solo activos (para selects en formularios)
    // $soloActivos = false → todos, activos e inactivos (panel admin del Jefe)
    //
    // Por qué necesitamos ambos modos:
    //   El panel de gestión del Jefe necesita ver usuarios inactivos para
    //   poder reactivarlos. Pero un select para asignar técnico no debería
    //   mostrar técnicos deshabilitados.
    // Retorna: array de arrays (puede ser vacío [])
    // ==========================================================
    public function obtenerTodos(bool $soloActivos = true): array {
        if ($soloActivos) {
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.nombre, u.apellido, u.email,
                       u.activo, u.created_at, r.nombre AS rol
                FROM usuarios u
                INNER JOIN roles r ON u.rol_id = r.id
                WHERE u.activo = 1
                ORDER BY u.nombre ASC
            ");
            $stmt->execute();
        } else {
            // Sin filtro de activo: muestra todos
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.nombre, u.apellido, u.email,
                       u.activo, u.created_at, r.nombre AS rol
                FROM usuarios u
                INNER JOIN roles r ON u.rol_id = r.id
                ORDER BY u.activo DESC, u.nombre ASC
            ");
            // ORDER BY activo DESC: los activos (1) aparecen antes que los inactivos (0)
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    // ==========================================================
    // MÉTODO: crear($nombre, $apellido, $email, $password, $rolId)
    // Crea un nuevo usuario. Hashea la contraseña internamente.
    //
    // Por qué hashear aquí y no en el controlador:
    //   Si alguien llama a crear() directamente (otro script, CLI, etc.),
    //   la contraseña siempre quedará hasheada. El controlador no necesita
    //   saber cómo se almacena la contraseña.
    //
    // Retorna: true si se creó correctamente.
    // ==========================================================
    public function crear(
        string $nombre,
        string $apellido,
        string $email,
        string $password,
        int    $rolId
    ): bool {
        // password_hash() con PASSWORD_BCRYPT:
        //   - Genera una sal aleatoria automáticamente
        //   - Aplica el algoritmo bcrypt (diseñado para ser lento: ~100ms)
        //   - El hash resultante ya incluye la sal, no es necesario guardarla por separado
        //   - Nunca puede revertirse para obtener la contraseña original
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $this->pdo->prepare("
            INSERT INTO usuarios (nombre, apellido, email, password, rol_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nombre, $apellido, $email, $passwordHash, $rolId]);
        return $stmt->rowCount() > 0;
    }

    // ==========================================================
    // MÉTODO: toggleActivo($id)
    // Alterna el estado activo/inactivo de un usuario.
    //
    // Truco de SQL: activo = 1 - activo
    //   Si activo era 1 → 1 - 1 = 0 (deshabilitado)
    //   Si activo era 0 → 1 - 0 = 1 (habilitado)
    //   Un solo UPDATE sirve para ambas operaciones.
    //
    // Retorna: true si se actualizó correctamente.
    // ==========================================================
    public function toggleActivo(int $id): bool {
        $stmt = $this->pdo->prepare("
            UPDATE usuarios SET activo = 1 - activo WHERE id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // ==========================================================
    // MÉTODO: emailExiste($email, $excluirId)
    // Verifica si un email ya existe en la base de datos.
    //
    // $excluirId:
    //   Al CREAR un usuario: pasar 0 (no excluir ninguno)
    //   Al EDITAR un usuario: pasar su propio ID para que su email
    //   actual no cuente como duplicado.
    //
    // Retorna: true si el email ya está en uso (hay que rechazarlo).
    // ==========================================================
    public function emailExiste(string $email, int $excluirId = 0): bool {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM usuarios
            WHERE email = ? AND id != ?
        ");
        $stmt->execute([$email, $excluirId]);
        // fetchColumn() devuelve el primer campo de la primera fila (el COUNT)
        return (int) $stmt->fetchColumn() > 0;
    }
}
