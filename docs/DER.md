# DER — City Farmac (base de datos del proyecto)

> Diagrama Entidad-Relación de las **Instancias 2 y 3** (8 tablas). Motor **MySQL 8.4 / MariaDB 10.4**, `InnoDB`, `utf8mb4`.
> La Instancia 3 agrega `perfiles`, `secciones`, `perfil_seccion` y `usuarios` (scripts: `sql/esquema.sql`, `sql/seed.sql`, `sql/migracion-instancia3.sql`).
> Consignas: `docs/parcial-1.pdf`, `docs/parcial-2.pdf` e Instancia 3. Versión en imagen: [`docs/DER.svg`](DER.svg).

## Diagrama (Mermaid)

```mermaid
erDiagram
    CATEGORIAS o|--o{ CATEGORIAS : "cero o un padre / cero o muchas subcategorias"
    CATEGORIAS ||--o{ PRODUCTOS : "clasifica"
    MARCAS ||--o{ PRODUCTOS : "fabrica"
    PRODUCTOS ||--o{ COMENTARIOS : "recibe"
    PERFILES ||--o{ PERFIL_SECCION : "tiene permisos en"
    SECCIONES ||--o{ PERFIL_SECCION : "es permitida a"
    PERFILES ||--o{ USUARIOS : "asignado a (opcional)"

    CATEGORIAS {
        int id PK
        varchar nombre
        int categoria_padre_id FK "NULL = categoria principal"
        tinyint activo "1=activo, 0=inactivo"
    }
    MARCAS {
        int id PK
        varchar nombre
        tinyint activo "1=activo, 0=inactivo"
    }
    PRODUCTOS {
        int id PK
        varchar nombre
        text descripcion
        varchar modelo
        decimal precio "DECIMAL(10,2)"
        varchar imagen
        tinyint destacado "1=destacado, 0=no"
        tinyint activo "1=activo, 0=inactivo"
        int categoria_id FK
        int marca_id FK
    }
    COMENTARIOS {
        int id PK
        int producto_id FK
        varchar email
        text comentario
        tinyint ranking "CHECK 1..5"
        varchar ip
        tinyint aprobado "1=aprobado, 0=pendiente"
        datetime fecha_creacion "DEFAULT CURRENT_TIMESTAMP"
    }
    PERFILES {
        int id PK
        varchar nombre UK
        tinyint activo "1=activo, 0=inactivo"
    }
    SECCIONES {
        int id PK
        varchar nombre
        varchar clave UK "productos, categorias, marcas, comentarios, usuarios, perfiles"
    }
    PERFIL_SECCION {
        int perfil_id PK "FK a perfiles"
        int seccion_id PK "FK a secciones"
    }
    USUARIOS {
        int id PK
        varchar nombre
        varchar email UK
        varchar password "hash bcrypt, nunca texto plano"
        int perfil_id FK "NULL = sin perfil asignado"
        tinyint activo "1=activo, 0=inactivo"
    }
```

## Entidades

### `categorias`
Categorías principales y subcategorías **en una sola tabla** (árbol de un nivel), mediante autorrelación.
- **`categoria_padre_id IS NULL`** → categoría principal; **`categoria_padre_id = id_de_padre`** → subcategoría.
- `activo` (baja lógica). Un producto de una subcategoría **solo es visible** si la subcategoría **y su padre** están activos. Una categoría inactiva no aparece en el menú público. El admin sí ve inactivas.
- No se modelan más niveles (no se piden); simple.

### `marcas`
Marca de los productos. `activo` (baja lógica). Un producto **no es visible** si su marca está inactiva. `nombre` único.

### `productos`
Catálogo. `categoria_id` referencia **cualquier** categoría (principal o subcategoría). `marca_id` referencia `marcas`. `precio` **`DECIMAL(10,2)`** (no `FLOAT`). `destacado`. `activo` (baja lógica). `imagen` = nombre/ruta del archivo. **`modelo`.**
**No se almacena ranking promedio**: se calcula `AVG(comentarios.ranking)` **solo con `comentarios.aprobado = 1`** (producto sin comentarios aprobados → ranking 0 / sin dato).

### `comentarios`
Comentario sobre un producto. `ranking` **1 a 5** (`CHECK`). `aprobado` (moderación; baja lógica de visibilidad; solo los aprobados se muestran y cuentan para el ranking promedio). `ip`. `fecha_creacion`. `email`.
**No se borran físicamente**; se aprueba/desaprueba. Índice común `idx_comentarios_ip_fecha (ip, fecha_creacion)` para la futura regla «1 comentario por IP por día» (no es único: no rechaza datos).

### `perfiles` (Instancia 3)
Roles del panel (p. ej. «Administrador», «Moderador»). `nombre` **único**. `activo` (baja lógica). Un perfil inactivo no habilita a sus usuarios (lo validará la autenticación en la tarea siguiente).

