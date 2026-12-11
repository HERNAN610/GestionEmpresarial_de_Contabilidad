<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\DashboardModel;
use DateTimeImmutable;
use PDOException;

final class DashboardController extends Controller
{
    public function index(): void
    {
        if (!AuthMiddleware::requireModuleAccess('dashboard')) {
            return;
        }
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        $empresaId = $user['empresa_id'];

        $hoy = new DateTimeImmutable('today');
        $inicio = $hoy->modify('first day of this month');
        $fin = $hoy->modify('last day of this month');
        $anio = (int) $hoy->format('Y');
        $inicioFecha = $inicio->format('Y-m-d');
        $finFecha = $fin->format('Y-m-d');

        try {
            $model = new DashboardModel(Database::getConnection());
            $ingresos = $model->totalMovimientosPorTipo($empresaId, 'ingreso', $inicioFecha, $finFecha);
            $egresos = $model->totalMovimientosPorTipo($empresaId, 'egreso', $inicioFecha, $finFecha);
            $ventasMes = $model->ventasDelMes($empresaId, $inicioFecha, $finFecha);
            $ventasPorMes = $model->ventasPorMes($empresaId, $anio);
            $movimientos = $model->movimientosRecientes($empresaId, 3);
        } catch (PDOException $exception) {
            Logger::error('Error en el dashboard: ' . $exception->getMessage());
            $this->error('No se pudo obtener la información del dashboard.', 503);
            return;
        }

        $porMes = [];
        foreach ($ventasPorMes as $fila) {
            $porMes[(int) $fila['mes']] = (float) $fila['total'];
        }
        $ventasAnual = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $ventasAnual[] = ['mes' => $mes, 'total' => $porMes[$mes] ?? 0.0];
        }

        $this->success(
            [
                'periodo' => [
                    'anio' => $anio,
                    'mes' => (int) $hoy->format('n'),
                    'inicio' => $inicioFecha,
                    'fin' => $finFecha,
                ],
                'ingresos_mes' => $ingresos,
                'egresos_mes' => $egresos,
                'saldo' => round($ingresos - $egresos, 2),
                'ventas_mes' => $ventasMes,
                'ventas_anual' => $ventasAnual,
                'movimientos_recientes' => array_map(static fn (array $fila): array => [
                    'movimiento_id' => (int) $fila['movimiento_id'],
                    'fecha' => $fila['fecha'],
                    'tipo' => $fila['tipo'],
                    'descripcion' => $fila['descripcion'],
                    'monto' => (float) $fila['monto'],
                ], $movimientos),
            ],
            'Dashboard obtenido correctamente.'
        );
    }
}
