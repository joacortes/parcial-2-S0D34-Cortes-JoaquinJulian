/* =====================================================================
   City Farmac - Migracion incremental a la Instancia 3 (usuarios/perfiles)
   Motor: MySQL 8.4 / MariaDB 10.4  |  InnoDB  |  utf8mb4 / utf8mb4_unicode_ci

   OBJETO: actualizar una base del segundo parcial (categorias, marcas,
   productos, comentarios) SIN perder ni modificar sus datos existentes.

   COMO EJECUTARLA (sin CREATE DATABASE ni USE, igual que esquema/seed):
     1. Crear/seleccionar la base del proyecto (cualquier nombre).
     2. phpMyAdmin: con la base seleccionada -> Importar este archivo.
        CLI: mysql -u root <nombre_de_la_base> < sql/migracion-instancia3.sql
   ATOMICIDAD (limitacion de MySQL/MariaDB): las sentencias DDL
   (CREATE TABLE / CREATE INDEX) provocan COMMIT IMPLICITO, por lo que
   envuelven mal en transaccion: la migracion COMPLETA NO es atomica.
   Si algo fallara a mitad de camino, el estado parcial queda committeado;
   la estrategia de recuperacion es REEJECUTARLA (es idempotente) o
   restaurar una copia de seguridad previa. El START TRANSACTION de abajo
   solo envuelve las operaciones DML, no las DDL.

   COMPORTAMIENTO AL REEJECUTARLA (es segura e idempotente):
     - CREATE TABLE IF NOT EXISTS: las tablas ya creadas no se tocan.
     - El indice comentarios(ip, fecha_creacion) se crea solo si falta
       (chequeo en information_schema; no es UNIQUE, no rechaza datos).
     - NO se usa INSERT IGNORE: un conflicto inesperado (id, clave o
       email ocupado) no se silencia jamas. Las secciones se insertan por
       su clave natural (secciones.clave). Perfiles y usuarios demo se
       insertan con ids SEMILLA fijos (perfiles 1/2, usuarios 1/2) solo si
       ni ese id ni su clave natural (nombre/email) existen: el id es la
       identidad de la fila sembrada, de modo que RENOMBRAR un perfil demo
       despues NO lo recrea en una reejecucion (esas filas nunca se borran
       fisicamente en este proyecto). Las FK se resuelven por la clave
       natural (nombre/clave), nunca suponiendo ids ajenos.
       Ejecucion parcialmente completada: cada fila se chequea de forma
       independiente, reejecutar completa solo lo que falte.
       COLISIONES: antes de sembrar se verifica que los ids semilla no
       esten ocupados por registros ajenos SIN vinculo (usuario id<->perfil
       id): un par semilla vinculado se reconoce como propio aunque este
       renombrado y nunca se duplica. Si hay ocupacion ajena no vinculada
       (o la clave demo vive en otro id), la migracion se detiene con error
       (tabla centinela inexistente, ver 5b) sin dejar datos iniciales
       incompletos en silencio ni asociaciones incorrectas.
     - Contraseñas, nombres y perfiles ya modificados se conservan: un
       email/nombre/clave ya presente no se vuelve a insertar ni a pisar.
     - Los permisos de perfil_seccion solo se siembran si la tabla esta
       vacia; si ya tiene filas (aunque se hayan cambiado), no se toca.
       Ademas se siembran con los ids resueltos por clave, nunca con ids
       supuestos, para no asociar permisos a filas ajenas.

   NOTAS:
     - Sin DROP / DELETE / TRUNCATE. Sin CREATE DATABASE ni USE fijo.
     - Para una instalacion desde cero usar sql/esquema.sql + sql/seed.sql.
     - Las claves de los usuarios de prueba son de demostracion (README).
   ===================================================================== */

START TRANSACTION;

SET NAMES utf8mb4;