### `secciones` (Instancia 3)
Secciones del panel administrable. `clave` es el identificador estable y **único** que usará el control de acceso (valores iniciales exactos: `productos`, `categorias`, `marcas`, `comentarios`, `usuarios`, `perfiles`); `nombre` es solo el texto visible.

### `perfil_seccion` (Instancia 3)
Tabla intermedia **muchos a muchos** perfil ↔ sección: una fila = un permiso. **PK compuesta** `(perfil_id, seccion_id)` → no puede haber permisos duplicados. FK a ambas tablas con `RESTRICT`.

### `usuarios` (Instancia 3)
Cuentas del panel. `email` **único**. `password` guarda siempre un **hash** (`password_hash` / `PASSWORD_DEFAULT`), nunca texto plano. `perfil_id` **NULL = sin perfil asignado** (recién registrado: no accede a ninguna sección hasta que un administrador le asigne uno). `activo` (baja lógica).

## Relaciones y cardinalidades

| Relación | Cardinalidad | FK | Significado |
|---|---|---|---|
| `CATEGORIAS` → `CATEGORIAS` (autorrelación `categoria_padre_id`) | **0..1 padre : 0..n subcategorías** | `categoria_padre_id → categorias.id`, **NULL permitido** | Una categoría tiene **cero o un padre** y **cero o muchas subcategorías**; una principal no tiene padre; una subcategoría pertenece a 1 padre. |
| `CATEGORIAS` → `PRODUCTOS` (`productos.categoria_id`) | **1 : 0..n** | `categoria_id → categorias.id`, **NOT NULL** | Una categoría clasifica 0..n productos; un producto tiene exactamente 1 categoría. |
| `MARCAS` → `PRODUCTOS` (`productos.marca_id`) | **1 : 0..n** | `marca_id → marcas.id`, **NOT NULL** | Una marca fabrica 0..n productos; un producto tiene exactamente 1 marca. |
| `PRODUCTOS` → `COMENTARIOS` (`comentarios.producto_id`) | **1 : 0..n** | `producto_id → productos.id`, **NOT NULL** | Un producto tiene 0..n comentarios; un comentario es de 1 producto. |
| `PERFILES` ↔ `SECCIONES` (`perfil_seccion`) | **0..n : 0..n** vía tabla intermedia | PK `(perfil_id, seccion_id)`; FK a ambas, **NOT NULL** | Un perfil tiene 0..n secciones permitidas; una sección pertenece a 0..n perfiles. Cada fila es un permiso; no hay pares duplicados. |
| `PERFILES` → `USUARIOS` (`usuarios.perfil_id`) | **1 : 0..n** (opcional del lado usuario) | `perfil_id → perfiles.id`, **NULL permitido** | Un perfil agrupa 0..n usuarios; un usuario tiene **0 o 1** perfil asignado (NULL = recién registrado, sin acceso). |

**No** hay tabla `ranking` (se calcula). Total: **8 tablas** (4 del catálogo + `perfiles`, `secciones`, `perfil_seccion`, `usuarios`). `sql/migracion-instancia3.sql` crea las 4 nuevas y su índice sobre una base de la Instancia 2 sin tocar los datos existentes.

## Restricciones

- **PK:** `id` en 7 tablas (`INT UNSIGNED AUTO_INCREMENT`); `perfil_seccion` con **PK compuesta** `(perfil_id, seccion_id)`.
- **FK:** `categoria_padre_id→categorias(id)`, `categoria_id→categorias(id)`, `marca_id→marcas(id)`, `producto_id→productos(id)`, `perfil_seccion.perfil_id→perfiles(id)`, `perfil_seccion.seccion_id→secciones(id)`, `usuarios.perfil_id→perfiles(id)`. `ON UPDATE RESTRICT ON DELETE RESTRICT` (las bajas son **lógicas**; no se borra físicamente).
- **`NOT NULL`:** ver diccionario. **`NULL` solo** en `categorias.categoria_padre_id`, `productos.modelo` y `usuarios.perfil_id` (usuario sin perfil).
- **`CHECK`** (MySQL 8.x aplica; MariaDB 10.4 aplica; validar en servidor igual): `comentarios.ranking BETWEEN 1 AND 5`, `productos.precio > 0`, `activo IN (0,1)` (categorías, marcas, productos, perfiles, usuarios), `destacado IN (0,1)`, `aprobado IN (0,1)`.
- **`UNIQUE`:** `marcas.nombre`; `categorias(nombre, categoria_padre_id)` (no-repetido dentro del mismo padre; **no** deduplica `categoria_padre_id IS NULL`, ver nota); `perfiles.nombre`; `secciones.clave`; `usuarios.email`.
- **Índice:** `idx_comentarios_ip_fecha (ip, fecha_creacion)` en `comentarios` (común, no único; para la futura regla diaria por IP).
- **No repetido dentro del mismo padre (incl. padre NULL):** ver nota abajo. 
- `activo`/`aprobado`/`destacado` `TINYINT(1)`; **bajas lógicas** (nunca `DELETE` físico). 

