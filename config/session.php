<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /config/session.php
// Propósito: Iniciar la sesión de forma segura y proveer
//            funciones de autenticación y control de acceso.
//
// Sin este archivo, cualquier persona puede acceder a cualquier
// vista escribiendo la URL directamente, incluso sin hacer login.
//
// Se incluye en TODOS los archivos que necesiten sesión:
//   require_once __DIR__ . '/../../config/session.php';
// =============================================================

// --- Configuración de seguridad de la cookie de sesión ---
// Estas opciones deben configurarse ANTES de session_start().
// Si se configuran después, no tienen efecto.

ini_set('session.cookie_httponly', 1);
// cookie_httponly = 1: JavaScript del navegador NO puede leer PHPSESSID.
// Protege contra ataques XSS que intentan robar la cookie de sesión.

ini_set('session.use_strict_mode', 1);
// use_strict_mode = 1: PHP rechaza IDs de sesión que no generó él mismo.
// Protege contra Session Fixation: el atacante no puede forzar un ID conocido.

ini_set('session.cookie_samesite', 'Lax');
// samesite = Lax: la cookie no se envía en peticiones cross-site (ej: formularios
// de terceros). Protege contra CSRF. 'Lax' permite navegación normal entre páginas.

// En producción con HTTPS agregar:
// ini_set('session.cookie_secure', 1);  // Solo enviar cookie por HTTPS

session_start();

// =============================================================
// FUNCIÓN: estaAutenticado()
// Verifica si hay un usuario con sesión activa.
// Retorna: true/false
// Uso: if (estaAutenticado()) { ... }
// =============================================================
function estaAutenticado(): bool {
    return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
}

// =============================================================
// FUNCIÓN: tieneRol(array $roles)
// Verifica si el usuario actual tiene alguno de los roles indicados.
// Retorna: true si el rol coincide, false en caso contrario.
// Uso: if (tieneRol(['Tecnico', 'Jefe'])) { mostrar_botón(); }
// =============================================================
function tieneRol(array $roles): bool {
    if (!estaAutenticado()) return false;
    // in_array con tercer parámetro true = comparación estricta (tipo y valor)
    return in_array($_SESSION['usuario_rol'], $roles, true);
}

// =============================================================
// FUNCIÓN: requerirLogin()
// Guard básico: si no hay sesión, redirige al login.
// Usar al inicio de vistas que cualquier usuario autenticado puede ver.
// Después de header() siempre hacer exit() o el script sigue ejecutando.
// =============================================================
function requerirLogin(): void {
    if (!estaAutenticado()) {
        header('Location: /softgroup/views/auth/login.php');
        exit;
    }
}

// =============================================================
// FUNCIÓN: requerirRol(array $roles)
// Guard completo: verifica autenticación Y que el usuario tenga
// uno de los roles permitidos. Si no, redirige con HTTP 403.
// Usar en vistas exclusivas de ciertos roles (ej: gestión de usuarios).
// =============================================================
function requerirRol(array $roles): void {
    // Primero verificar que hay sesión activa
    if (!estaAutenticado()) {
        header('Location: /softgroup/views/auth/login.php');
        exit;
    }
    // Luego verificar que el rol del usuario está en la lista permitida
    if (!tieneRol($roles)) {
        // 403 Forbidden: el servidor entendió la petición pero la rechaza
        http_response_code(403);
        header('Location: /softgroup/views/solicitudes/listar.php');
        exit;
    }
}

// =============================================================
// FUNCIÓN: obtenerUsuarioActual()
// Devuelve los datos del usuario en sesión como array asociativo.
// Retorna: array con id, nombre, apellido, email, rol | null si no hay sesión
// =============================================================
function obtenerUsuarioActual(): ?array {
    if (!estaAutenticado()) return null;
    return [
        'id'       => $_SESSION['usuario_id'],
        'nombre'   => $_SESSION['usuario_nombre'],
        'apellido' => $_SESSION['usuario_apellido'],
        'email'    => $_SESSION['usuario_email'],
        'rol'      => $_SESSION['usuario_rol'],
    ];
}

// =============================================================
// FUNCIÓN: cerrarSesion()
// Destruye la sesión completamente en tres pasos:
//   1. Vaciar el array $_SESSION (los datos en memoria)
//   2. Eliminar la cookie del navegador del usuario
//   3. Destruir el archivo de sesión en el servidor
// Los tres pasos son necesarios para un logout seguro completo.
// =============================================================
function cerrarSesion(): void {
    // Paso 1: Vaciar todos los datos de sesión en memoria
    $_SESSION = [];

    // Paso 2: Eliminar la cookie PHPSESSID del navegador
    // Enviamos la misma cookie pero con fecha de expiración en el pasado
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',                  // Valor vacío
            time() - 42000,      // Fecha en el pasado → el navegador la borra
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Paso 3: Destruir el archivo de sesión en el servidor
    session_destroy();
}
