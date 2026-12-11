<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\InformeModel;
use DateTimeImmutable;
use PDOException;

final class InformeController extends Controller
{
    private const TIPOS = [
        'ventas',
        'compras',
        'movimientos',
        'cuentas-cobrar',
        'cuentas-pagar',
        'ventas-producto',
        'compras-producto',
    ];

    public function index(string $tipo): void
    {
        $user = $this->requireInformesUser();
        if ($user === null) {
            return;
        }

        if (!\in_array($tipo, self::TIPOS, true)) {
            $this->error('El tipo de informe no es válido.', 404);
            return;
        }

        $filtros = $this->parseFiltros();
        if ($filtros === null) {
            return;
        }

        $empresaId = $user['empresa_id'];

        try {
            $model = new InformeModel(Database::getConnection());
            $filas = match ($tipo) {
                'ventas' => $model->ventas($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['estado']),
                'compras' => $model->compras($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['estado']),
                'movimientos' => $model->movimientos($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['tipo'], $filtros['categoria_id']),
                'cuentas-cobrar' => $model->cuentasPorCobrar($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['estado']),
                'cuentas-pagar' => $model->cuentasPorPagar($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['estado']),
                'ventas-producto' => $model->ventasPorProducto($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['producto_id']),
                'compras-producto' => $model->comprasPorProducto($empresaId, $filtros['desde'], $filtros['hasta'], $filtros['producto_id']),
            };
        } catch (PDOException $exception) {
            Logger::error('Error en el módulo de informes: ' . $exception->getMessage());
            $this->error('No se pudo generar el informe.', 503);
            return;
        }

        $this->success(
            [
                'tipo' => $tipo,
                'filtros' => $filtros,
                'filas' => $filas,
                'totales' => $this->totales($tipo, $filas),
            ],
            'Informe generado correctamente.'
        );
    }

    public function catalogos(): void
    {
        $user = $this->requireInformesUser();
        if ($user === null) {
            return;
        }

        try {
            $model = new InformeModel(Database::getConnection());
            $categorias = $model->categorias($user['empresa_id']);
            $productos = $model->productos($user['empresa_id']);
        } catch (PDOException $exception) {
            Logger::error('Error al consultar catálogos de informes: ' . $exception->getMessage());
            $this->error('No se pudieron consultar los catálogos.', 503);
            return;
        }

        $this->success(
            ['categorias' => $categorias, 'productos' => $productos],
            'Catálogos obtenidos correctamente.'
        );
    }

    public function detalleVenta(string $id): void
    {
        $user = $this->requireInformesUser();
        if ($user === null) {
            return;
        }

        $ventaId = $this->parseId($id);
        if ($ventaId === null) {
            return;
        }

        try {
            $model = new InformeModel(Database::getConnection());
            $venta = $model->ventaCabecera($user['empresa_id'], $ventaId);
            if ($venta === null) {
                $this->error('No se encontró la venta solicitada.', 404);
                return;
            }
            $lineas = $model->ventaLineas($ventaId);
        } catch (PDOException $exception) {
            Logger::error('Error al consultar el detalle de venta: ' . $exception->getMessage());
            $this->error('No se pudo consultar el detalle.', 503);
            return;
        }

        $this->success(['venta' => $venta, 'lineas' => $lineas], 'Detalle obtenido correctamente.');
    }

    public function detalleCompra(string $id): void
    {
        $user = $this->requireInformesUser();
        if ($user === null) {
            return;
        }

        $compraId = $this->parseId($id);
        if ($compraId === null) {
            return;
        }

        try {
            $model = new InformeModel(Database::getConnection());
            $compra = $model->compraCabecera($user['empresa_id'], $compraId);
            if ($compra === null) {
                $this->error('No se encontró la compra solicitada.', 404);
                return;
            }
            $lineas = $model->compraLineas($compraId);
        } catch (PDOException $exception) {
            Logger::error('Error al consultar el detalle de compra: ' . $exception->getMessage());
            $this->error('No se pudo consultar el detalle.', 503);
            return;
        }

        $this->success(['compra' => $compra, 'lineas' => $lineas], 'Detalle obtenido correctamente.');
    }