## Nota importante: unicidad de categoría dentro del mismo padre

`UNIQUE(nombre, categoria_padre_id)` **no alcanza**: en SQL `NULL` no es igual a `NULL`, así que dos **categorías principales** (`categoria_padre_id IS NULL`) con el mismo `nombre` **no** se bloquean. Para cumplir *“nombre no repetido dentro del mismo padre, **incluyendo** las categorías principales con padre NULL”* hay dos capas:

1. **Validación en servidor (PHP) — recomendada y suficiente para el ABM:** antes de insertar/editar, comprobar con un `SELECT` si ya existe `nombre` (comparación **null-safe**, p. ej. `categoria_padre_id <=> ?` en MariaDB) en el mismo padre, excluyendo el propio `id` al editar; mensaje de error vía `alert.php`. La consigna **exige** esta validación en la app de todos modos.
2. **`UNIQUE(nombre, categoria_padre_id)`** en la tabla: refuerza el no-repetido **donde el padre no es NULL**; **no deduplica `categoria_padre_id IS NULL`** (límite SQL de `NULL`). **No se incorporan columnas generadas ni entidades extra.** La garantía completa (**incluyendo padre NULL**) es la **validación en PHP con consultas preparadas** al implementar el ABM. 

Para `marcas`, `UNIQUE(nombre)` + validación en app. 

## Diccionario de datos

### `categorias`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | — | NOT NULL; **no repetido dentro del mismo padre** (app + UNIQUE); `utf8mb4` | Nombre de la categoría/subcategoría. |
| `categoria_padre_id` | `INT UNSIGNED` | **SÍ** | `NULL` | **FK** → `categorias.id` | `ON DELETE RESTRICT`; **`NULL` = categoría principal**; no auto-padre/ciclos (app) | Autorrelación; `NULL` para principales. |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activa, `0`=inactiva. |

### `marcas`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | — | NOT NULL; **UNIQUE**; `utf8mb4` | Nombre de la marca (único). |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activa, `0`=inactiva. |

### `productos`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(150)` | NO | — | — | NOT NULL | Nombre del producto. |
| `descripcion` | `TEXT` | NO | — | — | NOT NULL | Descripción. |
| `modelo` | `VARCHAR(100)` | **SI** | `NULL` | - | NULL (opcional; parcial-1) | Modelo. |
| `precio` | `DECIMAL(10,2)` | NO | — | — | NOT NULL; `CHECK(precio > 0)`; **no `FLOAT`**; app valida `is_numeric` y `>0` | Precio (dinero). |
| `imagen` | `VARCHAR(255)` | NO | — | — | NOT NULL; app valida formato/peso | Nombre/ruta de la imagen en `assets/img`. |
| `destacado` | `TINYINT(1)` | NO | `0` | — | `CHECK(destacado IN (0,1))` | `1`=destacado, `0`=no. |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activo, `0`=inactivo. |
| `categoria_id` | `INT UNSIGNED` | NO | — | **FK** → `categorias.id` | NOT NULL; `ON DELETE RESTRICT`; app valida categoría existente | Categoría (principal o sub). |
| `marca_id` | `INT UNSIGNED` | NO | — | **FK** → `marcas.id` | NOT NULL; `ON DELETE RESTRICT`; app valida marca existente | Marca. |

### `comentarios`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `producto_id` | `INT UNSIGNED` | NO | — | **FK** → `productos.id` | NOT NULL; `ON DELETE RESTRICT` | Producto comentado. |
| `email` | `VARCHAR(150)` | NO | — | — | NOT NULL; app valida email | Email del comentarista. |
| `comentario` | `TEXT` | NO | — | — | NOT NULL | Texto del comentario. |
| `ranking` | `TINYINT` | NO | — | — | NOT NULL; **`CHECK(ranking BETWEEN 1 AND 5)`**; app valida 1..5 | Valoración 1 a 5. |
| `ip` | `VARCHAR(45)` | NO | — | — | NOT NULL | IP (IPv4/IPv6). |
| `aprobado` | `TINYINT(1)` | NO | `0` | — | `CHECK(aprobado IN (0,1))`; **moderación / baja lógica** | `1`=aprobado, `0`=pendiente; solo aprobados se muestran/cuentan. |
| `fecha_creacion` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — | NOT NULL | Fecha de creación. |

