<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class ProveedorModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT proveedor_id, razon_social, ruc
             FROM proveedores
             WHERE empresa_id = :empresa_id
             ORDER BY razon_social, proveedor_id'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }
}
