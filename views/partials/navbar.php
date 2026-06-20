<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/partials/navbar.php
// Propósito: Sidebar de navegación con menú dinámico por rol.
//
// Características:
//   1. Detección de página activa (para aplicar clase .active)
//   2. Menú filtrado por rol (la sección admin solo existe para Jefe)
//   3. El sidebar se controla con CSS + JS para móviles
// =============================================================

// Obtener la URL actual para comparar con cada enlace del menú
// $_SERVER['REQUEST_URI'] devuelve la ruta completa: /softgroup/views/solicitudes/listar.php
$urlActual = $_SERVER['REQUEST_URI'];

// Función auxiliar: determina si un enlace es la página actual
// strpos($haystack, $needle) devuelve la posición o false si no lo encuentra
// Con !== false, distinguimos "no encontrado" de "encontrado en posición 0"
function esActivo(string $ruta, string $urlActual): string {
    return (strpos($urlActual, $ruta) !== false) ? 'sidebar__link--activo' : '';
}
?>

<!-- SIDEBAR -->
<nav class="sidebar" id="sidebar" aria-label="Menú principal">

    <!-- Logo / Título del sistema -->
    <div class="sidebar__header">
        <div class="sidebar__logo">SG</div>
        <div class="sidebar__titulo">
            <span class="sidebar__nombre">SoftGroup</span>
            <span class="sidebar__subtitulo">Gestión de Solicitudes</span>
        </div>
    </div>

    <!-- Menú principal -->
    <ul class="sidebar__menu" role="list">

        <!-- Solicitudes: visible para TODOS los roles autenticados -->
        <li class="sidebar__item">
            <a href="/softgroup/views/solicitudes/listar.php"
               class="sidebar__link <?= esActivo('/solicitudes/listar', $urlActual) ?>">
                <!-- Ícono SVG inline para no depender de fuentes externas -->
                <svg class="sidebar__icono" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" aria-hidden="true">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                    <rect x="9" y="3" width="6" height="4" rx="2"/>
                    <line x1="9" y1="12" x2="15" y2="12"/>
                    <line x1="9" y1="16" x2="13" y2="16"/>
                </svg>
                Solicitudes
            </a>
        </li>

        <!-- Nueva Solicitud: visible para TODOS los roles -->
        <li class="sidebar__item">
            <a href="/softgroup/views/solicitudes/crear.php"
               class="sidebar__link <?= esActivo('/solicitudes/crear', $urlActual) ?>">
                <svg class="sidebar__icono" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="16"/>
                    <line x1="8" y1="12" x2="16" y2="12"/>
                </svg>
                Nueva Solicitud
            </a>
        </li>

        <?php
        // SECCIÓN ADMINISTRACIÓN: solo para el Jefe
        // Importante: no ocultamos con CSS (display:none), directamente
        // no generamos el HTML. Si usáramos CSS, un usuario técnico podría
        // ver el enlace en el código fuente del navegador.
        if (tieneRol(['Jefe'])):
        ?>
        <!-- Separador visual entre secciones del menú -->
        <li class="sidebar__separador">
            <span>Administración</span>
        </li>

        <li class="sidebar__item">
            <a href="/softgroup/views/usuarios/gestionar.php"
               class="sidebar__link <?= esActivo('/usuarios/gestionar', $urlActual) ?>">
                <svg class="sidebar__icono" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 00-3-3.87"/>
                    <path d="M16 3.13a4 4 0 010 7.75"/>
                </svg>
                Usuarios
            </a>
        </li>
        <?php endif; ?>

    </ul>

    <!-- Botón de cierre de sesión en la parte inferior del sidebar -->
    <div class="sidebar__footer">
        <form method="POST" action="/softgroup/controllers/AuthController.php?action=logout">
            <button type="submit" class="sidebar__logout">
                <svg class="sidebar__icono" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Cerrar Sesión
            </button>
        </form>
    </div>

</nav>

<!-- Overlay oscuro para móviles (aparece detrás del sidebar abierto) -->
<div class="sidebar__overlay" id="sidebar-overlay" aria-hidden="true"></div>