### `perfiles` (Instancia 3)
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | **UK** | NOT NULL; **UNIQUE** | Nombre del perfil (único). |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activo, `0`=inactivo. |

### `secciones` (Instancia 3)
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | — | NOT NULL | Nombre visible de la sección. |
| `clave` | `VARCHAR(50)` | NO | — | **UK** | NOT NULL; **UNIQUE** | Clave estable: `productos`, `categorias`, `marcas`, `comentarios`, `usuarios`, `perfiles`. |

### `perfil_seccion` (Instancia 3)
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `perfil_id` | `INT UNSIGNED` | NO | — | **PK** (compuesta) + **FK** → `perfiles.id` | `ON DELETE RESTRICT`; sin pares duplicados | Perfil que recibe el permiso. |
| `seccion_id` | `INT UNSIGNED` | NO | — | **PK** (compuesta) + **FK** → `secciones.id` | `ON DELETE RESTRICT`; sin pares duplicados | Sección permitida. |

### `usuarios` (Instancia 3)
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | — | NOT NULL | Nombre del usuario. |
| `email` | `VARCHAR(150)` | NO | — | **UK** | NOT NULL; **UNIQUE** | Email/identificador de login. |
| `password` | `VARCHAR(255)` | NO | — | — | NOT NULL | **Hash** (`password_hash`/`PASSWORD_DEFAULT`); nunca texto plano. |
| `perfil_id` | `INT UNSIGNED` | **SÍ** | `NULL` | **FK** → `perfiles.id` | `ON DELETE RESTRICT`; **NULL = sin perfil** | Perfil asignado (opcional). |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activo, `0`=inactivo. |

## Tablas / `ENGINE` / charset
`CREATE TABLE ... ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`. Base: la creada y seleccionada por el instalador (sin nombre fijo en los scripts).

## Ranking promedio (cálculo, no columna)
`SELECT AVG(ranking) FROM comentarios WHERE producto_id = ? AND aprobado = 1` → `COALESCE(...,0)`. Sin comentarios aprobados → `0`. No se persiste. 

## Decisiones tomadas
1. **Autorrelación** `categorias.categoria_padre_id` (`NULL`=principal; un nivel). 
2. **Normalización:** `categoria_id`/`marca_id` por FK en vez de nombres texto. 
3. **Bajas lógicas** `activo`, `aprobado`; sin `DELETE` físico; `ON DELETE RESTRICT`. 
4. **`precio DECIMAL(10,2)`.** 
5. **`ranking` 1..5 `CHECK`; promedio calculado con aprobados; no se guarda.** 
6. **`UNIQUE(marcas.nombre)`.** `UNIQUE(nombre, categoria_padre_id)` en categorías + **validación en PHP (consultas preparadas)** para no-repetido dentro del mismo padre **incluyendo `NULL`**; **sin columnas generadas**. 
7. **`utf8mb4`, `InnoDB`.** 
8. **Mínimo de tablas** en la Instancia 2 (4 del catálogo). La Instancia 3 agrega exactamente las pedidas: `perfiles`, `secciones`, `perfil_seccion`, `usuarios` (8 en total).
9. **`fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP`.** 
10. `NOT NULL` salvo `categoria_padre_id` (NULL=principal), `productos.modelo` (opcional, NULL; parcial-1) y `usuarios.perfil_id` (NULL=sin perfil; Instancia 3).
11. **Permisos N:M** con PK compuesta en `perfil_seccion` (sin tabla de «roles» ni permisos por clave suelta en el código).
12. **`usuarios.perfil_id` NULL** = usuario recién registrado sin acceso a secciones hasta asignación explícita.
13. **`password` = hash** bcrypt (`PASSWORD_DEFAULT`, `VARCHAR(255)`); los usuarios de prueba del seed llevan hashes ya generados y sus claves demo se documentan solo en el README.
14. **Índice por IP** en `comentarios(ip, fecha_creacion)` (común, no único) preparado para la futura regla diaria; la migración lo crea solo si falta.
15. Base actualizable con `sql/migracion-instancia3.sql` (idempotente: siembra por clave natural —sin `INSERT IGNORE`, para no silenciar conflictos— con **ids semilla 1/2** como identidad de perfiles/usuarios demo, de modo que renombrarlos no los recrea al reejecutar; las FK se resuelven por clave/nombre reales y no sobrescribe datos ya modificados; documentado que el DDL de MySQL hace commit implícito y la migración completa no es atómica).

## Aclaración sobre imagen/PDF
Este `DER.md` contiene el **Mermaid** y el **diccionario de datos**. La versión en imagen se genera **`docs/DER.svg`** con `@mermaid-js/mermaid-cli`. **Si no se puede generar imagen/PDF sin instalar dependencias, se informa**; `docs/DER.md` (Mermaid) es la fuente. Ver mensaje de la tarea.
