<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /controllers/AuthController.php
// Propósito: Manejar el login y logout del sistema.
//
// Regla de oro del controlador:
//   Solo valida, llama al modelo y redirige.
//   NUNCA escribe HTML ni SQL directo.
//
// Flujo de una petición POST al login:
//   1. Verificaciones baratas (ya autenticado, método POST)
//   2. Sanitizar y validar formato (sin consultar la BD)
//   3. Consultar la BD solo si el formato es válido
//   4. Verificar estado activo
//   5. Verificar contraseña
//   6. Si todo OK: crear sesión y redirigir
// =============================================================

// Cargar configuración de sesión y conexión a BD
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

// Instanciar el modelo pasando la conexión PDO
$modeloUsuario = new Usuario($pdo);

// Detectar qué acción se solicitó (por ahora solo 'logout', el login es el default)
$action = $_GET['action'] ?? 'login';

if ($action === 'logout') {
    cerrarSesion();
    header('Location: /softgroup/views/auth/login.php');
    exit;
}

// Si no es POST, redirigir al formulario de login
// El controlador no se visita directamente en el navegador, solo via POST del form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /softgroup/views/auth/login.php');
    exit;
}

// =============================================================
// GUARDIA 1: ¿Ya está autenticado?
// No tiene sentido procesar un login si ya hay sesión activa.
// =============================================================
if (estaAutenticado()) {
    header('Location: /softgroup/views/solicitudes/listar.php');
    exit;
}

// =============================================================
// SANITIZAR DATOS DE ENTRADA
// Nunca confiar en lo que viene del formulario.
//
// filter_input(INPUT_POST, 'campo', FILTRO):
//   - Obtiene el valor de $_POST de forma segura
//   - Aplica el filtro indicado
//   - Devuelve null si el campo no existe (más seguro que $_POST['campo'])
//
// FILTER_SANITIZE_EMAIL: elimina caracteres ilegales en emails
//   Ej: "admin@softgroup.cl<script>" → "admin@softgroup.cl"
//
// trim(): elimina espacios al inicio y final del string
//   Previene que "  Admin123!  " se considere una contraseña diferente.
// =============================================================
$email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');
$password = trim($_POST['password'] ?? '');

// =============================================================
// VALIDACIÓN DE FORMATO (sin consultar la BD)
// Se valida el formato PRIMERO para no gastar una consulta SQL
// en datos que claramente son incorrectos.
//
// FILTER_VALIDATE_EMAIL verifica estructura: usuario@dominio.ext
// =============================================================
$errores = [];

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "Credenciales incorrectas.";
}
if (empty($password)) {
    $errores[] = "Credenciales incorrectas.";
}

// Si hay errores de formato, volver al formulario con mensaje genérico
if (!empty($errores)) {
    $_SESSION['flash'] = [
        'tipo'     => 'error',
        'mensajes' => ["Email o contraseña incorrectos."]
    ];
    // Guardar el email para pre-rellenar el formulario (mejor UX)
    $_SESSION['email_previo'] = $email;
    header('Location: /softgroup/views/auth/login.php');
    exit;
}

// =============================================================
// CONSULTAR LA BD
// Solo llegamos aquí si el formato es válido.
// =============================================================
$usuario = $modeloUsuario->obtenerPorEmail($email);

// =============================================================
// TÉCNICA DE SEGURIDAD: Mensaje genérico para TODOS los fallos
//
// Si mostráramos mensajes específicos como "Email no encontrado"
// o "Contraseña incorrecta", un atacante podría:
//   1. Probar miles de emails hasta encontrar uno que responda
//      "Contraseña incorrecta" (sabe que el email existe)
//   2. Usar esa lista para ataques de fuerza bruta dirigidos.
//
// Con mensaje genérico, el atacante nunca sabe si el email existe.
//
// usleep(random_int(100000, 300000)):
//   Agrega un retraso aleatorio de 100-300 milisegundos.
//   Sin esto, la respuesta rápida (1ms) cuando el email no existe
//   vs la respuesta lenta (100ms, bcrypt) cuando existe revela
//   qué emails son válidos. Esto se llama "timing attack".
// =============================================================
if (!$usuario) {
    usleep(random_int(100000, 300000)); // Simular tiempo de bcrypt
    $_SESSION['flash'] = [
        'tipo'     => 'error',
        'mensajes' => ["Email o contraseña incorrectos."]
    ];
    $_SESSION['email_previo'] = $email;
    header('Location: /softgroup/views/auth/login.php');
    exit;
}

// Verificar que la cuenta esté activa
// Mismo mensaje genérico: no revelar si el email existe pero está inactivo
if (!$usuario['activo']) {
    usleep(random_int(100000, 300000));
    $_SESSION['flash'] = [
        'tipo'     => 'error',
        'mensajes' => ["Email o contraseña incorrectos."]
    ];
    $_SESSION['email_previo'] = $email;
    header('Location: /softgroup/views/auth/login.php');
    exit;
}

// =============================================================
// VERIFICAR CONTRASEÑA
// password_verify($planoDelForm, $hashDeLaBD):
//   - El hash en BD incluye la sal aleatoria
//   - PHP extrae la sal del hash y aplica bcrypt al texto plano
//   - Compara el resultado con el hash almacenado
//   - Devuelve true si coinciden, false si no
//   - Nunca se puede revertir un hash para obtener la contraseña
// =============================================================
if (!password_verify($password, $usuario['password'])) {
    usleep(random_int(100000, 300000));
    $_SESSION['flash'] = [
        'tipo'     => 'error',
        'mensajes' => ["Email o contraseña incorrectos."]
    ];
    $_SESSION['email_previo'] = $email;
    header('Location: /softgroup/views/auth/login.php');
    exit;
}

// =============================================================
// LOGIN EXITOSO
//
// session_regenerate_id(true):
//   Genera un NUEVO ID de sesión y destruye el anterior.
//   Previene Session Fixation: un atacante podría haber "fijado"
//   un ID de sesión conocido antes del login (ej: via URL).
//   Al regenerar, ese ID fijado queda inválido.
//   El 'true' elimina el archivo de sesión antiguo del servidor.
// =============================================================
session_regenerate_id(true);

// Poblar $_SESSION con los datos del usuario para usarlos en todo el sistema
$_SESSION['usuario_id']       = $usuario['id'];
$_SESSION['usuario_nombre']   = $usuario['nombre'];
$_SESSION['usuario_apellido'] = $usuario['apellido'];
$_SESSION['usuario_email']    = $usuario['email'];
$_SESSION['usuario_rol']      = $usuario['rol'];

// Limpiar el email previo si existía de un intento fallido anterior
unset($_SESSION['email_previo']);

// Flash message de bienvenida
$_SESSION['flash'] = [
    'tipo'     => 'exito',
    'mensajes' => ["Bienvenido, {$usuario['nombre']}!"]
];

header('Location: /softgroup/views/solicitudes/listar.php');
exit;
