<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class ClienteModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT cliente_id, nombres, tipo_documento, numero_documento
             FROM clientes
             WHERE empresa_id = :empresa_id
             ORDER BY nombres, cliente_id'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }
}
