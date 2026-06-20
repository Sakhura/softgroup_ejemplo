<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /database/seed.php
// Propósito: Crear el usuario administrador inicial.
// Ejecutar UNA SOLA VEZ en el navegador:
//   http://localhost/softgroup/database/seed.php
//
// ⚠️ SEGURIDAD: Eliminar este archivo antes de subir a producción.
//    Si queda accesible, cualquiera podría resetear el administrador.
// =============================================================

// Cargar la conexión PDO desde config/database.php
// __DIR__ apunta al directorio físico de este archivo (/database/).
// Así la ruta funciona sin importar desde dónde se ejecute el script.
require_once __DIR__ . '/../config/database.php';

// password_hash() aplica bcrypt con sal aleatoria automáticamente.
// El resultado es un hash de ~60 caracteres como:
//   $2y$10$eImiTXuWVxfM37uY4JANjO...
// Nunca se almacena la contraseña en texto plano.
$passwordHash = password_hash('Admin123!', PASSWORD_BCRYPT);

try {
    // Verificar si ya existe el administrador para no duplicarlo
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute(['admin@softgroup.cl']);

    if ($stmt->fetchColumn()) {
        // Ya existe: actualizar la contraseña (útil para reset)
        $stmt = $pdo->prepare("
            UPDATE usuarios SET password = ? WHERE email = ?
        ");
        $stmt->execute([$passwordHash, 'admin@softgroup.cl']);
        echo "✅ Contraseña del administrador actualizada.<br>";
    } else {
        // No existe: crear el usuario administrador
        // rol_id = 3 corresponde a 'Jefe' según el INSERT del SQL
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nombre, apellido, email, password, rol_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute(['Admin', 'SoftGroup', 'admin@softgroup.cl', $passwordHash, 3]);
        echo "✅ Usuario administrador creado exitosamente.<br>";
    }

    echo "<strong>Email:</strong> admin@softgroup.cl<br>";
    echo "<strong>Contraseña:</strong> Admin123!<br>";
    echo "<strong>Rol:</strong> Jefe<br>";
    echo "<br><a href='/softgroup/views/auth/login.php'>Ir al Login</a>";

} catch (PDOException $e) {
    // Si falla (ej: la BD no existe o la tabla no existe), mostrar el error
    echo "❌ Error: " . $e->getMessage();
    echo "<br>Verifica que ejecutaste primero softgroup.sql en phpMyAdmin.";
}
