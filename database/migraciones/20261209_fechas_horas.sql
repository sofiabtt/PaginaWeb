-- EJECUCIÓN MANUAL. Este archivo no se incluye desde PHP ni se ejecuta al desplegar.
-- 1. Hacer una copia de seguridad y seleccionar la base con USE nombre_base.
-- 2. Detener temporalmente las escrituras.
-- 3. Ejecutar el bloque de diagnóstico. Si devuelve filas, corregirlas según
--    su valor real y repetirlo: no borrar registros ni sustituir fechas por cero.
--    Solo se aceptan fechas reales YYYY-MM-DD (1000..9999) y horas HH:MM.
-- 4. Con cero filas inválidas, ejecutar el procedimiento y su CALL del final.
--    Requiere privilegio CREATE ROUTINE. No usar --force para ignorar errores.
-- Los ALTER conservan filas, claves y relaciones. DDL hace COMMIT implícito:
-- los dos ALTER no son una transacción; mantener el respaldo hasta verificar ambos.

DROP TEMPORARY TABLE IF EXISTS nuvia_fechas_invalidas;
CREATE TEMPORARY TABLE nuvia_fechas_invalidas AS
SELECT tabla, id, campo, valor
FROM (
    SELECT 'vuelos' AS tabla, codVuelo AS id, 'fechaSalidaVuelo' AS campo,
           fechaSalidaVuelo AS valor FROM vuelos
    UNION ALL
    SELECT 'novedades', codNovedad, 'fechaPublicacionNovedad', fechaPublicacionNovedad FROM novedades
    UNION ALL
    SELECT 'novedades', codNovedad, 'fechaExpiracionNovedad', fechaExpiracionNovedad FROM novedades
) AS fechas
WHERE CASE
    WHEN valor IS NULL OR valor NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN 1
    WHEN CAST(SUBSTRING(valor, 1, 4) AS UNSIGNED) NOT BETWEEN 1000 AND 9999 THEN 1
    WHEN CAST(SUBSTRING(valor, 6, 2) AS UNSIGNED) NOT BETWEEN 1 AND 12 THEN 1
    WHEN CAST(SUBSTRING(valor, 9, 2) AS UNSIGNED) NOT BETWEEN 1 AND
         DAY(LAST_DAY(CONCAT(SUBSTRING(valor, 1, 7), '-01'))) THEN 1
    ELSE 0
END = 1;

INSERT INTO nuvia_fechas_invalidas (tabla, id, campo, valor)
SELECT 'vuelos', codVuelo, 'horaSalidaVuelo', horaSalidaVuelo
FROM vuelos
WHERE horaSalidaVuelo IS NULL
   OR horaSalidaVuelo NOT REGEXP '^([01][0-9]|2[0-3]):[0-5][0-9]$';

SELECT * FROM nuvia_fechas_invalidas ORDER BY tabla, id, campo;

-- Ejecutar a continuación, en la misma conexión y aún sin escrituras concurrentes.
DROP PROCEDURE IF EXISTS nuvia_migrar_fechas_20261209;
DELIMITER $$
CREATE PROCEDURE nuvia_migrar_fechas_20261209()
BEGIN
    DECLARE modo_anterior TEXT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET SESSION sql_mode = modo_anterior;
        RESIGNAL;
    END;
    SET modo_anterior = @@SESSION.sql_mode;
    IF EXISTS (SELECT 1 FROM nuvia_fechas_invalidas) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migración cancelada: corregir las fechas/horas inválidas y repetir el diagnóstico.';
    END IF;
    SET SESSION sql_mode = CONCAT_WS(',', modo_anterior, 'STRICT_ALL_TABLES', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE');

    ALTER TABLE vuelos
        MODIFY COLUMN fechaSalidaVuelo DATE NOT NULL,
        MODIFY COLUMN horaSalidaVuelo TIME NOT NULL;

    ALTER TABLE novedades
        MODIFY COLUMN fechaPublicacionNovedad DATE NOT NULL,
        MODIFY COLUMN fechaExpiracionNovedad DATE NOT NULL;

    SET SESSION sql_mode = modo_anterior;
END$$
DELIMITER ;

CALL nuvia_migrar_fechas_20261209();
DROP PROCEDURE nuvia_migrar_fechas_20261209;
DROP TEMPORARY TABLE nuvia_fechas_invalidas;

-- Verificar tipos y cantidad de filas contra el respaldo.
SHOW COLUMNS FROM vuelos WHERE Field IN ('fechaSalidaVuelo', 'horaSalidaVuelo');
SHOW COLUMNS FROM novedades WHERE Field IN ('fechaPublicacionNovedad', 'fechaExpiracionNovedad');
SELECT COUNT(*) AS total_vuelos FROM vuelos;
SELECT COUNT(*) AS total_novedades FROM novedades;
