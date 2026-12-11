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

    public function getAll(?int $empresaId = null): array
    {
        $sql = 'SELECT p.proveedor_id, p.empresa_id, p.ruc, p.razon_social,
                       p.telefono, p.correo, p.direccion, p.fecha_registro,
                       e.razon_social AS empresa_razon_social
                FROM proveedores p
                INNER JOIN empresas e ON e.empresa_id = p.empresa_id';

        if ($empresaId !== null) {
            $sql .= ' WHERE p.empresa_id = :empresa_id';
        }

        $sql .= ' ORDER BY p.proveedor_id DESC';

        $statement = $this->connection->prepare($sql);

        if ($empresaId !== null) {
            $statement->bindValue(':empresa_id', $empresaId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $proveedorId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT p.proveedor_id, p.empresa_id, p.ruc, p.razon_social,
                    p.telefono, p.correo, p.direccion, p.fecha_registro,
                    e.razon_social AS empresa_razon_social
             FROM proveedores p
             INNER JOIN empresas e ON e.empresa_id = p.empresa_id
             WHERE p.proveedor_id = :proveedor_id
             LIMIT 1'
        );
        $statement->execute(['proveedor_id' => $proveedorId]);
        $proveedor = $statement->fetch();

        return $proveedor === false ? null : $proveedor;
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
            'INSERT INTO proveedores
                (empresa_id, ruc, razon_social, telefono, correo, direccion, fecha_registro)
             VALUES
                (:empresa_id, :ruc, :razon_social, :telefono, :correo, :direccion, :fecha_registro)'
        );
        $statement->execute($data);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $proveedorId, array $data): void
    {
        $statement = $this->connection->prepare(
            'UPDATE proveedores
             SET empresa_id = :empresa_id,
                 ruc = :ruc,
                 razon_social = :razon_social,
                 telefono = :telefono,
                 correo = :correo,
                 direccion = :direccion,
                 fecha_registro = :fecha_registro
             WHERE proveedor_id = :proveedor_id'
        );
        $statement->execute($data + ['proveedor_id' => $proveedorId]);
    }

    public function hasPurchases(int $proveedorId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM compras WHERE proveedor_id = :proveedor_id LIMIT 1'
        );
        $statement->execute(['proveedor_id' => $proveedorId]);

        return $statement->fetchColumn() !== false;
    }

    public function delete(int $proveedorId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM proveedores WHERE proveedor_id = :proveedor_id'
        );
        $statement->execute(['proveedor_id' => $proveedorId]);

        return $statement->rowCount() > 0;
    }
}
