# City Farmac

Proyecto universitario de la materia **Producción Web**, carrera **Análisis de Sistemas**.  
Instancia 1 (template) + Instancia 2 (base de datos y ABM del catálogo) + Instancia 3 en desarrollo (base de usuarios/perfiles/permisos).

## Objetivo

Sitio web y panel administrativo de una cadena de farmacias y perfumerías. El sitio público muestra el catálogo y permite navegar/filtrar/ordenar; el panel permite administrar **categorías, subcategorías, marcas, productos** y **moderar comentarios**. El panel queda accesible sin autenticación en esta instancia.

## Tecnologías

- **PHP 8+** (PHP puro, sin Laravel ni frameworks).
- **HTML5**, **CSS3**, **JavaScript puro** (`assets/js/productos.js`).
- **PDO** con **consultas preparadas** (`PDO::ATTR_EMULATE_PREPARES=false`).
- **MySQL 8.4 / MariaDB 10.4** (`InnoDB`, `utf8mb4`).
- Sin Composer ni dependencias externas.

### Versiones de referencia

Desarrollado inicialmente con **PHP 8.2** + **MariaDB 10.4**. Posteriormente **verificado con PHP 8.3.30, MySQL 8.4.3, Apache 2.4.66** en **Laragon** (Windows). Compatible también con **XAMPP** (Apache + MySQL/MariaDB + phpMyAdmin).

## Requisitos

- **PHP 8.2+ / 8.3** (CLI + web).
- **Extensiones PHP:** `PDO`, `pdo_mysql`, `mbstring`, `fileinfo`. (`mysqlnd`.)
- **MySQL 8.x o MariaDB 10.4+**.
- **Apache 2.4** con **`mod_rewrite`**. (En Laragon/XAMPP `mod_rewrite` suele estar activo por defecto.)
- **Laragon** o **XAMPP**.

## Instalación

### 1. Clonar
```bash
git clone <URL-del-repositorio>
cd <carpeta-del-proyecto>
```
**Cualquier nombre de carpeta funciona.** La ruta base se calcula sola (`$base_url`), no se hardcodea.

### 2. Ubicar el proyecto
- **Laragon:** copiar/clonar en `C:\laragon\www\<carpeta>`. Iniciar **Apache + MySQL**. Acceder `http://localhost/<carpeta>/`.
- **XAMPP:** copiar en `C:\xampp\htdocs\<carpeta>`. Iniciar Apache + MySQL. Acceder `http://localhost/<carpeta>/`.
- **Virtual host Laragon:** `DOCUMENT_ROOT` = carpeta del proyecto → `$base_url=''`. `http://<nombre>.test/`.
- **Raíz del servidor:** `DOCUMENT_ROOT` = proyecto → `http://localhost/`.

### 3. Apache + `mod_rewrite`
- Activar `LoadModule rewrite_module modules/mod_rewrite.so`. `AllowOverride All`.
- El `.htaccess` de la raíz reescribe rutas inexistentes a `404.php` (sin nombre de carpeta fijo).
- `assets/img/.htaccess` **deshabilita la ejecución de scripts** en el directorio de imágenes.

### 4. Base de datos
1. Crear/levantar MySQL/MariaDB.
2. **Crear la base con el nombre que se desee** y **seleccionarla** (phpMyAdmin: menú izquierdo; o `CREATE DATABASE <nombre> CHARACTER SET utf8mb4`). Los scripts **no** contienen `CREATE DATABASE` ni `USE`: funcionan con cualquier nombre de base sin editarlos.
3. **Crear las tablas** ejecutando **`sql/esquema.sql`** sobre la base ya seleccionada.
   - phpMyAdmin: seleccionar la base → **Import** → `sql/esquema.sql` (SQL, `utf8mb4`).
   - CLI: `mysql -u root <nombre_de_la_base> < sql/esquema.sql`.
4. **Cargar datos de prueba** ejecutando **`sql/seed.sql`** **una sola vez sobre tablas vacías**, también con la base seleccionada.
   - phpMyAdmin: con la base seleccionada → **Import** → `sql/seed.sql`.
   - CLI: `mysql -u root <nombre_de_la_base> < sql/seed.sql`.
   - No incluye `DROP`/`DELETE`/`TRUNCATE`.
