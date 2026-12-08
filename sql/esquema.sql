/* =====================================================================
   City Farmac - Esquema de la base de datos (Instancias 2 y 3)
   Motor: MySQL 8.4 / MariaDB 10.4  |  InnoDB  |  utf8mb4 / utf8mb4_unicode_ci
   Base: la que se seleccione previamente (cualquier nombre; sin CREATE DATABASE ni USE).

   - Debe importarse sobre una base previamente creada y seleccionada; sin nombre fijo.
   - NO usa DROP DATABASE ni instrucciones destructivas.
   - Crea las 8 tablas en orden de dependencias (catalogo + usuarios/perfiles/permisos).
   - Claves foraneas ON UPDATE RESTRICT ON DELETE RESTRICT (las bajas son logicas).
   - Bajas logicas: activo / aprobado. No se borran registros fisicamente.
   - Tablas de Instancia 3: perfiles, secciones, perfil_seccion, usuarios (perfil_id NULL).
     La migracion incremental vive en sql/migracion-instancia3.sql.

   Para ejecutar (despues de revisar): crear la base con el nombre elegido,
   seleccionarla en phpMyAdmin y luego Importar este archivo,
   o  mysql -u root <nombre_de_la_base> < sql/esquema.sql
   Este script NO se ejecuta ahora; se importa manualmente.
   ===================================================================== */

/* Sin CREATE DATABASE ni USE: la base debe estar creada y seleccionada
   previamente (phpMyAdmin: elegir la base; CLI: mysql -u root <base>).
   Asi el script funciona con cualquier nombre de base, sin editarlo. */

/* Codificacion para esta sesion */
SET NAMES utf8mb4;

