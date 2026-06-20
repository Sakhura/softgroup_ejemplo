<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /controllers/UsuarioController.php
// Propósito: Crear usuarios y alternar su estado activo/inactivo.
// Acceso: Exclusivo del rol Jefe.
//
// Regla de negocio crítica:
//   El Jefe NO puede deshabilitarse a sí mismo.
//   Si lo hiciera, su cuenta quedaría inactiva y nadie con rol
//   Jefe podría reactivarla → el sistema quedaría sin administrador.
// =============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Estado.php';

// Solo el Jefe puede gestionar usuarios
requerirRol(['Jefe']);

$modeloUsuario = new Usuario($pdo);
$modeloEstado  = new Estado($pdo);

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'crear':
        procesarCrear();
        break;
    case 'toggle_activo':
        procesarToggleActivo();
        break;
    default:
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
}

// =============================================================
// FUNCIÓN: procesarCrear()
// Valida y crea un nuevo usuario en el sistema.
// =============================================================
function procesarCrear(): void {
    global $modeloUsuario, $modeloEstado;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
    }

    // Obtener datos del formulario
    $nombre    = trim($_POST['nombre']    ?? '');
    $apellido  = trim($_POST['apellido']  ?? '');
    $email     = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';
    $rolId     = (int) ($_POST['rol_id'] ?? 0);

    $errores = [];

    // NOMBRE: solo letras del alfabeto español (incluye tildes, ñ) y espacios
    // preg_match valida con expresión regular:
    //   ^ inicio del string
    //   [a-záéíóúüñ\s]+ uno o más caracteres de ese conjunto
    //   $ fin del string
    //   /i flag: case insensitive (no distingue mayúsculas)
    if (empty($nombre)) {
        $errores[] = "El nombre es requerido.";
    } elseif (!preg_match('/^[a-záéíóúüñ\s]+$/i', $nombre)) {
        $errores[] = "El nombre solo puede contener letras y espacios.";
    }

    if (empty($apellido)) {
        $errores[] = "El apellido es requerido.";
    } elseif (!preg_match('/^[a-záéíóúüñ\s]+$/i', $apellido)) {
        $errores[] = "El apellido solo puede contener letras y espacios.";
    }

    // EMAIL: formato válido y que no exista ya en la BD
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El email no tiene un formato válido.";
    } elseif ($modeloUsuario->emailExiste($email)) {
        // Validación cruzada con la BD: el email debe ser único
        $errores[] = "El email ya está registrado en el sistema.";
    }

    // CONTRASEÑA: mínimo 8 chars + al menos una mayúscula + al menos un número
    if (empty($password)) {
        $errores[] = "La contraseña es requerida.";
    } elseif (strlen($password) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errores[] = "La contraseña debe tener al menos una letra mayúscula.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errores[] = "La contraseña debe tener al menos un número.";
    }

    // CONFIRMACIÓN: las dos contraseñas deben ser idénticas
    // Comparación con === (estricta): mismo valor Y mismo tipo
    if ($password !== $password2) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    // ROL: debe ser un ID válido que exista en la BD
    // No validamos contra una lista hardcodeada (ej: [1,2,3]),
    // sino contra los IDs reales de la BD para que funcione si se agregan roles.
    $rolesValidos = array_column($modeloEstado->obtenerRoles(), 'id');
    if ($rolId <= 0 || !in_array($rolId, array_map('intval', $rolesValidos), true)) {
        $errores[] = "El rol seleccionado no es válido.";
    }

    if (!empty($errores)) {
        $_SESSION['flash'] = ['tipo' => 'error', 'mensajes' => $errores];
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
    }

    // Crear el usuario (el modelo hashea la contraseña internamente)
    $ok = $modeloUsuario->crear($nombre, $apellido, $email, $password, $rolId);

    if ($ok) {
        $_SESSION['flash'] = [
            'tipo'     => 'exito',
            'mensajes' => ["Usuario {$nombre} {$apellido} creado exitosamente."]
        ];
    } else {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["Error al crear el usuario. Inténtalo de nuevo."]
        ];
    }

    header('Location: /softgroup/views/usuarios/gestionar.php');
    exit;
}

// =============================================================
// FUNCIÓN: procesarToggleActivo()
// Activa o desactiva un usuario (borrado lógico).
//
// Por qué usar POST y no GET (enlace):
//   GET: <a href="?action=toggle&id=5"> → Peligroso
//     Un atacante podría poner <img src="esa URL"> en un email.
//     Cuando el Jefe abre el email, el navegador carga la imagen
//     y sin saberlo ejecuta la acción (CSRF).
//   POST: requiere un <form> explícito. No se puede disparar con <img>.
// =============================================================
function procesarToggleActivo(): void {
    global $modeloUsuario;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
    }

    $usuarioObjetivoId = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if (!$usuarioObjetivoId) {
        $_SESSION['flash'] = ['tipo' => 'error', 'mensajes' => ["ID de usuario inválido."]];
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
    }

    // REGLA DE NEGOCIO CRÍTICA: El Jefe no puede deshabilitarse a sí mismo
    if ($usuarioObjetivoId === (int) $_SESSION['usuario_id']) {
        $_SESSION['flash'] = [
            'tipo'     => 'error',
            'mensajes' => ["No puedes deshabilitar tu propia cuenta."]
        ];
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
    }

    // Verificar que el usuario objetivo existe
    $usuarioObjetivo = $modeloUsuario->obtenerPorId($usuarioObjetivoId);
    if (!$usuarioObjetivo) {
        $_SESSION['flash'] = ['tipo' => 'error', 'mensajes' => ["Usuario no encontrado."]];
        header('Location: /softgroup/views/usuarios/gestionar.php');
        exit;
    }

    $ok = $modeloUsuario->toggleActivo($usuarioObjetivoId);

    if ($ok) {
        // Determinar si fue activar o desactivar para el mensaje
        $nuevoEstado = $usuarioObjetivo['activo'] ? 'deshabilitado' : 'habilitado';
        $_SESSION['flash'] = [
            'tipo'     => 'exito',
            'mensajes' => [
                "Usuario {$usuarioObjetivo['nombre']} {$usuarioObjetivo['apellido']} {$nuevoEstado} correctamente."
            ]
        ];
    } else {
        $_SESSION['flash'] = ['tipo' => 'error', 'mensajes' => ["Error al cambiar el estado del usuario."]];
    }

    header('Location: /softgroup/views/usuarios/gestionar.php');
    exit;
}
