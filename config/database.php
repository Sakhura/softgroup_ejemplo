<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /config/database.php
// Propósito: Conexión centralizada a la base de datos con PDO.
//
// Por qué un archivo centralizado:
//   Si la contraseña cambia, hay un solo lugar para modificarla.
//   Sin esto, cada modelo tendría su propia conexión → 10 archivos
//   a actualizar ante cualquier cambio de configuración.
//
// Por qué PDO y no mysqli_connect():
//   - PDO soporta múltiples motores (MySQL, PostgreSQL, SQLite)
//   - Maneja errores con excepciones (try/catch), más predecible
//   - Prepared statements nativos previenen SQL Injection
// =============================================================

// --- SECCIÓN 1: Constantes de conexión ---
// define() crea constantes GLOBALES en mayúsculas por convención.
// No pueden sobreescribirse accidentalmente (son solo lectura).
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');        // Puerto MySQL por defecto
define('DB_NAME',    'softgroup_db');
define('DB_USER',    'root');        // Usuario por defecto en XAMPP
define('DB_PASS',    '');            // Contraseña vacía por defecto en XAMPP
define('DB_CHARSET', 'utf8mb4');     // Soporte completo de tildes, ñ y emojis

// --- SECCIÓN 2: DSN (Data Source Name) ---
// String de conexión que PDO necesita para saber a qué conectarse.
// Formato: motor:host=X;port=X;dbname=X;charset=X
$dsn = "mysql:host=" . DB_HOST
     . ";port="      . DB_PORT
     . ";dbname="    . DB_NAME
     . ";charset="   . DB_CHARSET;

// --- SECCIÓN 3: Opciones de comportamiento de PDO ---
$opciones = [
    // ERRMODE_EXCEPTION: convierte errores SQL silenciosos en excepciones.
    // Sin esto, una consulta fallida devolvería false y podría pasar
    // desapercibida. Con esto, se lanza una PDOException que podemos capturar.
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    // FETCH_ASSOC: fetchAll() devuelve arrays con claves nombradas.
    //   Con esto:    $row['nombre'] en lugar de $row[0]
    //   Mucho más legible y menos propenso a errores por índice.
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // EMULATE_PREPARES false: usa prepared statements REALES de MySQL.
    //   Por defecto PHP los simula, lo que puede tener edge cases de seguridad.
    //   Con false, MySQL procesa la consulta y los parámetros por separado.
    PDO::ATTR_EMULATE_PREPARES   => false,

    // MYSQL_ATTR_INIT_COMMAND: fuerza utf8mb4 al conectar.
    //   Garantiza que tildes y ñ se guarden y recuperen correctamente
    //   sin importar la configuración del servidor MySQL.
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
];

// --- SECCIÓN 4: Crear la conexión ---
// La variable $pdo quedará disponible en cualquier archivo que haga
// require_once de database.php.
try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);

} catch (PDOException $e) {
    // Si la conexión falla (BD apagada, credenciales wrongas, etc.),
    // mostramos un mensaje genérico al usuario y registramos el detalle.
    // NUNCA mostrar $e->getMessage() directamente en producción:
    //   podría revelar contraseñas, nombres de BD o estructura interna.
    error_log("Error de conexión BD: " . $e->getMessage());
    die("Error interno del servidor. Por favor contacte al administrador.");
}