4. **Seeds mínimos:** 3+ categorías principales + 2 subcategorías cada una, 5+ marcas, 20+ productos (destacados/no, activos/no), 30 comentarios (aprobados + pendientes); incluye inactivos para reglas de visibilidad. Imágenes seed versionadas en `assets/img`. Instancia 3: 6 secciones, perfiles Administrador/Moderador, 7 permisos y 2 usuarios de prueba (ver «Usuarios de prueba» abajo).
   - **Base ya existente (Instancia 2):** en lugar de recrearla, importar **`sql/migracion-instancia3.sql`** sobre la base seleccionada. Es idempotente: las tablas/datos existentes no se modifican y los datos iniciales no sobrescriben cambios posteriores (ver el encabezado de ese script).

### 5. Configuración del entorno y conexión PDO
Las credenciales **ya no están en el código**: `config/database.php` las obtiene de **`config/entorno.php`**, con esta prioridad: **1)** variables de entorno del sistema/servidor, **2)** archivo local **`config/local.php`** (ignorado por Git), **3)** valores por defecto de Laragon/XAMPP.

1. **En Laragon (forma simple):** copiar el ejemplo versionado y dejar los valores locales:
   ```bash
   copy config\local.php.example config\local.php
   ```
   `config/local.php` trae por defecto `localhost:3306`, base `city_farmac`, usuario `root` y contraseña **vacía** (válida en Laragon/XAMPP local). Si la base se llama distinto, cambiar solo **`DB_NAME`** ahí.
2. **Con variables de entorno** (servidor real o `SetEnv` de Apache): definir `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_ENV` y `APP_TIMEZONE`. Tienen prioridad sobre `config/local.php`. Una contraseña vacía definida a propósito (`DB_PASSWORD=`) se respeta: vacío ≠ inexistente.
3. ⚠️ **Nunca versionar credenciales reales:** `config/local.php` está en `.gitignore`; los errores de conexión muestran un mensaje genérico, sin credenciales ni detalles técnicos.

```php
// config/database.php (resumen)
new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false,
]);
```
**`PDOException` + `RuntimeException`.** Sin secretos en vistas. No se modifica `config/config.php` (la ruta base sigue calculándose sola). Zona horaria de la aplicación: `APP_TIMEZONE` (por defecto `America/Argentina/Buenos_Aires`). El futuro servicio de correo leerá `MAIL_MODE`/`MAIL_FROM` (ver ejemplo; todavía no se consume).

