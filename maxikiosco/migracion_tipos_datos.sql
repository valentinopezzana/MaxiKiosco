-- Migracion de instalaciones anteriores. Ejecutar una sola vez despues
-- de respaldar la base de datos. No usar tras importar maxikiosco.sql.
USE maxikiosco;

ALTER TABLE productos
    MODIFY COLUMN Precio DECIMAL(10,2) NOT NULL;

ALTER TABLE proveedores
    MODIFY COLUMN Telefono VARCHAR(30) NOT NULL;

ALTER TABLE turnos
    MODIFY COLUMN ID_Venta INT NULL DEFAULT NULL;

ALTER TABLE usuarios
    ADD UNIQUE KEY uq_usuarios_usuario (Usuario);
