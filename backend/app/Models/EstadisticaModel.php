<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class EstadisticaModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function rangoFechas(int $empresaId): array
    {
        $sql = 'SELECT MIN(fecha) AS min_fecha, MAX(fecha) AS max_fecha FROM (
                    SELECT fecha_venta AS fecha FROM ventas WHERE empresa_id = :empresa_id_1
                    UNION ALL
                    SELECT fecha_compra AS fecha FROM compras WHERE empresa_id = :empresa_id_2
                    UNION ALL
                    SELECT fecha AS fecha FROM movimientos WHERE empresa_id = :empresa_id_3
                ) t';

        $row = $this->fetchOne($sql, [
            'empresa_id_1' => $empresaId,
            'empresa_id_2' => $empresaId,
            'empresa_id_3' => $empresaId,
        ]);

        return [
            'min' => $row['min_fecha'] ?? null,
            'max' => $row['max_fecha'] ?? null,
        ];
    }

    public function ventasComprasMensual(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $ventasCond = ['v.empresa_id = :empresa_id_v', 'v.estado <> "anulada"'];
        $comprasCond = ['c.empresa_id = :empresa_id_c', 'c.estado <> "anulada"'];
        $params = ['empresa_id_v' => $empresaId, 'empresa_id_c' => $empresaId];

        if ($desde !== null) {
            $ventasCond[] = 'v.fecha_venta >= :desde_v';
            $comprasCond[] = 'c.fecha_compra >= :desde_c';
            $params['desde_v'] = $desde;
            $params['desde_c'] = $desde;
        }
        if ($hasta !== null) {
            $ventasCond[] = 'v.fecha_venta <= :hasta_v';
            $comprasCond[] = 'c.fecha_compra <= :hasta_c';
            $params['hasta_v'] = $hasta;
            $params['hasta_c'] = $hasta;
        }

        $sql = 'SELECT anio_mes, SUM(ventas) AS ventas, SUM(compras) AS compras FROM ('
            . 'SELECT DATE_FORMAT(v.fecha_venta, "%Y-%m") AS anio_mes, v.total AS ventas, 0 AS compras'
            . ' FROM ventas v WHERE ' . implode(' AND ', $ventasCond)
            . ' UNION ALL '
            . 'SELECT DATE_FORMAT(c.fecha_compra, "%Y-%m") AS anio_mes, 0 AS ventas, c.total AS compras'
            . ' FROM compras c WHERE ' . implode(' AND ', $comprasCond)
            . ') t GROUP BY anio_mes ORDER BY anio_mes';

        return $this->fetchAll($sql, $params);
    }

    public function ingresosEgresosMensual(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $cond = ['m.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $cond[] = 'm.fecha >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $cond[] = 'm.fecha <= :hasta';
            $params['hasta'] = $hasta;
        }

        $sql = 'SELECT DATE_FORMAT(m.fecha, "%Y-%m") AS anio_mes,
                       SUM(CASE WHEN m.tipo = "ingreso" THEN m.monto ELSE 0 END) AS ingresos,
                       SUM(CASE WHEN m.tipo = "egreso" THEN m.monto ELSE 0 END) AS egresos
                FROM movimientos m
                WHERE ' . implode(' AND ', $cond) . '
                GROUP BY anio_mes ORDER BY anio_mes';

        return $this->fetchAll($sql, $params);
    }

    public function movimientosCategoria(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $cond = ['m.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $cond[] = 'm.fecha >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $cond[] = 'm.fecha <= :hasta';
            $params['hasta'] = $hasta;
        }

        $sql = 'SELECT c.nombre AS categoria,
                       SUM(CASE WHEN m.tipo = "ingreso" THEN m.monto ELSE 0 END) AS ingresos,
                       SUM(CASE WHEN m.tipo = "egreso" THEN m.monto ELSE 0 END) AS egresos
                FROM movimientos m
                INNER JOIN categorias c ON c.categoria_id = m.categoria_id
                WHERE ' . implode(' AND ', $cond) . '
                GROUP BY c.categoria_id, c.nombre
                ORDER BY c.nombre';

        return $this->fetchAll($sql, $params);
    }

    public function topClientes(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $cond = ['v.empresa_id = :empresa_id', 'v.estado <> "anulada"'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $cond[] = 'v.fecha_venta >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $cond[] = 'v.fecha_venta <= :hasta';
            $params['hasta'] = $hasta;
        }

        $sql = 'SELECT cl.nombres AS cliente, SUM(v.total) AS total
                FROM ventas v
                INNER JOIN clientes cl ON cl.cliente_id = v.cliente_id
                WHERE ' . implode(' AND ', $cond) . '
                GROUP BY cl.cliente_id, cl.nombres
                ORDER BY total DESC
                LIMIT 5';

        return $this->fetchAll($sql, $params);
    }

    public function topProveedores(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $cond = ['co.empresa_id = :empresa_id', 'co.estado <> "anulada"'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $cond[] = 'co.fecha_compra >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $cond[] = 'co.fecha_compra <= :hasta';
            $params['hasta'] = $hasta;
        }

        $sql = 'SELECT p.razon_social AS proveedor, SUM(co.total) AS total
                FROM compras co
                INNER JOIN proveedores p ON p.proveedor_id = co.proveedor_id
                WHERE ' . implode(' AND ', $cond) . '
                GROUP BY p.proveedor_id, p.razon_social
                ORDER BY total DESC
                LIMIT 5';

        return $this->fetchAll($sql, $params);
    }

    public function cuentasCobrarPorEstado(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $cond = ['v.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $cond[] = 'cc.fecha_emision >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $cond[] = 'cc.fecha_emision <= :hasta';
            $params['hasta'] = $hasta;
        }

        $sql = 'SELECT cc.estado AS estado,
                       COUNT(*) AS cuentas,
                       SUM(v.total - COALESCE(pg.pagado, 0)) AS saldo
                FROM cuentas_por_cobrar cc
                INNER JOIN ventas v ON v.venta_id = cc.venta_id
                LEFT JOIN (
                    SELECT cuenta_cobrar_id, SUM(monto) AS pagado
                    FROM pagos_cobrar
                    GROUP BY cuenta_cobrar_id
                ) pg ON pg.cuenta_cobrar_id = cc.cuenta_cobrar_id
                WHERE ' . implode(' AND ', $cond) . '
                GROUP BY cc.estado
                ORDER BY cc.estado';

        return $this->fetchAll($sql, $params);
    }

    public function cuentasPagarPorEstado(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $cond = ['co.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $cond[] = 'cp.fecha_emision >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $cond[] = 'cp.fecha_emision <= :hasta';
            $params['hasta'] = $hasta;
        }

        $sql = 'SELECT cp.estado AS estado,
                       COUNT(*) AS cuentas,
                       SUM(co.total - COALESCE(pg.pagado, 0)) AS saldo
                FROM cuentas_por_pagar cp
                INNER JOIN compras co ON co.compra_id = cp.compra_id
                LEFT JOIN (
                    SELECT cuenta_pagar_id, SUM(monto) AS pagado
                    FROM pagos_pagar
                    GROUP BY cuenta_pagar_id
                ) pg ON pg.cuenta_pagar_id = cp.cuenta_pagar_id
                WHERE ' . implode(' AND ', $cond) . '
                GROUP BY cp.estado
                ORDER BY cp.estado';

        return $this->fetchAll($sql, $params);
    }

    public function kpis(int $empresaId, ?string $desde, ?string $hasta): array
    {
        $ventasCond = ['empresa_id = :empresa_id_v', 'estado <> "anulada"'];
        $ventasParams = ['empresa_id_v' => $empresaId];
        if ($desde !== null) {
            $ventasCond[] = 'fecha_venta >= :desde_v';
            $ventasParams['desde_v'] = $desde;
        }
        if ($hasta !== null) {
            $ventasCond[] = 'fecha_venta <= :hasta_v';
            $ventasParams['hasta_v'] = $hasta;
        }
        $ventas = $this->fetchOne(
            'SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS s FROM ventas WHERE ' . implode(' AND ', $ventasCond),
            $ventasParams
        );

        $unidadesCond = ['v.empresa_id = :empresa_id_u', 'v.estado <> "anulada"'];
        $unidadesParams = ['empresa_id_u' => $empresaId];
        if ($desde !== null) {
            $unidadesCond[] = 'v.fecha_venta >= :desde_u';
            $unidadesParams['desde_u'] = $desde;
        }
        if ($hasta !== null) {
            $unidadesCond[] = 'v.fecha_venta <= :hasta_u';
            $unidadesParams['hasta_u'] = $hasta;
        }
        $unidades = $this->fetchOne(
            'SELECT COALESCE(SUM(dv.cantidad), 0) AS c
             FROM detalle_ventas dv
             INNER JOIN ventas v ON v.venta_id = dv.venta_id
             WHERE ' . implode(' AND ', $unidadesCond),
            $unidadesParams
        );

        $cobrarCond = ['v.empresa_id = :empresa_id_cc'];
        $cobrarParams = ['empresa_id_cc' => $empresaId];
        if ($desde !== null) {
            $cobrarCond[] = 'cc.fecha_emision >= :desde_cc';
            $cobrarParams['desde_cc'] = $desde;
        }
        if ($hasta !== null) {
            $cobrarCond[] = 'cc.fecha_emision <= :hasta_cc';
            $cobrarParams['hasta_cc'] = $hasta;
        }
        $cobrar = $this->fetchOne(
            'SELECT COALESCE(SUM(v.total - COALESCE(pg.pagado, 0)), 0) AS saldo
             FROM cuentas_por_cobrar cc
             INNER JOIN ventas v ON v.venta_id = cc.venta_id
             LEFT JOIN (
                 SELECT cuenta_cobrar_id, SUM(monto) AS pagado
                 FROM pagos_cobrar GROUP BY cuenta_cobrar_id
             ) pg ON pg.cuenta_cobrar_id = cc.cuenta_cobrar_id
             WHERE ' . implode(' AND ', $cobrarCond),
            $cobrarParams
        );

        $pagarCond = ['co.empresa_id = :empresa_id_cp'];
        $pagarParams = ['empresa_id_cp' => $empresaId];
        if ($desde !== null) {
            $pagarCond[] = 'cp.fecha_emision >= :desde_cp';
            $pagarParams['desde_cp'] = $desde;
        }
        if ($hasta !== null) {
            $pagarCond[] = 'cp.fecha_emision <= :hasta_cp';
            $pagarParams['hasta_cp'] = $hasta;
        }
        $pagar = $this->fetchOne(
            'SELECT COALESCE(SUM(co.total - COALESCE(pg.pagado, 0)), 0) AS saldo
             FROM cuentas_por_pagar cp
             INNER JOIN compras co ON co.compra_id = cp.compra_id
             LEFT JOIN (
                 SELECT cuenta_pagar_id, SUM(monto) AS pagado
                 FROM pagos_pagar GROUP BY cuenta_pagar_id
             ) pg ON pg.cuenta_pagar_id = cp.cuenta_pagar_id
             WHERE ' . implode(' AND ', $pagarCond),
            $pagarParams
        );

        $cantidadVentas = (int) ($ventas['n'] ?? 0);
        $totalVentas = (float) ($ventas['s'] ?? 0);

        return [
            'ticket_promedio' => $cantidadVentas > 0 ? round($totalVentas / $cantidadVentas, 2) : 0.0,
            'unidades_vendidas' => (float) ($unidades['c'] ?? 0),
            'por_cobrar' => (float) ($cobrar['saldo'] ?? 0),
            'por_pagar' => (float) ($pagar['saldo'] ?? 0),
        ];
    }

    private function fetchAll(string $sql, array $params): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }
}