/* ---------------------------------------------------------------------
   1) PERFILES
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS perfiles (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre  VARCHAR(100) NOT NULL,
    activo  TINYINT(1)   NOT NULL DEFAULT 1,

    PRIMARY KEY (id),

    UNIQUE KEY uq_perfil_nombre (nombre),

    CONSTRAINT chk_perfil_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   2) SECCIONES
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS secciones (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre  VARCHAR(100) NOT NULL,
    clave   VARCHAR(50)  NOT NULL,

    PRIMARY KEY (id),

    UNIQUE KEY uq_seccion_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   3) PERFIL_SECCION ( PK compuesta: sin permisos duplicados )
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS perfil_seccion (
    perfil_id   INT UNSIGNED NOT NULL,
    seccion_id  INT UNSIGNED NOT NULL,

    PRIMARY KEY (perfil_id, seccion_id),

    CONSTRAINT fk_perfil_seccion_perfil
        FOREIGN KEY (perfil_id) REFERENCES perfiles (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_perfil_seccion_seccion
        FOREIGN KEY (seccion_id) REFERENCES secciones (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   4) USUARIOS ( password = hash PASSWORD_DEFAULT; perfil_id NULL permitido )
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS usuarios (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre    VARCHAR(100) NOT NULL,
    email     VARCHAR(150) NOT NULL,
    password  VARCHAR(255) NOT NULL,
    perfil_id INT UNSIGNED NULL DEFAULT NULL,
    activo    TINYINT(1)   NOT NULL DEFAULT 1,

    PRIMARY KEY (id),

    UNIQUE KEY uq_usuario_email (email),

    CONSTRAINT chk_usuario_activo CHECK (activo IN (0, 1)),

    CONSTRAINT fk_usuario_perfil
        FOREIGN KEY (perfil_id) REFERENCES perfiles (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   5) Indice en comentarios(ip, fecha_creacion) solo si falta.
      CREATE INDEX no admite IF NOT EXISTS en MySQL: se consulta
      information_schema y se prepara la sentencia solo cuando hace falta.
      Es un indice comun (NO unico): no puede rechazar datos existentes.
   --------------------------------------------------------------------- */
SET @idx_existe = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'comentarios'
      AND INDEX_NAME = 'idx_comentarios_ip_fecha'
);
SET @sql_idx = IF(@idx_existe = 0,
    'CREATE INDEX idx_comentarios_ip_fecha ON comentarios (ip, fecha_creacion)',
    'SELECT 1');
PREPARE stmt_idx FROM @sql_idx;
EXECUTE stmt_idx;
DEALLOCATE PREPARE stmt_idx;

/* ---------------------------------------------------------------------
   5b) GUARDA DE COLISION de ids semilla (perfiles 1/2, usuarios 1/2).
       Si un id semilla ya esta ocupado por un registro AJENO (otro nombre/
       email) o la clave natural demo vive en otro id, la migracion se
       DETIENE con error ANTES de sembrar: ni datos incompletos en silencio
       ni asociaciones incorrectas. Resolver el conflicto a mano (renombrar
       o borrar lo ajeno en una base de desarrollo) y reejecutar.
       El error es deliberado: se prepara SELECT sobre una tabla centinela
       inexistente solo cuando hay conflicto (mismo patron que el indice).
   --------------------------------------------------------------------- */
/* Un par semilla VINCULADO (usuario id=1 <-> perfil id=1, idem 2) se reconoce
   como propio aunque haya sido renombrado: no es conflicto. Conflicto es que
   el id este ocupado por una fila ajena SIN ese vinculo, o que la clave demo
   viva en otro id. */
SET @conflicto_semilla = (
    SELECT
        (SELECT COUNT(*) FROM perfiles WHERE
            ((id = 1 AND nombre <> 'Administrador') OR (id = 2 AND nombre <> 'Moderador'))
            AND NOT EXISTS (SELECT 1 FROM usuarios u WHERE u.id = perfiles.id AND u.perfil_id = perfiles.id)
           OR (nombre = 'Administrador' AND id <> 1) OR (nombre = 'Moderador' AND id <> 2))
      + (SELECT COUNT(*) FROM usuarios WHERE
            ((id = 1 AND email <> 'admin@cityfarmac.test') OR (id = 2 AND email <> 'moderador@cityfarmac.test'))
            AND NOT EXISTS (SELECT 1 FROM usuarios u2 WHERE u2.id = usuarios.id AND u2.perfil_id = usuarios.id)
           OR (email = 'admin@cityfarmac.test' AND id <> 1) OR (email = 'moderador@cityfarmac.test' AND id <> 2))
);
SET @sql_guardia = IF(@conflicto_semilla = 0,
    'SELECT 1',
    'SELECT * FROM __error_migracion3_ids_semilla_en_conflicto__');
PREPARE stmt_guardia FROM @sql_guardia;
EXECUTE stmt_guardia;
DEALLOCATE PREPARE stmt_guardia;

/* ---------------------------------------------------------------------
   6) Datos iniciales (sin INSERT IGNORE).
      - Secciones: por clave natural (secciones.clave), solo si no existe.
      - Perfiles/usuarios demo: ids SEMILLA (1/2) + clave natural (nombre/
        email). Se insertan solo si ni el id ni la clave existen. El id
        identifica a la fila sembrada aunque su nombre se renombre luego:
        una reejecucion NO recrea perfiles renombrados ni duplica usuarios.
        (Las filas nunca se borran fisicamente, asi que el id no se reusa.)
      - Las FK se resuelven por clave/nombre reales de la BD, jamas
        suponiendo ids de filas ajenas: la guarda 5b aborta antes de
        sembrar si hay ocupacion ajena no vinculada de un id semilla.
   --------------------------------------------------------------------- */
