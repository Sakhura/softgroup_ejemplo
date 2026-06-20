<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /index.php
// Propósito: Punto de entrada raíz del sistema.
//
// Por qué es necesario este archivo:
//   Sin index.php, Apache mostraría el listado de directorios
//   del proyecto (Directory Listing), exponiendo al público:
//     /config/database.php (credenciales de la BD)
//     /database/softgroup.sql (estructura completa de la BD)
//     Toda la arquitectura de carpetas del sistema
//
//   Con index.php, Apache lo ejecuta en lugar de mostrar directorios.
//
// Comportamiento:
//   - Con sesión activa  → ir al listado de solicitudes
//   - Sin sesión         → ir al formulario de login
//
// IMPORTANTE: exit() después de header('Location:') es OBLIGATORIO.
//   Sin exit(), PHP continúa ejecutando el código siguiente aunque
//   el navegador ya haya recibido la redirección. Esto puede:
//   - Imprimir contenido no deseado antes de que la redirección ocurra
//   - Causar que se procesen acciones dos veces
// =============================================================

require_once __DIR__ . '/config/session.php';

if (estaAutenticado()) {
    // Ya hay sesión: ir directamente al listado de solicitudes
    header('Location: /softgroup/views/solicitudes/listar.php');
} else {
    // Sin sesión: ir al login
    header('Location: /softgroup/views/auth/login.php');
}

// exit() es obligatorio después de header() con Location
exit;
