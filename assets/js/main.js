/**
 * SoftGroup Ltda. — /assets/js/main.js
 * Comportamiento general de la interfaz:
 *   1. Toggle del sidebar (hamburguesa para móviles)
 *   2. Auto-dismiss de flash messages
 */

// ============================================================
// Esperar a que el DOM esté completamente cargado.
// DOMContentLoaded se dispara cuando el HTML está parseado,
// sin esperar imágenes ni estilos externos (más rápido que 'load').
// ============================================================
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================================
    // 1. TOGGLE DEL SIDEBAR (Hamburguesa)
    // En móviles el sidebar está fuera de la pantalla (transform: translateX(-100%)).
    // Al hacer click en el botón hamburguesa, se agrega la clase 'sidebar--open'
    // que lo mueve dentro de la pantalla con una transición CSS.
    // ==========================================================
    const btnHamburger  = document.getElementById('btn-hamburger');
    const sidebar       = document.getElementById('sidebar');
    const overlay       = document.getElementById('sidebar-overlay');

    if (btnHamburger && sidebar) {

        // Abrir/cerrar al hacer click en la hamburguesa
        btnHamburger.addEventListener('click', function () {
            toggleSidebar();
        });

        // Cerrar al hacer click en el overlay oscuro
        if (overlay) {
            overlay.addEventListener('click', function () {
                cerrarSidebar();
            });
        }

        // Cerrar con la tecla Escape (accesibilidad)
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sidebar.classList.contains('sidebar--open')) {
                cerrarSidebar();
                // Devolver el foco al botón hamburguesa (buena práctica UX)
                btnHamburger.focus();
            }
        });
    }

    function toggleSidebar() {
        const estaAbierto = sidebar.classList.toggle('sidebar--open');

        if (overlay) overlay.classList.toggle('sidebar__overlay--activo', estaAbierto);

        // aria-expanded: indica a lectores de pantalla si el menú está abierto
        // Es importante para accesibilidad (WCAG 2.1)
        btnHamburger.setAttribute('aria-expanded', estaAbierto ? 'true' : 'false');
    }

    function cerrarSidebar() {
        sidebar.classList.remove('sidebar--open');
        if (overlay) overlay.classList.remove('sidebar__overlay--activo');
        btnHamburger.setAttribute('aria-expanded', 'false');
    }

    // ==========================================================
    // 2. AUTO-DISMISS DE FLASH MESSAGES
    // Los mensajes de éxito/error desaparecen automáticamente
    // después de 5 segundos con una animación de fade out.
    //
    // Por qué 5 segundos:
    //   - Suficiente para leer el mensaje con calma
    //   - No tan largo como para que el usuario lo olvide y recargue
    // ==========================================================
    const flashMessages = document.querySelectorAll('.flash');

    flashMessages.forEach(function (flash) {
        // Esperar 5 segundos y luego iniciar la animación
        setTimeout(function () {
            // Agregar clase que dispara la transición CSS (opacity: 0)
            flash.style.opacity = '0';
            flash.style.transition = 'opacity 0.5s ease';

            // Después de la transición (0.5s), ocultar completamente
            // para que no ocupe espacio en el layout
            setTimeout(function () {
                flash.style.display = 'none';
            }, 500); // 500ms = duración de la transición CSS
        }, 5000); // 5000ms = 5 segundos visible
    });

});
