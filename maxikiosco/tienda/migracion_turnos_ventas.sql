-- Migracion aditiva: relaciona cada venta con el turno que la genero y agrega
-- indices para que los filtros de reportes no recorran todas las filas.
-- Ejecutar una sola vez sobre la base maxikiosco.
USE maxikiosco;

ALTER TABLE ventas
    ADD COLUMN ID_Turno INT NULL AFTER ID_Usuario,
    ADD INDEX idx_ventas_fecha (Fecha),
    ADD INDEX idx_ventas_turno_fecha (ID_Turno, Fecha),
    ADD CONSTRAINT fk_ventas_turno
        FOREIGN KEY (ID_Turno) REFERENCES turnos (ID_Turno)
        ON UPDATE CASCADE
        ON DELETE RESTRICT;

-- Asocia el historial a turnos cerrados del mismo usuario y dentro de su horario.
-- Los turnos antiguos que siguen abiertos no son confiables para reconstruir el historial.
UPDATE ventas AS v
SET v.ID_Turno = (
    SELECT t.ID_Turno
    FROM turnos AS t
    WHERE t.ID_Usuario = v.ID_Usuario
            AND t.Estado = 'cerrado'
      AND t.FechaApertura <= v.Fecha
            AND v.Fecha <= t.FechaCierre
    ORDER BY t.FechaApertura DESC, t.ID_Turno DESC
    LIMIT 1
)
WHERE v.ID_Turno IS NULL;