### 6. Ruta base
`config/config.php` calcula **`$base_url`** dinámicamente (`__DIR__`,`realpath`,`DOCUMENT_ROOT`, separadores `\`/`/`, barra final, case, pertenencia; sin nombre fijo). Enlaces CSS/JS/imágenes con `$base_url`.

## Acceso

- **Sitio público:** `http://localhost/<carpeta>/index.php`
- **Panel:** `http://localhost/<carpeta>/admin/index.php`
- **Login y registro funcionales:** `admin/login.php`, `admin/registro.php` (POST + CSRF + `password_verify`/`password_hash`, sesión con id regenerado). El panel está **protegido por perfiles** (`nucleo/Auth.php`): sin sesión → login; sin permiso por sección → **403**. El registro crea usuarios **sin perfil** (un administrador debe asignarlo después). **Logout:** botón en el menú (solo POST + CSRF). Los ABM de usuarios/perfiles se implementan en la tarea siguiente (sus pantallas son maqueta protegida).

### Usuarios de prueba (Instancia 3, solo desarrollo/evaluación)

> Credenciales **exclusivamente de demostración** para desarrollo y evaluación. En la base se guardan como hash bcrypt (`password_hash`/`PASSWORD_DEFAULT`), nunca en texto plano. Cambiarlas/eliminarlas fuera de demo.

| Email | Clave demo | Perfil | Secciones |
|---|---|---|---|
| `admin@cityfarmac.test` | `AdminDemo2026!` | Administrador | productos, categorias, marcas, comentarios, usuarios, perfiles |
| `moderador@cityfarmac.test` | `Moderador2026!` | Moderador | comentarios (solo) |

### Correo, comentarios públicos y contacto (Instancia 3)

- **Servicio de correo (`servicios/CorreoServicio.php`):** en desarrollo/evaluación funciona en **modo log** (configurable con `MAIL_MODE`): cada correo queda registrado en **`logs/correos.log`** (ignorado por Git y bloqueado por HTTP con `logs/.htaccess`), con fecha/hora (zona `America/Argentina/Buenos_Aires`), destinatario, remitente, asunto y cuerpo. Para **comprobar los correos**, abrir ese archivo tras enviar un formulario. No se envía correo real a nadie en modo log; el modo `mail` usa la función `mail()` de PHP.
- **Áreas de contacto:** la correspondencia área → destinatario vive en **`config/correo.php`** (`ventas@`, `administracion@`, `reclamos@cityfarmac.test`). El formulario envía la clave del área y el servidor resuelve el destinatario desde esa configuración; nunca desde el POST.
- **Comentarios públicos:** quedan **pendientes de moderación** (no se publican ni cuentan en el ranking hasta aprobarlos desde el panel). **Límite: 1 comentario por IP por día calendario** (global a todo el sitio, zona `America/Argentina/Buenos_Aires`, IP tomada de `REMOTE_ADDR`, controlado en transacción serializable por `servicios/ComentarioServicio.php`). Al guardar se registra un correo de aviso al autor indicando que será revisado.

## Arquitectura por capas

Cada URL pública o administrativa es un **entrypoint fino** (mismas URLs de siempre: `index.php`, `productos.php`, `admin/productos.php`, …) que carga su controlador y delega. El flujo de una petición es:

```text
Entrypoint -> [Admin: Auth guard] -> Controlador -> Validador / Servicio -> Modelo (PDO) -> Vista
```

| Capa | Responsabilidad | Ejemplos |
|---|---|---|
| **Entrypoints** | Solo cargar el controlador y delegar. Sin lógica ni HTML. | `index.php`, `admin/productos.php` |
| **Controladores** (`controladores/`) | Leer la petición, CSRF, coordinar validadores/modelos/servicios, flashes, redirects PRG y códigos HTTP. Sin SQL. | `CatalogoControlador`, `ProductoControlador`, `AuthControlador` |
| **Modelos** (`modelos/`) | Todo el SQL con PDO y consultas preparadas. Sin HTML ni `$_POST`. | `Producto`, `Usuario`, `Perfil`, `Seccion` |
| **Validadores** (`validacion/`) | Reglas de entrada reutilizables y acumulación de errores por campo. | `Validador`, `ProductoValidador`, `UsuarioValidador` |
| **Servicios** (`servicios/`) | Reglas de negocio transversales. | `CatalogoServicio` (filtros/órdenes/menú), `ComentarioServicio` (límite diario), `CorreoServicio` (log), `ImagenServicio` |
| **Núcleo** (`nucleo/`) | Sesión/flash, CSRF, autenticación/autorización y autoprotección administrativa. | `Sesion`, `Csrf`, `Auth`, `GestionAdministracion` |
| **Vistas** (`vistas/`) | Solo presentación y escape de datos. Sin SQL, POST ni reglas. | `vistas/publico/*`, `vistas/admin/*` |
| **Configuración** (`config/`) | Entorno (env > `local.php` > defecto), PDO, correo y zona horaria. | `entorno.php`, `database.php`, `correo.php` |

**Ejemplo — alta de producto:** `admin/productos.php` → guard `Auth::requerirSeccion('productos')` → `ProductoControlador` (CSRF) → `ProductoValidador` + `ImagenServicio::validarImagen` (sin mover el archivo) → si no hay errores, `ImagenServicio::guardarImagenValidada` + `Producto::crear` → PRG con flash; la vista solo dibuja el formulario con lo ingresado.

**Ejemplo — autenticación:** `admin/login.php` → `AuthControlador` → `LoginValidador` + `Auth::intentarLogin` (`password_verify`, regenera sesión y CSRF) → `Usuario/Seccion` → dashboard; cada página del panel revalida usuario/perfil/permisos frescos de la BD en `Auth`.

**Ejemplo — comentario público:** `producto.php` → `DetalleControlador` (404 si no visible) → `ComentarioValidador` → `ComentarioServicio` (transacción serializable: 1 por IP por día) → `Comentario::crearPendiente` → aviso por `CorreoServicio` → PRG.

## Estructura de carpetas

```
.
├── .htaccess                 # mod_rewrite -> 404.php; sin nombre de carpeta
├── README.md
├── AGENTS.md
├── .gitignore
├── index.php                 # home dinámico (MariaDB)
├── productos.php             # catálogo dinámico (filtros + 4 órdenes + visibilidad)
├── producto.php              # detalle dinámico + comentarios aprobados + 404/500
├── contacto.php              # formulario (no envía; fuera de alcance)
├── 404.php                   # página no encontrada (HTTP 404)
├── alert.php                 # componente éxito/error reutilizable
├── config/
│   ├── config.php            # $base_url dinámico
│   ├── entorno.php           # configValor(): env > config/local.php > defecto (+ timezone)
│   ├── local.php.example     # ejemplo versionado (copiar a local.php, ignorado por Git)
│   └── database.php          # conexión PDO única (database()) desde entorno.php
├── nucleo/
│   ├── Sesion.php            # sesión + flash PRG centralizados
│   ├── Csrf.php              # token CSRF (random_bytes + hash_equals)
│   ├── Auth.php              # login/guards por sección (BD fresca en cada petición)
│   └── GestionAdministracion.php # autoprotección + anti-escalada + transacción con capacidad admin
├── validacion/
│   ├── Validador.php         # reglas básicas reutilizables
│   └── ProductoValidador.php # validación de productos: acumula todos los errores
├── sql/
│   ├── esquema.sql           # estructura completa 8 tablas (MySQL 8.4 / MariaDB 10.4)
│   ├── seed.sql              # datos de prueba (incl. usuarios Instancia 3)
│   └── migracion-instancia3.sql # actualización incremental desde Instancia 2 (idempotente)
├── docs/
│   ├── parcial-1.pdf  parcial-2.pdf
│   ├── DER.md                # DER (Mermaid) + diccionario de datos
│   └── DER.svg               # DER en imagen
├── modelos/                  # acceso a datos, una clase por entidad (PDO preparado; sin SQL en vistas)
│   ├── Categoria.php  Marca.php  Producto.php  Comentario.php
│   └── Usuario.php  Perfil.php  Seccion.php   # Instancia 3 (hash solo interno)
├── controladores/
│   ├── AuthControlador.php   # login/registro/logout (capas: ruta -> controlador -> modelo/validador -> vista)
│   ├── UsuarioControlador.php # ABM usuarios (transaccional, autoprotección)
│   └── PerfilControlador.php  # ABM perfiles y permisos perfil_seccion (transaccional)
├── vistas/admin/             # login.php registro.php 403.php usuarios.php perfiles.php (solo presentación)

├── inc/
│   ├── header.php  footer.php # header con menú dinámico (<details>/<summary>); footer
│   ├── producto-card.php      # tarjeta reutilizable
│   └── imagenes.php           # subida/validación imagen reutilizable
├── admin/                     # panel (sin auth; layout admin/inc/*)
│   ├── inc/ header.php sidebar.php footer.php head.php
│   ├── index.php login.php registro.php usuarios.php perfiles.php    # maquetado (instancia 3 autenticación/permisos)
│   ├── categorias.php marcas.php productos.php comentarios.php       # ABM + moderación
├── assets/
│   ├── css/styles.css        # diseño + responsive
│   ├── js/productos.js       # vista previa imagen (JS puro; solo admin/productos.php)
│   └── img/                  # imágenes; .htaccess no-exec; + seed + subidas
```

## Funcionalidades públicas

- Layout público header/footer reutilizable.
- **Menú dinámico** categorías/subcategorías activas `<details>/<summary>`.
- **Home:** hasta **6** productos visibles al azar entre **10 mejor ranqueados o destacados**.
- **Catálogo:** tarjetas reutilizables; **filtros** categoría principal (incl. subs) + subcategoría + marca; **4 órdenes** (Destacados, Ranqueados mayor a menor, A-Z, Z-A); **destacados primero**; filtros/orden conservados; vacío; error 500.
- **Detalle:** datos + `modelo` + marca + categoría/subcategoría + precio + **ranking promedio** (solo aprobados; 0 sin) + **# aprobados** + **comentarios aprobados** (fecha desc); **no IP/email público**; **404** si inexistente/no visible; **500** si error BD; no public submission.
- Contacto; 404; responsive.

## Funcionalidades administrativas

- Layout admin + menú lateral + `alert.php`.
- **Categorías/subcategorías:** listado principales + subs misma vista; alta padre opcional; modificar; activar/inactivar; validaciones.
- **Marcas:** listado; alta; modificar; activar/inactivar; nombre único.
- **Productos:** listado (incl inactivos; JOIN); filtros cat+sub; alta/modificar; **imagen** + **vista previa dinámica**; activar/inactivar; acceso a comentarios; validaciones servidor.
- **Comentarios:** moderación listado; filtro producto + estado; aprobar/desaprobar; **no editar/borrar**.
- `usuarios`, `perfiles`: **ABM funcionales** (Tarea 42): alta/modificación/activación, asignación de perfil, permisos por sección transaccionales, autoprotección (no inactivarte a vos ni a tu perfil, último administrador) y anti-escalada (nadie otorga permisos que no tiene). `login`/`registro`: funcionales (Tarea 41).

## Validaciones y seguridad

- **Consultas preparadas**; **no SQL en vistas**; **no concatenar valores**; `PDO::ATTR_EMULATE_PREPARES=false`.
- **`FILTER_VALIDATE_INT`**; ids estrictos; arrays rechazados; **estados 0/1**; `FILTER_VALIDATE_FLOAT`; **precio `DECIMAL(10,2)`>0**; **sin notación científica**; **máx 2 decimales**.
- **No-repetido**; `UNIQUE`; `CHECK`; `RESTRICT`.
- **`htmlspecialchars(ENT_QUOTES,'UTF-8')`.**
- **CSRF** `bin2hex(random_bytes(32))`+`hash_equals`. **POST escritura.** **PRG+flash.**
- **`PDOException`/`RuntimeException`.** **sin info técnica/credenciales.** **`http_response_code(404/500)`.**
- **Imagen:** `multipart/form-data`; `$_FILES`; `UPLOAD_ERR_*`; `is_uploaded_file`; **`finfo` MIME real**; `getimagesize`; **JPEG/PNG/WebP**; **2 MB**; `move_uploaded_file`; **nombre `bin2hex(random_bytes(16))` seguro**; solo nombre en BD; **`@unlink` solo archivo nuevo**; **no borrar originales/viejas**; `assets/img/.htaccess`.
- **No `DELETE`; bajas lógicas `activo`/`aprobado`.**

### Imágenes
**Formatos:** `image/jpeg`, `image/png`, `image/webp`. **Límite 2 MB.** **Seed** versionada + subidas en `assets/img`.

### Alcance fuera de la segunda entrega
**No se implementa:** autenticación real / login funcional, **registro de usuarios, gestión efectiva de usuarios y permisos**, **envío de correos / envío del formulario de contacto**, **publicación pública de comentarios / envío público**, ranking por columna. (`admin/usuarios`,`perfiles`,`login`,`registro` = maquetado; `contacto`/comentario público no persisten.)

## DER
**`docs/DER.md`** (Mermaid + diccionario de datos) + **`docs/DER.svg`**. 8 tablas (4 de catálogo + `perfiles`, `secciones`, `perfil_seccion`, `usuarios`); `categorias` autorrelación; permisos N:M por PK compuesta; `usuarios.perfil_id` NULL = sin perfil; `password` = hash bcrypt; FK; bajas lógicas; `ranking` no columna. Compatible **MySQL 8.4 / MariaDB 10.4**.

## Git
Conventional Commits en español. Rama `developer`. `docs/`, `AGENTS.md`. (Imágenes subidas/untracked no se eliminan sin autorización; ver `.gitignore`.)

## Datos estáticos
**`data/data.php` eliminado** (instancia-1). El sitio lee de **MariaDB**.
