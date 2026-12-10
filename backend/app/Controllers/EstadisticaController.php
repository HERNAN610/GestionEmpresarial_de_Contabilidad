<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\EstadisticaModel;
use DateTimeImmutable;
use PDOException;

final class EstadisticaController extends Controller
{
    private const MAX_MESES = 60;

    public function index(): void
    {
        if (!AuthMiddleware::requireModuleAccess('estadisticas')) {
            return;
        }
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        $desde = $this->readDate('desde');
        if ($desde === false) {
            $this->error('La fecha "desde" no es válida.', 422);
            return;
        }
        $hasta = $this->readDate('hasta');
        if ($hasta === false) {
            $this->error('La fecha "hasta" no es válida.', 422);
            return;
        }
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            $this->error('El rango de fechas no es válido.', 422);
            return;
        }

        $empresaId = $user['empresa_id'];

        try {
            $model = new EstadisticaModel(Database::getConnection());
            $rango = $model->rangoFechas($empresaId);
            $desdeEfectivo = $desde ?? ($rango['min'] ?? null);
            $hastaEfectivo = $hasta ?? ($rango['max'] ?? null);

            $kpis = $model->kpis($empresaId, $desde, $hasta);
            $ventasCompras = $model->ventasComprasMensual($empresaId, $desde, $hasta);
            $ingresosEgresos = $model->ingresosEgresosMensual($empresaId, $desde, $hasta);
            $movimientosCategoria = $model->movimientosCategoria($empresaId, $desde, $hasta);
            $topClientes = $model->topClientes($empresaId, $desde, $hasta);
            $topProveedores = $model->topProveedores($empresaId, $desde, $hasta);
            $cuentasCobrar = $model->cuentasCobrarPorEstado($empresaId, $desde, $hasta);
            $cuentasPagar = $model->cuentasPagarPorEstado($empresaId, $desde, $hasta);
        } catch (PDOException $exception) {
            Logger::error('Error en el módulo de estadísticas: ' . $exception->getMessage());
            $this->error('No se pudieron obtener las estadísticas.', 503);
            return;
        }

        $meses = $this->mesesEntre($desdeEfectivo, $hastaEfectivo);

        $this->success(
            [
                'periodo' => ['desde' => $desdeEfectivo, 'hasta' => $hastaEfectivo],
                'kpis' => $kpis,
                'ventas_compras_mensual' => $this->serieMensual($meses, $ventasCompras, ['ventas', 'compras']),
                'ingresos_egresos_mensual' => $this->serieMensual($meses, $ingresosEgresos, ['ingresos', 'egresos']),
                'movimientos_categoria' => array_map(static fn (array $row): array => [
                    'categoria' => $row['categoria'],
                    'ingresos' => (float) $row['ingresos'],
                    'egresos' => (float) $row['egresos'],
                ], $movimientosCategoria),
                'top_clientes' => array_map(static fn (array $row): array => [
                    'cliente' => $row['cliente'],
                    'total' => (float) $row['total'],
                ], $topClientes),
                'top_proveedores' => array_map(static fn (array $row): array => [
                    'proveedor' => $row['proveedor'],
                    'total' => (float) $row['total'],
                ], $topProveedores),
                'cuentas_cobrar_estado' => array_map(static fn (array $row): array => [
                    'estado' => $row['estado'],
                    'cuentas' => (int) $row['cuentas'],
                    'saldo' => (float) $row['saldo'],
                ], $cuentasCobrar),
                'cuentas_pagar_estado' => array_map(static fn (array $row): array => [
                    'estado' => $row['estado'],
                    'cuentas' => (int) $row['cuentas'],
                    'saldo' => (float) $row['saldo'],
                ], $cuentasPagar),
            ],
            'Estadísticas obtenidas correctamente.'
        );
    }

    private function serieMensual(array $meses, array $rows, array $claves): array
    {
        $index = [];
        foreach ($rows as $row) {
            $index[$row['anio_mes']] = $row;
        }

        $serie = [];
        foreach ($meses as $mes) {
            $item = ['periodo' => $mes];
            foreach ($claves as $clave) {
                $item[$clave] = isset($index[$mes]) ? (float) $index[$mes][$clave] : 0.0;
            }
            $serie[] = $item;
        }

        return $serie;
    }

    private function mesesEntre(?string $desde, ?string $hasta): array
    {
        if ($desde === null || $hasta === null) {
            return [];
        }

        $inicio = (new DateTimeImmutable($desde))->modify('first day of this month');
        $fin = (new DateTimeImmutable($hasta))->modify('first day of this month');

        $meses = [];
        $cursor = $inicio;
        while ($cursor <= $fin && count($meses) < self::MAX_MESES) {
            $meses[] = $cursor->format('Y-m');
            $cursor = $cursor->modify('+1 month');
        }

        return $meses;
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
}