INSERT INTO secciones (nombre, clave) SELECT 'Productos', 'productos'
    WHERE NOT EXISTS (SELECT 1 FROM secciones WHERE clave = 'productos');
INSERT INTO secciones (nombre, clave) SELECT 'Categorías', 'categorias'
    WHERE NOT EXISTS (SELECT 1 FROM secciones WHERE clave = 'categorias');
INSERT INTO secciones (nombre, clave) SELECT 'Marcas', 'marcas'
    WHERE NOT EXISTS (SELECT 1 FROM secciones WHERE clave = 'marcas');
INSERT INTO secciones (nombre, clave) SELECT 'Comentarios', 'comentarios'
    WHERE NOT EXISTS (SELECT 1 FROM secciones WHERE clave = 'comentarios');
INSERT INTO secciones (nombre, clave) SELECT 'Usuarios', 'usuarios'
    WHERE NOT EXISTS (SELECT 1 FROM secciones WHERE clave = 'usuarios');
INSERT INTO secciones (nombre, clave) SELECT 'Perfiles', 'perfiles'
    WHERE NOT EXISTS (SELECT 1 FROM secciones WHERE clave = 'perfiles');

INSERT INTO perfiles (id, nombre, activo) SELECT 1, 'Administrador', 1
    WHERE NOT EXISTS (SELECT 1 FROM perfiles WHERE id = 1 OR nombre = 'Administrador');
INSERT INTO perfiles (id, nombre, activo) SELECT 2, 'Moderador', 1
    WHERE NOT EXISTS (SELECT 1 FROM perfiles WHERE id = 2 OR nombre = 'Moderador');

/* Resolver ids por clave natural (nombre/clave reales de cada fila). */
SET @admin_id = (SELECT id FROM perfiles WHERE nombre = 'Administrador');
SET @mod_id = (SELECT id FROM perfiles WHERE nombre = 'Moderador');
SET @sec_productos = (SELECT id FROM secciones WHERE clave = 'productos');
SET @sec_categorias = (SELECT id FROM secciones WHERE clave = 'categorias');
SET @sec_marcas = (SELECT id FROM secciones WHERE clave = 'marcas');
SET @sec_comentarios = (SELECT id FROM secciones WHERE clave = 'comentarios');
SET @sec_usuarios = (SELECT id FROM secciones WHERE clave = 'usuarios');
SET @sec_perfiles = (SELECT id FROM secciones WHERE clave = 'perfiles');

/* Permisos: solo si perfil_seccion esta vacia (no pisa cambios posteriores
   de permisos ya modificados) y solo con ids resueltos no nulos.
   Administrador = las 6 secciones; Moderador = solo comentarios (7 filas). */
INSERT INTO perfil_seccion (perfil_id, seccion_id)
SELECT seed.perfil_id, seed.seccion_id
FROM (
    SELECT @admin_id AS perfil_id, @sec_productos AS seccion_id UNION ALL
    SELECT @admin_id, @sec_categorias UNION ALL
    SELECT @admin_id, @sec_marcas UNION ALL
    SELECT @admin_id, @sec_comentarios UNION ALL
    SELECT @admin_id, @sec_usuarios UNION ALL
    SELECT @admin_id, @sec_perfiles UNION ALL
    SELECT @mod_id, @sec_comentarios
) AS seed
WHERE @admin_id IS NOT NULL AND @mod_id IS NOT NULL
  AND @sec_productos IS NOT NULL AND @sec_categorias IS NOT NULL
  AND @sec_marcas IS NOT NULL AND @sec_comentarios IS NOT NULL
  AND @sec_usuarios IS NOT NULL AND @sec_perfiles IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM perfil_seccion);

/* Usuarios de prueba: ids semilla 1/2; solo si ni el id ni el email existen
   (una cuenta ya creada, renombrada o con otra contraseña jamas se pisa ni
   se duplica) y con el perfil resuelto por nombre.
   password = hash bcrypt (PASSWORD_DEFAULT). Claves demo en el README. */
INSERT INTO usuarios (id, nombre, email, password, perfil_id, activo)
SELECT 1, 'Administrador', 'admin@cityfarmac.test',
       '$2y$10$btDPXjWdtMNHzhqHXu7f.Ojw1rbgkcg2nrnkrYcYFidCNTrXwngkG', @admin_id, 1
WHERE @admin_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM usuarios WHERE id = 1 OR email = 'admin@cityfarmac.test');

INSERT INTO usuarios (id, nombre, email, password, perfil_id, activo)
SELECT 2, 'Moderador', 'moderador@cityfarmac.test',
       '$2y$10$IHrEGxWLdk3Eb/CqWUqhquAW7GTB4/XHIvev4JrkZ76F3JDbYvfS6', @mod_id, 1
WHERE @mod_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM usuarios WHERE id = 2 OR email = 'moderador@cityfarmac.test');

COMMIT;

/* Fin de la migracion Instancia 3. */