    private function requireInformesUser(): ?array
    {
        if (!AuthMiddleware::requireModuleAccess('informes')) {
            return null;
        }

        return AuthMiddleware::requireAuthenticated();
    }

    private function parseFiltros(): ?array
    {
        $desde = $this->readDate('desde');
        if ($desde === false) {
            $this->error('La fecha "desde" no es válida.', 422);
            return null;
        }

        $hasta = $this->readDate('hasta');
        if ($hasta === false) {
            $this->error('La fecha "hasta" no es válida.', 422);
            return null;
        }

        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            $this->error('El rango de fechas no es válido.', 422);
            return null;
        }

        $estado = $this->readEnum('estado', ['registrada', 'anulada', 'pendiente', 'parcial', 'pagada']);
        if ($estado === false) {
            $this->error('El estado no es válido.', 422);
            return null;
        }

        $tipo = $this->readEnum('tipo', ['ingreso', 'egreso']);
        if ($tipo === false) {
            $this->error('El tipo de movimiento no es válido.', 422);
            return null;
        }

        $categoriaId = $this->readInt('categoria_id');
        if ($categoriaId === false) {
            $this->error('La categoría no es válida.', 422);
            return null;
        }

        $productoId = $this->readInt('producto_id');
        if ($productoId === false) {
            $this->error('El producto no es válido.', 422);
            return null;
        }

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
            'tipo' => $tipo,
            'categoria_id' => $categoriaId,
            'producto_id' => $productoId,
        ];
    }

    private function readDate(string $name): string|false|null
    {
        $value = $_GET[$name] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!\is_string($value)) {
            return false;
        }
        $value = trim($value);

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $parsed === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $parsed->format('Y-m-d') !== $value
        ) {
            return false;
        }

        return $value;
    }

    private function readEnum(string $name, array $allowed): string|false|null
    {
        $value = $_GET[$name] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!\is_string($value)) {
            return false;
        }
        $value = strtolower(trim($value));

        return \in_array($value, $allowed, true) ? $value : false;
    }

    private function readInt(string $name): int|false|null
    {
        $value = $_GET[$name] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!\is_string($value) && !\is_int($value)) {
            return false;
        }
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? false : (int) $int;
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->error('El identificador no es válido.', 400);
            return null;
        }

        return $id;
    }

    private function totales(string $tipo, array $filas): array
    {
        $sum = static function (array $rows, string $key): float {
            $total = 0.0;
            foreach ($rows as $row) {
                $total += (float) ($row[$key] ?? 0);
            }

            return round($total, 2);
        };

        if ($tipo === 'ventas' || $tipo === 'compras') {
            return [
                'registros' => count($filas),
                'subtotal' => $sum($filas, 'subtotal'),
                'impuesto' => $sum($filas, 'impuesto'),
                'total' => $sum($filas, 'total'),
            ];
        }

        if ($tipo === 'movimientos') {
            $ingresos = 0.0;
            $egresos = 0.0;
            foreach ($filas as $row) {
                if (($row['tipo'] ?? '') === 'ingreso') {
                    $ingresos += (float) $row['monto'];
                } else {
                    $egresos += (float) $row['monto'];
                }
            }

            return [
                'registros' => count($filas),
                'ingresos' => round($ingresos, 2),
                'egresos' => round($egresos, 2),
                'saldo' => round($ingresos - $egresos, 2),
            ];
        }

        if ($tipo === 'cuentas-cobrar' || $tipo === 'cuentas-pagar') {
            return [
                'registros' => count($filas),
                'total' => $sum($filas, 'total'),
                'pagado' => $sum($filas, 'pagado'),
                'saldo' => $sum($filas, 'saldo'),
            ];
        }

        return [
            'productos' => count($filas),
            'cantidad' => $sum($filas, 'cantidad'),
            'importe' => $sum($filas, 'importe'),
        ];
    }
}



