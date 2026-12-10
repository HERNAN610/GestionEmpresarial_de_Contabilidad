<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class InformeModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function ventas(int $empresaId, ?string $desde, ?string $hasta, ?string $estado): array
    {
        $conditions = ['v.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'v.fecha_venta >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'v.fecha_venta <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($estado !== null) {
            $conditions[] = 'v.estado = :estado';
            $params['estado'] = $estado;
        }

        $sql = 'SELECT v.venta_id, v.numero_comprobante, v.fecha_venta, c.nombres AS cliente,
                       v.subtotal, v.impuesto, v.total, v.estado
                FROM ventas v
                INNER JOIN clientes c ON c.cliente_id = v.cliente_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY v.fecha_venta, v.venta_id';

        return $this->fetchAll($sql, $params);
    }

    public function compras(int $empresaId, ?string $desde, ?string $hasta, ?string $estado): array
    {
        $conditions = ['co.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'co.fecha_compra >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'co.fecha_compra <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($estado !== null) {
            $conditions[] = 'co.estado = :estado';
            $params['estado'] = $estado;
        }

        $sql = 'SELECT co.compra_id, co.numero_comprobante, co.fecha_compra, p.razon_social AS proveedor,
                       co.subtotal, co.impuesto, co.total, co.estado
                FROM compras co
                INNER JOIN proveedores p ON p.proveedor_id = co.proveedor_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY co.fecha_compra, co.compra_id';

        return $this->fetchAll($sql, $params);
    }

    public function movimientos(int $empresaId, ?string $desde, ?string $hasta, ?string $tipo, ?int $categoriaId): array
    {
        $conditions = ['m.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'm.fecha >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'm.fecha <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($tipo !== null) {
            $conditions[] = 'm.tipo = :tipo';
            $params['tipo'] = $tipo;
        }
        if ($categoriaId !== null) {
            $conditions[] = 'm.categoria_id = :categoria_id';
            $params['categoria_id'] = $categoriaId;
        }

        $sql = 'SELECT m.movimiento_id, m.fecha, m.tipo, cat.nombre AS categoria,
                       m.descripcion, m.monto, m.metodo_pago
                FROM movimientos m
                INNER JOIN categorias cat ON cat.categoria_id = m.categoria_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY m.fecha, m.movimiento_id';

        return $this->fetchAll($sql, $params);
    }

    public function cuentasPorCobrar(int $empresaId, ?string $desde, ?string $hasta, ?string $estado): array
    {
        $conditions = ['v.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'cc.fecha_emision >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'cc.fecha_emision <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($estado !== null) {
            $conditions[] = 'cc.estado = :estado';
            $params['estado'] = $estado;
        }

        $sql = 'SELECT cc.cuenta_cobrar_id, v.numero_comprobante, c.nombres AS cliente,
                       cc.fecha_emision, cc.fecha_vencimiento, v.total,
                       COALESCE(pg.pagado, 0) AS pagado,
                       (v.total - COALESCE(pg.pagado, 0)) AS saldo,
                       cc.estado
                FROM cuentas_por_cobrar cc
                INNER JOIN ventas v ON v.venta_id = cc.venta_id
                INNER JOIN clientes c ON c.cliente_id = v.cliente_id
                LEFT JOIN (
                    SELECT cuenta_cobrar_id, SUM(monto) AS pagado
                    FROM pagos_cobrar
                    GROUP BY cuenta_cobrar_id
                ) pg ON pg.cuenta_cobrar_id = cc.cuenta_cobrar_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY cc.fecha_vencimiento, cc.cuenta_cobrar_id';

        return $this->fetchAll($sql, $params);
    }

    public function cuentasPorPagar(int $empresaId, ?string $desde, ?string $hasta, ?string $estado): array
    {
        $conditions = ['co.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'cp.fecha_emision >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'cp.fecha_emision <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($estado !== null) {
            $conditions[] = 'cp.estado = :estado';
            $params['estado'] = $estado;
        }

        $sql = 'SELECT cp.cuenta_pagar_id, co.numero_comprobante, p.razon_social AS proveedor,
                       cp.fecha_emision, cp.fecha_vencimiento, co.total,
                       COALESCE(pg.pagado, 0) AS pagado,
                       (co.total - COALESCE(pg.pagado, 0)) AS saldo,
                       cp.estado
                FROM cuentas_por_pagar cp
                INNER JOIN compras co ON co.compra_id = cp.compra_id
                INNER JOIN proveedores p ON p.proveedor_id = co.proveedor_id
                LEFT JOIN (
                    SELECT cuenta_pagar_id, SUM(monto) AS pagado
                    FROM pagos_pagar
                    GROUP BY cuenta_pagar_id
                ) pg ON pg.cuenta_pagar_id = cp.cuenta_pagar_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY cp.fecha_vencimiento, cp.cuenta_pagar_id';

        return $this->fetchAll($sql, $params);
    }

    public function ventasPorProducto(int $empresaId, ?string $desde, ?string $hasta, ?int $productoId): array
    {
        $conditions = ['v.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'v.fecha_venta >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'v.fecha_venta <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($productoId !== null) {
            $conditions[] = 'dv.producto_id = :producto_id';
            $params['producto_id'] = $productoId;
        }

        $sql = 'SELECT p.producto_id, p.nombre AS producto,
                       SUM(dv.cantidad) AS cantidad,
                       SUM(dv.subtotal) AS importe
                FROM detalle_ventas dv
                INNER JOIN ventas v ON v.venta_id = dv.venta_id
                INNER JOIN productos p ON p.producto_id = dv.producto_id
                WHERE ' . implode(' AND ', $conditions) . '
                GROUP BY p.producto_id, p.nombre
                ORDER BY importe DESC, p.nombre';

        return $this->fetchAll($sql, $params);
    }

    public function comprasPorProducto(int $empresaId, ?string $desde, ?string $hasta, ?int $productoId): array
    {
        $conditions = ['co.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];
        if ($desde !== null) {
            $conditions[] = 'co.fecha_compra >= :desde';
            $params['desde'] = $desde;
        }
        if ($hasta !== null) {
            $conditions[] = 'co.fecha_compra <= :hasta';
            $params['hasta'] = $hasta;
        }
        if ($productoId !== null) {
            $conditions[] = 'dc.producto_id = :producto_id';
            $params['producto_id'] = $productoId;
        }

        $sql = 'SELECT p.producto_id, p.nombre AS producto,
                       SUM(dc.cantidad) AS cantidad,
                       SUM(dc.subtotal) AS importe
                FROM detalle_compras dc
                INNER JOIN compras co ON co.compra_id = dc.compra_id
                INNER JOIN productos p ON p.producto_id = dc.producto_id
                WHERE ' . implode(' AND ', $conditions) . '
                GROUP BY p.producto_id, p.nombre
                ORDER BY importe DESC, p.nombre';

        return $this->fetchAll($sql, $params);
    }

    public function ventaCabecera(int $empresaId, int $ventaId): ?array
    {
        $sql = 'SELECT v.venta_id, v.numero_comprobante, v.fecha_venta, v.subtotal, v.impuesto, v.total, v.estado,
                       c.nombres AS cliente
                FROM ventas v
                INNER JOIN clientes c ON c.cliente_id = v.cliente_id
                WHERE v.venta_id = :venta_id AND v.empresa_id = :empresa_id
                LIMIT 1';

        return $this->fetchOne($sql, ['venta_id' => $ventaId, 'empresa_id' => $empresaId]);
    }

    public function ventaLineas(int $ventaId): array
    {
        $sql = 'SELECT p.nombre AS producto, dv.cantidad, dv.precio_unitario, dv.subtotal
                FROM detalle_ventas dv
                INNER JOIN productos p ON p.producto_id = dv.producto_id
                WHERE dv.venta_id = :venta_id
                ORDER BY dv.detalle_venta_id';

        return $this->fetchAll($sql, ['venta_id' => $ventaId]);
    }

    public function compraCabecera(int $empresaId, int $compraId): ?array
    {
        $sql = 'SELECT co.compra_id, co.numero_comprobante, co.fecha_compra, co.subtotal, co.impuesto,
                       co.total, co.estado, p.razon_social AS proveedor
                FROM compras co
                INNER JOIN proveedores p ON p.proveedor_id = co.proveedor_id
                WHERE co.compra_id = :compra_id AND co.empresa_id = :empresa_id
                LIMIT 1';

        return $this->fetchOne($sql, ['compra_id' => $compraId, 'empresa_id' => $empresaId]);
    }

    public function compraLineas(int $compraId): array
    {
        $sql = 'SELECT p.nombre AS producto, dc.cantidad, dc.precio_unitario, dc.subtotal
                FROM detalle_compras dc
                INNER JOIN productos p ON p.producto_id = dc.producto_id
                WHERE dc.compra_id = :compra_id
                ORDER BY dc.detalle_compra_id';

        return $this->fetchAll($sql, ['compra_id' => $compraId]);
    }

    public function categorias(int $empresaId): array
    {
        $sql = 'SELECT categoria_id, nombre, tipo
                FROM categorias
                WHERE empresa_id = :empresa_id
                ORDER BY nombre';

        return $this->fetchAll($sql, ['empresa_id' => $empresaId]);
    }

    public function productos(int $empresaId): array
    {
        $sql = 'SELECT producto_id, nombre
                FROM productos
                WHERE empresa_id = :empresa_id
                ORDER BY nombre';

        return $this->fetchAll($sql, ['empresa_id' => $empresaId]);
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


