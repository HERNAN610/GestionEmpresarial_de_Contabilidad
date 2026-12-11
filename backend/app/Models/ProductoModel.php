
<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class ProductoModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(?int $empresaId = null): array
    {
        $sql = 'SELECT p.producto_id, p.empresa_id, p.nombre, p.descripcion,
                       p.precio_compra, p.precio_venta, p.stock, p.estado,
                       e.razon_social AS empresa_razon_social
                FROM productos p
                INNER JOIN empresas e ON e.empresa_id = p.empresa_id';

        if ($empresaId !== null) {
            $sql .= ' WHERE p.empresa_id = :empresa_id';
        }

        $sql .= ' ORDER BY p.producto_id DESC';

        $statement = $this->connection->prepare($sql);

        if ($empresaId !== null) {
            $statement->bindValue(':empresa_id', $empresaId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $productoId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT p.producto_id, p.empresa_id, p.nombre, p.descripcion,
                    p.precio_compra, p.precio_venta, p.stock, p.estado,
                    e.razon_social AS empresa_razon_social
             FROM productos p
             INNER JOIN empresas e ON e.empresa_id = p.empresa_id
             WHERE p.producto_id = :producto_id
             LIMIT 1'
        );
        $statement->execute(['producto_id' => $productoId]);
        $producto = $statement->fetch();

        return $producto === false ? null : $producto;
    }

    public function companyExists(int $empresaId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM empresas WHERE empresa_id = :empresa_id LIMIT 1'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO productos
                (empresa_id, nombre, descripcion, precio_compra, precio_venta, stock, estado)
             VALUES
                (:empresa_id, :nombre, :descripcion, :precio_compra, :precio_venta, :stock, :estado)'
        );
        $statement->execute($data);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $productoId, array $data): void
    {
        $statement = $this->connection->prepare(
            'UPDATE productos
             SET empresa_id = :empresa_id,
                 nombre = :nombre,
                 descripcion = :descripcion,
                 precio_compra = :precio_compra,
                 precio_venta = :precio_venta,
                 stock = :stock,
                 estado = :estado
             WHERE producto_id = :producto_id'
        );
        $statement->execute($data + ['producto_id' => $productoId]);
    }

    public function hasPurchases(int $productoId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM detalle_compras WHERE producto_id = :producto_id LIMIT 1'
        );
        $statement->execute(['producto_id' => $productoId]);

        return $statement->fetchColumn() !== false;
    }

    public function hasSales(int $productoId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM detalle_ventas WHERE producto_id = :producto_id LIMIT 1'
        );
        $statement->execute(['producto_id' => $productoId]);

        return $statement->fetchColumn() !== false;
    }

    public function delete(int $productoId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM productos WHERE producto_id = :producto_id'
        );
        $statement->execute(['producto_id' => $productoId]);

        return $statement->rowCount() > 0;
    }
}
