# SoftGroup Ltda. — Módulo de Gestión de Solicitudes Internas

> Trabajo con fines educativos | Docente: **Sabina Romero**

Sistema web para digitalizar el flujo completo de solicitudes internas de la empresa, reemplazando el uso de correos electrónicos y planillas Excel.

---

## Tecnologías utilizadas

| Tecnología | Versión | Uso |
|---|---|---|
| PHP | 8.2 | Lógica del servidor, patrón MVC |
| MySQL / MariaDB | 8.0+ | Base de datos relacional |
| PDO | — | Capa de abstracción de BD, previene SQL Injection |
| JavaScript | ES6 | Validaciones en cliente, UX interactiva |
| HTML5 | — | Estructura de formularios y vistas |
| CSS3 | — | Diseño completo con Custom Properties |
| XAMPP | 8.2.x | Entorno de desarrollo local (Apache + MySQL) |

---

## Requisitos previos

- [XAMPP 8.2](https://www.apachefriends.org) instalado en `C:\xampp`
- Apache y MySQL corriendo en XAMPP Control Panel
- Navegador moderno (Chrome, Firefox, Edge)

---

## Instalación paso a paso

### 1. Clonar / copiar el proyecto

Copiar la carpeta del proyecto en:

```
C:\xampp\htdocs\softgroup\
```

La estructura debe quedar así:

```
C:\xampp\htdocs\softgroup\
├── config\
├── controllers\
├── models\
├── views\
├── assets\
├── database\
└── index.php
```

### 2. Crear la base de datos

1. Abrir **phpMyAdmin**: `http://localhost/phpmyadmin`
2. Clic en la pestaña **SQL**
3. Pegar el contenido completo de `database/softgroup.sql`
4. Clic en **Continuar**

Se crearán las tablas: `roles`, `estados`, `tipos_solicitud`, `usuarios`, `solicitudes`, `historial_cambios`.

### 3. Crear el usuario administrador

Abrir en el navegador:

```
http://localhost/softgroup/database/seed.php
```

Debe mostrar: `✅ Usuario administrador creado exitosamente.`

> ⚠️ **Seguridad:** eliminar o mover `seed.php` antes de subir a producción.

### 4. Ingresar al sistema

```
http://localhost/softgroup/
```

Credenciales iniciales:

| Campo | Valor |
|---|---|
| Email | `admin@softgroup.cl` |
| Contraseña | `Admin123!` |
| Rol | Jefe (acceso completo) |

---

## Estructura de carpetas

```
softgroup/
│
├── index.php                        ← Punto de entrada, redirección inteligente
│
├── config/
│   ├── database.php                 ← Conexión PDO centralizada
│   └── session.php                  ← Guards de autenticación y roles
│
├── models/
│   ├── Usuario.php                  ← CRUD de usuarios + bcrypt
│   ├── Solicitud.php                ← Solicitudes con transacciones + historial
│   └── Estado.php                   ← Catálogos: estados, roles, tipos
│
├── controllers/
│   ├── AuthController.php           ← Login seguro / Logout
│   ├── SolicitudController.php      ← Crear solicitud / Actualizar estado
│   └── UsuarioController.php        ← Crear usuario / Toggle activo
│
├── views/
│   ├── partials/
│   │   ├── header.php               ← Layout: head + sidebar + topbar + flash
│   │   ├── navbar.php               ← Menú lateral dinámico por rol
│   │   └── footer.php               ← Cierre HTML + scripts JS + footer educativo
│   ├── auth/
│   │   └── login.php                ← Formulario de inicio de sesión
│   ├── solicitudes/
│   │   ├── crear.php                ← Nueva solicitud con doble validación
│   │   ├── listar.php               ← Historial con filtros por estado/prioridad/tipo
│   │   └── detalle.php              ← Detalle + timeline + cambio de estado
│   └── usuarios/
│       └── gestionar.php            ← Panel del Jefe: crear y activar/desactivar usuarios
│
├── assets/
│   ├── css/style.css                ← Diseño completo con variables CSS
│   └── js/
│       ├── main.js                  ← Sidebar responsive + auto-dismiss flash
│       └── validaciones.js          ← Funciones de validación reutilizables
│
└── database/
    ├── softgroup.sql                ← Esquema completo + datos semilla
    └── seed.php                     ← Crea el usuario administrador inicial
```

---

## Arquitectura MVC

```
Navegador (HTTP Request)
    │
    ├─ GET  views/auth/login.php              → Muestra formulario
    ├─ POST controllers/AuthController.php    → Procesa login, crea sesión
    │
    ├─ GET  views/solicitudes/listar.php      → Lista solicitudes según rol
    ├─ GET  views/solicitudes/crear.php       → Formulario nueva solicitud
    ├─ POST controllers/SolicitudController.php?action=crear
    ├─ GET  views/solicitudes/detalle.php?id=N
    ├─ POST controllers/SolicitudController.php?action=actualizar_estado
    │
    └─ GET  views/usuarios/gestionar.php      → Solo Jefe
       POST controllers/UsuarioController.php?action=crear
       POST controllers/UsuarioController.php?action=toggle_activo

Controlador
    └─ new Modelo($pdo) → Modelo → PDO → MySQL (softgroup_db)

Cada vista protegida:
    header.php → session.php + database.php → guard → modelo(s) → HTML
    footer.php → main.js + validaciones.js
```

| Capa | Carpeta | Regla |
|---|---|---|
| **Model** | `/models/` | Solo SQL. Nunca imprime ni redirige. |
| **View** | `/views/` | Solo HTML. Nunca ejecuta SQL ni lógica de negocio. |
| **Controller** | `/controllers/` | Valida, llama al modelo y redirige. Sin SQL directo. |
| **Config** | `/config/` | Conexión y sesión. Reutilizadas por los tres niveles. |

---

## Roles y permisos

| Función | Empleado | Técnico | Jefe |
|---|:---:|:---:|:---:|
| Ver sus solicitudes | ✅ | ✅ | ✅ |
| Ver todas las solicitudes | — | ✅ | ✅ |
| Crear solicitud | ✅ | ✅ | ✅ |
| Cambiar estado de solicitud | — | ✅ | ✅ |
| Filtrar solicitudes | — | ✅ | ✅ |
| Gestionar usuarios | — | — | ✅ |
| Activar/desactivar usuarios | — | — | ✅ |

---

## Modelo de base de datos

```
roles ──────────────────────────┐
                                ↓
tipos_solicitud → solicitudes ← estados
                       ↑
usuarios ──────────────┤
    ↑                  ↓
    └──────── historial_cambios
```

| Tabla | Descripción |
|---|---|
| `roles` | Empleado, Técnico, Jefe |
| `estados` | Pendiente, En Proceso, Resuelto, Cerrado, Cancelado |
| `tipos_solicitud` | Mantención, Recursos, Soporte Técnico, Otro |
| `usuarios` | Cuentas con bcrypt y borrado lógico (`activo`) |
| `solicitudes` | Tabla central del sistema |
| `historial_cambios` | Log inmutable de auditoría (INSERT only) |

---

## Seguridad implementada

| Técnica | Descripción |
|---|---|
| **PDO Prepared Statements** | Previene SQL Injection en todas las consultas |
| **bcrypt** | Contraseñas hasheadas con `password_hash()` |
| **session_regenerate_id()** | Previene Session Fixation al hacer login |
| **Mensaje genérico de error** | No revela si el email existe o no |
| **usleep() aleatorio** | Previene timing attacks en el login |
| **Guards por rol** | `requerirLogin()` y `requerirRol()` en cada vista |
| **Doble validación** | JS en cliente + PHP en servidor |
| **POST para acciones** | Evita CSRF en operaciones que modifican datos |
| **htmlspecialchars()** | Previene XSS en todas las salidas HTML |
| **cookie_httponly** | JavaScript no puede leer la cookie de sesión |
| **Borrado lógico** | Los usuarios no se eliminan, solo se desactivan |

---

## Checklist de puesta en marcha

- [ ] XAMPP → Apache y MySQL en **Start**
- [ ] Crear carpeta `C:\xampp\htdocs\softgroup\` y copiar el proyecto
- [ ] phpMyAdmin → ejecutar `database/softgroup.sql`
- [ ] Abrir `http://localhost/softgroup/database/seed.php`
- [ ] Login con `admin@softgroup.cl` / `Admin123!`
- [ ] Crear una solicitud de prueba
- [ ] Cambiar su estado y verificar el historial
- [ ] Crear un usuario con rol Empleado
- [ ] Deshabilitar ese usuario y verificar que no puede hacer login

---

## Información académica

| | |
|---|---|
| **Institución** | SoftGroup Ltda. |
| **Módulo** | Gestión de Solicitudes Internas |
| **Propósito** | Trabajo con fines educativos |
| **Docente** | Sabina Romero |
| **Tecnología** | PHP 8.2 + MySQL + MVC + PDO |
