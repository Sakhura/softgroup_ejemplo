        </main><!-- /contenido -->
    </div><!-- /layout__main -->
</div><!-- /layout -->

<?php
// =============================================================
// SoftGroup Ltda. — Archivo: /views/partials/footer.php
// Propósito: Cerrar el layout HTML y cargar los scripts JS.
//
// Por qué los scripts van AL FINAL del body y no en el <head>:
//   Si estuvieran en <head>, el navegador los descarga y ejecuta
//   ANTES de renderizar el HTML. El script intentaría acceder a
//   elementos del DOM que todavía no existen → errores de JS.
//
//   Al final del body, el DOM está completo. Los scripts pueden
//   acceder a cualquier elemento sin necesidad de esperar eventos
//   como DOMContentLoaded.
// =============================================================
?>

<!-- Carga de scripts JS en orden de dependencias -->
<!-- 1. validaciones.js: funciones reutilizables (sin dependencias) -->
<script src="/softgroup/assets/js/validaciones.js"></script>
<!-- 2. main.js: usa el DOM → debe ir después del HTML -->
<script src="/softgroup/assets/js/main.js"></script>

</body>
</html>
