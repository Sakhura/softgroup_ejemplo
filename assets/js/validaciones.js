/**
 * SoftGroup Ltda. — /assets/js/validaciones.js
 * Funciones reutilizables de validación de formularios.
 *
 * Por qué un archivo separado y no inline en cada vista:
 *   Todas las vistas con formularios necesitan las mismas funciones.
 *   Un archivo separado evita duplicar el código y garantiza
 *   que un cambio en una función afecte a todos los formularios.
 *
 * Estas funciones trabajan con el DOM:
 *   - Escriben mensajes de error en elementos #error-{campo}
 *   - Agregan/quitan clases CSS de error en los inputs
 */

// ============================================================
// mostrarError(idCampo, mensaje)
// Muestra un mensaje de error debajo del campo indicado.
//
// Espera en el HTML:
//   <input id="titulo" name="titulo" class="form-input">
//   <span id="error-titulo" class="form-error"></span>
//
// Agrega clase .form-input--error al input → aplica borde rojo vía CSS.
// ============================================================
function mostrarError(idCampo, mensaje) {
    const errorEl = document.getElementById('error-' + idCampo);
    if (errorEl) {
        errorEl.textContent = mensaje;
    }
    // Buscar el campo y agregar clase de error visual
    const campo = document.getElementById(idCampo);
    if (campo) {
        // Detectar el tipo de elemento para aplicar la clase correcta
        if (campo.tagName === 'SELECT') {
            campo.classList.add('form-select--error');
        } else if (campo.tagName === 'TEXTAREA') {
            campo.classList.add('form-textarea--error');
        } else {
            campo.classList.add('form-input--error');
        }
        // Marcar como inválido para accesibilidad (lectores de pantalla)
        campo.setAttribute('aria-invalid', 'true');
    }
}

// ============================================================
// limpiarError(idCampo)
// Limpia el mensaje de error y quita la clase visual de error.
// Llamar cuando el usuario corrige un campo (evento 'input' o 'change').
// ============================================================
function limpiarError(idCampo) {
    const errorEl = document.getElementById('error-' + idCampo);
    if (errorEl) {
        errorEl.textContent = '';
    }
    const campo = document.getElementById(idCampo);
    if (campo) {
        campo.classList.remove('form-input--error', 'form-select--error', 'form-textarea--error');
        campo.removeAttribute('aria-invalid');
    }
}

// ============================================================
// limpiarTodosLosErrores(form)
// Limpia todos los errores del formulario de una vez.
// Llamar al inicio del event listener 'submit' antes de revalidar.
// ============================================================
function limpiarTodosLosErrores(form) {
    // Limpiar todos los mensajes de error
    form.querySelectorAll('.form-error').forEach(el => {
        el.textContent = '';
    });
    // Quitar todas las clases de error de inputs, selects y textareas
    form.querySelectorAll('.form-input--error, .form-select--error, .form-textarea--error')
        .forEach(el => {
            el.classList.remove('form-input--error', 'form-select--error', 'form-textarea--error');
            el.removeAttribute('aria-invalid');
        });
}

// ============================================================
// validarRequerido(campo)
// Verifica que el campo no esté vacío.
// trim() considera ' ' (solo espacios) como vacío.
// Retorna: true si tiene valor, false si está vacío.
// ============================================================
function validarRequerido(campo) {
    return campo.value.trim().length > 0;
}

// ============================================================
// validarFormatoEmail(valor)
// Verifica estructura básica de email: usuario@dominio.extension
//
// La regex /^[^\s@]+@[^\s@]+\.[^\s@]+$/ significa:
//   ^          inicio del string
//   [^\s@]+    uno o más caracteres que NO sean espacio ni @
//   @          el símbolo arroba
//   [^\s@]+    uno o más caracteres que NO sean espacio ni @
//   \.         un punto literal (el \ escapa el punto)
//   [^\s@]+    uno o más caracteres finales
//   $          fin del string
//
// Retorna: true si es un email con formato válido.
// ============================================================
function validarFormatoEmail(valor) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor.trim());
}

// ============================================================
// validarLongitudMinima(campo, min)
// Verifica que el campo tenga al menos 'min' caracteres.
// trim() para no contar espacios al inicio/final.
// Retorna: true si cumple la longitud mínima.
// ============================================================
function validarLongitudMinima(campo, min) {
    return campo.value.trim().length >= min;
}

// ============================================================
// validarLongitudMaxima(campo, max)
// Verifica que el campo no supere 'max' caracteres.
// Retorna: true si no supera el máximo.
// ============================================================
function validarLongitudMaxima(campo, max) {
    return campo.value.trim().length <= max;
}

// ============================================================
// validarPatron(campo, regex)
// Verifica que el valor del campo coincida con la expresión regular.
//
// Ejemplos de uso:
//   validarPatron(nombre, /^[a-záéíóúüñ\s]+$/i)  → solo letras españolas
//   validarPatron(codigo, /^\d{5}$/)              → exactamente 5 dígitos
//
// Retorna: true si el patrón coincide.
// ============================================================
function validarPatron(campo, regex) {
    return regex.test(campo.value.trim());
}

// ============================================================
// validarPasswordSegura(campo)
// Verifica que la contraseña cumpla los requisitos de seguridad:
//   - Mínimo 8 caracteres
//   - Al menos una letra mayúscula [A-Z]
//   - Al menos un número [0-9]
//
// Por qué estos requisitos:
//   - 8+ chars: aumenta exponencialmente el tiempo de fuerza bruta
//   - Mayúscula: obliga a mezclar tipos de caracteres
//   - Número: aumenta el espacio de caracteres posibles
//
// Retorna: objeto { esValida: boolean, mensaje: string }
// ============================================================
function validarPasswordSegura(campo) {
    const val = campo.value;

    if (val.length < 8) {
        return { esValida: false, mensaje: 'La contraseña debe tener al menos 8 caracteres.' };
    }
    if (!/[A-Z]/.test(val)) {
        return { esValida: false, mensaje: 'La contraseña debe tener al menos una letra mayúscula.' };
    }
    if (!/[0-9]/.test(val)) {
        return { esValida: false, mensaje: 'La contraseña debe tener al menos un número.' };
    }
    return { esValida: true, mensaje: '' };
}
