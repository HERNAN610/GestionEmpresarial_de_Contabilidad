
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

    public function getAll(string $estado = 'todos', ?int $empresaId = null): array
    {
        $sql = 'SELECT c.cliente_id, c.empresa_id, c.tipo_documento, c.numero_documento,
                       c.nombres, c.telefono, c.correo, c.direccion, c.fecha_registro,
                       c.estado, e.razon_social
                FROM clientes c
                INNER JOIN empresas e ON e.empresa_id = c.empresa_id';

        $conditions = [];
        $parameters = [];

        if ($estado !== 'todos') {
            $conditions[] = 'c.estado = :estado';
            $parameters['estado'] = $estado;
        }

        if ($empresaId !== null) {
            $conditions[] = 'c.empresa_id = :empresa_id';
            $parameters['empresa_id'] = $empresaId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY c.cliente_id DESC';

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function getById(int $clienteId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT c.cliente_id, c.empresa_id, c.tipo_documento, c.numero_documento,
                    c.nombres, c.telefono, c.correo, c.direccion, c.fecha_registro,
                    c.estado, e.razon_social
             FROM clientes c
             INNER JOIN empresas e ON e.empresa_id = c.empresa_id
             WHERE c.cliente_id = :cliente_id
             LIMIT 1'
        );
        $statement->execute(['cliente_id' => $clienteId]);
        $cliente = $statement->fetch();

        return $cliente === false ? null : $cliente;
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
            'INSERT INTO clientes
                (empresa_id, tipo_documento, numero_documento, nombres, telefono, correo, direccion)
             VALUES
                (:empresa_id, :tipo_documento, :numero_documento, :nombres, :telefono, :correo, :direccion)'
        );
        $statement->execute($data);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $clienteId, array $data): void
    {
        $statement = $this->connection->prepare(
            'UPDATE clientes
             SET empresa_id = :empresa_id,
                 tipo_documento = :tipo_documento,
                 numero_documento = :numero_documento,
                 nombres = :nombres,
                 telefono = :telefono,
                 correo = :correo,
                 direccion = :direccion
             WHERE cliente_id = :cliente_id'
        );
        $statement->execute($data + ['cliente_id' => $clienteId]);
    }

    public function updateStatus(int $clienteId, string $currentStatus, string $newStatus): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE clientes
             SET estado = :new_status
             WHERE cliente_id = :cliente_id
               AND estado = :current_status'
        );
        $statement->execute([
            'new_status' => $newStatus,
            'cliente_id' => $clienteId,
            'current_status' => $currentStatus,
        ]);

        return $statement->rowCount() > 0;
    }

    public function hasSales(int $clienteId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM ventas WHERE cliente_id = :cliente_id LIMIT 1'
        );
        $statement->execute(['cliente_id' => $clienteId]);

        return $statement->fetchColumn() !== false;
    }

    public function delete(int $clienteId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM clientes WHERE cliente_id = :cliente_id'
        );
        $statement->execute(['cliente_id' => $clienteId]);

        return $statement->rowCount() > 0;
    }
}
