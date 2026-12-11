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

    public function getAll(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT producto_id, nombre, precio_compra, precio_venta, stock, estado
             FROM productos
             WHERE empresa_id = :empresa_id
             ORDER BY nombre, producto_id'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }
}