/* ---------------------------------------------------------------------
   1) CATEGORIAS
   Categorias principales y subcategorias en una sola tabla.
   Autorrelacion: categoria_padre_id -> categorias.id
     NULL      = categoria principal (no tiene padre)
     id_padre  = subcategoria de esa categoria
   Cardinalidad: cada categoria tiene 0 o 1 padre y 0 o muchas subcategorias.
   Baja logica: activo.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS categorias (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre              VARCHAR(100) NOT NULL,                  /* obligatorio */
    categoria_padre_id  INT UNSIGNED NULL DEFAULT NULL,         /* NULL = principal; autorrelacion */
    activo              TINYINT(1)   NOT NULL DEFAULT 1,        /* baja logica: 1 activo, 0 inactivo */

    PRIMARY KEY (id),

    /* No repetir nombre dentro del mismo padre.
       NOTA: MariaDB/MySQL tratan cada NULL como distinto, asi que este UNIQUE
       NO impide dos categorias principales (categoria_padre_id IS NULL) con el mismo nombre.
       Esa unicidad incluyendo padre NULL se valida en la aplicacion PHP con
       consultas preparadas (comparacion null-safe, p. ej. <=>) al implementar el ABM. */
    UNIQUE KEY uq_categoria_nombre_padre (nombre, categoria_padre_id),

    /* Limites */
    CONSTRAINT chk_categoria_activo CHECK (activo IN (0, 1)),

    /* Autorrelacion; no se permite borrar fisicamente (RESTRICT). Una categoria no puede ser su propio padre en la app. */
    CONSTRAINT fk_categoria_padre
        FOREIGN KEY (categoria_padre_id) REFERENCES categorias (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   2) MARCAS
   Marca de los productos. Nombre obligatorio y UNICO. Baja logica: activo.
   Cardinalidad: una marca tiene 0 o muchos productos.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS marcas (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre  VARCHAR(100) NOT NULL,                  /* obligatorio; unico */
    activo  TINYINT(1)   NOT NULL DEFAULT 1,        /* baja logica */

    PRIMARY KEY (id),

    UNIQUE KEY uq_marca_nombre (nombre),

    CONSTRAINT chk_marca_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   3) PRODUCTOS
   catalogo. categoria_id -> categorias.id (categoria principal o subcategoria).
   marca_id -> marcas.id.
   precio DECIMAL(10,2) > 0 (no FLOAT). modelo opcional (NULL). imagen obligatoria.
   destacado / activo TINYINT(1). Baja logica: activo.
   NO se almacena ranking promedio: se calcula con comentarios aprobados.
   Cardinalidad: 1 categoria -> 0..n productos; 1 marca -> 0..n productos.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS productos (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,  /* clave primaria */
    nombre       VARCHAR(150) NOT NULL,                 /* obligatorio */
    descripcion  TEXT         NOT NULL,                 /* obligatorio */
    modelo       VARCHAR(100) NULL DEFAULT NULL,        /* opcional (parcial-1) */
    precio       DECIMAL(10,2) NOT NULL,                /* dinero; no FLOAT; > 0 */
    imagen       VARCHAR(255) NOT NULL,                 /* nombre/ruta del archivo */
    destacado    TINYINT(1)   NOT NULL DEFAULT 0,       /* destacado: 1 / 0 */
    activo       TINYINT(1)   NOT NULL DEFAULT 1,       /* baja logica */
    categoria_id INT UNSIGNED NOT NULL,                 /* FK -> categorias.id */
    marca_id     INT UNSIGNED NOT NULL,                 /* FK -> marcas.id */

    PRIMARY KEY (id),

    /* limites */
    CONSTRAINT chk_producto_precio    CHECK (precio > 0),
    CONSTRAINT chk_producto_destacado CHECK (destacado IN (0, 1)),
    CONSTRAINT chk_producto_activo    CHECK (activo IN (0, 1)),

    /* claves foraneas; no se permite borrar fisicamente (RESTRICT) */
    CONSTRAINT fk_producto_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_producto_marca
        FOREIGN KEY (marca_id) REFERENCES marcas (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   4) COMENTARIOS
   Comentario sobre un producto. ranking 1..5. aprobado = moderacion.
   Solo los comentarios aprobados=1 se muestran y cuentan para el ranking promedio.
   ip VARCHAR(45) (IPv4/IPv6). fecha_creacion DEFAULT CURRENT_TIMESTAMP.
   Baja logica: aprobado. Cardinalidad: 1 producto -> 0..n comentarios.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS comentarios (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    producto_id     INT UNSIGNED NOT NULL,                  /* FK -> productos.id */
    email           VARCHAR(150) NOT NULL,                  /* obligatorio */
    comentario      TEXT         NOT NULL,                  /* obligatorio */
    ranking         TINYINT      NOT NULL,                  /* valoracion 1 a 5 */
    ip              VARCHAR(45)  NOT NULL,                  /* IPv4/IPv6 */
    aprobado        TINYINT(1)   NOT NULL DEFAULT 0,        /* moderacion: 1 aprobado, 0 pendiente */
    fecha_creacion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    /* Indice para la futura regla "1 comentario por IP por dia" (Instancia 3, Tarea posterior).
       Es solo un indice de consulta: NO es UNIQUE y no impide datos existentes. */
    KEY idx_comentarios_ip_fecha (ip, fecha_creacion),

    /* limites */
    CONSTRAINT chk_comentario_ranking  CHECK (ranking BETWEEN 1 AND 5),
    CONSTRAINT chk_comentario_aprobado CHECK (aprobado IN (0, 1)),

    /* clave foranea; no se permite borrar fisicamente (RESTRICT) */
    CONSTRAINT fk_comentario_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   5) PERFILES (Instancia 3)
   Roles del panel (ej. Administrador, Moderador). Baja logica: activo.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS perfiles (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre  VARCHAR(100) NOT NULL,                  /* obligatorio; unico */
    activo  TINYINT(1)   NOT NULL DEFAULT 1,        /* baja logica: 1 activo, 0 inactivo */

    PRIMARY KEY (id),

    UNIQUE KEY uq_perfil_nombre (nombre),

    CONSTRAINT chk_perfil_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   6) SECCIONES (Instancia 3)
   Secciones del panel. `clave` es el identificador estable que usara
   el control de acceso (productos, categorias, marcas, comentarios,
   usuarios, perfiles). `nombre` es solo para mostrar.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS secciones (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre  VARCHAR(100) NOT NULL,                  /* obligatorio (visible) */
    clave   VARCHAR(50)  NOT NULL,                  /* obligatorio; unico */

    PRIMARY KEY (id),

    UNIQUE KEY uq_seccion_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   7) PERFIL_SECCION (Instancia 3)
   Tabla intermedia N:M perfil <-> seccion (permisos por seccion).
   PK compuesta: no puede haber dos veces el mismo par perfil/seccion.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS perfil_seccion (
    perfil_id   INT UNSIGNED NOT NULL,              /* FK -> perfiles.id */
    seccion_id  INT UNSIGNED NOT NULL,              /* FK -> secciones.id */

    PRIMARY KEY (perfil_id, seccion_id),

    CONSTRAINT fk_perfil_seccion_perfil
        FOREIGN KEY (perfil_id) REFERENCES perfiles (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_perfil_seccion_seccion
        FOREIGN KEY (seccion_id) REFERENCES secciones (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   8) USUARIOS (Instancia 3)
   Cuentas del panel. `password` guarda SIEMPRE un hash (password_hash /
   PASSWORD_DEFAULT), nunca texto plano. `perfil_id` NULL = usuario sin
   perfil asignado (no accede a ninguna seccion hasta que se le asigne).
   Baja logica: activo.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS usuarios (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre    VARCHAR(100) NOT NULL,                  /* obligatorio */
    email     VARCHAR(150) NOT NULL,                  /* obligatorio; unico */
    password  VARCHAR(255) NOT NULL,                  /* hash de contrasena (nunca texto plano) */
    perfil_id INT UNSIGNED NULL DEFAULT NULL,         /* FK -> perfiles.id; NULL = sin perfil */
    activo    TINYINT(1)   NOT NULL DEFAULT 1,        /* baja logica: 1 activo, 0 inactivo */

    PRIMARY KEY (id),

    UNIQUE KEY uq_usuario_email (email),

    CONSTRAINT chk_usuario_activo CHECK (activo IN (0, 1)),

    CONSTRAINT fk_usuario_perfil
        FOREIGN KEY (perfil_id) REFERENCES perfiles (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* Fin del esquema. */
