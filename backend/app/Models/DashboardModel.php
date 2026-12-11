<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class DashboardModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function totalMovimientosPorTipo(int $empresaId, string $tipo, string $inicio, string $fin): float
    {
        $statement = $this->connection->prepare(
            'SELECT COALESCE(SUM(monto), 0) AS total
             FROM movimientos
             WHERE empresa_id = :empresa_id AND tipo = :tipo AND fecha BETWEEN :inicio AND :fin'
        );
        $statement->execute([
            'empresa_id' => $empresaId,
            'tipo' => $tipo,
            'inicio' => $inicio,
            'fin' => $fin,
        ]);

        return (float) $statement->fetch()['total'];
    }

    public function ventasDelMes(int $empresaId, string $inicio, string $fin): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) AS total
             FROM ventas
             WHERE empresa_id = :empresa_id AND estado <> "anulada" AND fecha_venta BETWEEN :inicio AND :fin'
        );
        $statement->execute([
            'empresa_id' => $empresaId,
            'inicio' => $inicio,
            'fin' => $fin,
        ]);

        return (int) $statement->fetch()['total'];
    }

    public function ventasPorMes(int $empresaId, int $anio): array
    {
        $statement = $this->connection->prepare(
            'SELECT MONTH(fecha_venta) AS mes, SUM(total) AS total
             FROM ventas
             WHERE empresa_id = :empresa_id AND estado <> "anulada" AND YEAR(fecha_venta) = :anio
             GROUP BY MONTH(fecha_venta)'
        );
        $statement->execute(['empresa_id' => $empresaId, 'anio' => $anio]);

        return $statement->fetchAll();
    }

    public function movimientosRecientes(int $empresaId, int $limite): array
    {
        $limite = max(1, min(10, $limite));

        $statement = $this->connection->prepare(
            'SELECT movimiento_id, fecha, tipo, descripcion, monto
             FROM movimientos
             WHERE empresa_id = :empresa_id
             ORDER BY fecha DESC, movimiento_id DESC
             LIMIT ' . $limite
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }
}
