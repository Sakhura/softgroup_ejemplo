<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/partials/header.php
// Propósito: Abrir el HTML de cada página protegida.
//            Incluye <head>, sidebar, topbar y flash messages.
//
// Cómo usarlo en cada vista:
//   <?php
//     $tituloPagina = 'Nombre de la Página';
//     require_once __DIR__ . '/../../config/session.php';
//     require_once __DIR__ . '/../../config/database.php';
//     requerirLogin(); // o requerirRol(['Jefe'])
//     // ... cargar modelos y datos ...
//   ?>
//   <?php require_once __DIR__ . '/../partials/header.php'; ?>
//   <!-- CONTENIDO DE LA PÁGINA -->
//   <?php require_once __DIR__ . '/../partials/footer.php'; ?>
//
// Por qué __DIR__ y no rutas relativas:
//   __DIR__ siempre apunta al directorio del archivo actual.
//   Una ruta relativa '../config/' cambia según desde dónde
//   PHP ejecute el script. __DIR__ es absoluta y predecible.
// =============================================================

// Leer y borrar el flash message en una sola operación.
// Si no borramos de $_SESSION inmediatamente, el mensaje
// reaparecería en la siguiente recarga de la página.
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Obtener datos del usuario actual para mostrar en la topbar
$usuarioActual = obtenerUsuarioActual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- $tituloPagina debe estar definida en la vista que incluye este partial -->
    <title><?= htmlspecialchars($tituloPagina ?? 'SoftGroup') ?> — SoftGroup</title>
    <link rel="stylesheet" href="/softgroup/assets/css/style.css">
</head>
<body>

<!-- ============================================================
     SIDEBAR: navegación lateral
     Se incluye aquí para que aparezca en TODAS las páginas.
     El contenido del menú depende del rol (ver navbar.php).
     ============================================================ -->
<div class="layout">

    <?php require_once __DIR__ . '/navbar.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="layout__main" id="main-content">

        <!-- TOPBAR: barra superior fija -->
        <header class="topbar">
            <!-- Botón hamburguesa para móviles -->
            <button class="topbar__hamburger" id="btn-hamburger"
                    aria-label="Abrir menú" aria-expanded="false"
                    aria-controls="sidebar">
                <!-- Tres líneas del ícono hamburguesa -->
                <span></span>
                <span></span>
                <span></span>
            </button>

            <!-- Título de la página actual -->
            <h1 class="topbar__titulo">
                <?= htmlspecialchars($tituloPagina ?? 'SoftGroup') ?>
            </h1>

            <!-- Info del usuario en sesión -->
            <div class="topbar__usuario">
                <!-- Avatar con la inicial del nombre -->
                <div class="topbar__avatar">
                    <?= htmlspecialchars(mb_strtoupper(mb_substr($usuarioActual['nombre'], 0, 1))) ?>
                </div>
                <div class="topbar__info">
                    <span class="topbar__nombre">
                        <?= htmlspecialchars($usuarioActual['nombre'] . ' ' . $usuarioActual['apellido']) ?>
                    </span>
                    <span class="topbar__rol">
                        <?= htmlspecialchars($usuarioActual['rol']) ?>
                    </span>
                </div>
            </div>
        </header>

        <!-- ============================================================
             FLASH MESSAGES: notificaciones temporales
             Se muestran una sola vez (ya se borraron de $_SESSION arriba).
             main.js los elimina automáticamente después de 5 segundos.
             ============================================================ -->
        <?php if ($flash): ?>
            <div class="flash flash--<?= htmlspecialchars($flash['tipo']) ?>" role="alert">
                <?php foreach ($flash['mensajes'] as $msg): ?>
                    <p><?= htmlspecialchars($msg) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- El contenido de la página va a continuación de este partial -->
        <main class="contenido">
