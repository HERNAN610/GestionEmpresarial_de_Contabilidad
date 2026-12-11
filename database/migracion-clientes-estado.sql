-- Propuesta pendiente de revision y aplicacion manual.
-- Los clientes existentes recibiran 'activo' mediante el valor predeterminado.
-- Esta migracion no elimina ni modifica registros de clientes o ventas.

ALTER TABLE clientes
    ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'activo',
    ADD CONSTRAINT chk_clientes_estado
        CHECK (BINARY estado IN (BINARY 'activo', BINARY 'inactivo'));

-- Verificacion opcional despues de aplicar la migracion:
-- SELECT estado, COUNT(*) AS cantidad
-- FROM clientes
-- GROUP BY estado;


