<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\VentaModel;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use PDOException;
use RuntimeException;
use stdClass;

final class VentasController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $ventas = $model->getAll($user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['ventas' => $ventas],
            'Ventas obtenidas correctamente.'
        );
    }

    public function show(string $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $ventaId = $this->parseId($id);
        if ($ventaId === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $venta = $model->getById($ventaId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($venta === null) {
            $this->error('No se encontró la venta solicitada.', 404);
            return;
        }

        $this->success(['venta' => $venta], 'Venta obtenida correctamente.');
    }

    public function store(): void
    {
        $user = $this->requireAuthenticatedUser(true);
        if ($user === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateSaleData($input);
        if ($data === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $ventaId = $model->create([
                'empresa_id' => $user['empresa_id'],
                'usuario_id' => $user['usuario_id'],
                ...$data,
            ]);
            $venta = $model->getById($ventaId, $user['empresa_id']);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage(), 422);
            return;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage(), 422);
            return;
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($venta === null) {
            Logger::error('La venta creada no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro de la venta.', 500);
            return;
        }

        $this->success(
            ['venta' => $venta],
            'Venta registrada correctamente.',
            201
        );
    }

    private function requireAuthenticatedUser(bool $write = false): ?array
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return null;
        }

        $roleId = $user['rol_id'];
        if (!Permissions::canAccessModule($roleId, 'ventas')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return null;
        }

        if ($write && !Permissions::canWriteModule($roleId, 'ventas')) {
            $this->error('Su rol solo permite consultar este módulo.', 403);
            return null;
        }

        return $user;
    }

    private function createModel(): ?VentaModel
    {
        try {
            return new VentaModel(Database::getConnection());
        } catch (PDOException | RuntimeException $exception) {
            Logger::error('No se pudo conectar con la base de datos: ' . $exception->getMessage());
            $this->error('No se pudo conectar con la base de datos.', 503);
            return null;
        }
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('El identificador de la venta no es válido.', 400);
            return null;
        }

        return $id;
    }

    private function readJsonInput(): ?array
    {
        $contentType = strtolower(
            trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])
        );
        if ($contentType !== 'application/json') {
            $this->error('El cuerpo de la solicitud debe ser JSON.', 415);
            return null;
        }

        $body = file_get_contents('php://input');
        if ($body === false) {
            $this->error('No se pudo leer el cuerpo de la solicitud.', 400);
            return null;
        }

        try {
            $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->error('El cuerpo de la solicitud no contiene JSON válido.', 400);
            return null;
        }

        if (!$decoded instanceof stdClass) {
            $this->error('El cuerpo JSON debe ser un objeto.', 400);
            return null;
        }

        $input = get_object_vars($decoded);

        if (isset($input['detalles']) && is_array($input['detalles'])) {
            $input['detalles'] = array_map(
                static fn ($detail): mixed => $detail instanceof stdClass
                    ? get_object_vars($detail)
                    : $detail,
                $input['detalles']
            );
        }

        return $input;
    }

    private function validateSaleData(array $input): ?array
    {
        $allowedFields = [
            'cliente_id',
            'fecha_venta',
            'tipo_pago',
            'fecha_vencimiento',
            'detalles',
        ];

        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $requiredFields = [
            'cliente_id',
            'fecha_venta',
            'tipo_pago',
            'detalles',
        ];
        if (array_diff($requiredFields, array_keys($input)) !== []) {
            $this->error('La solicitud no contiene todos los campos requeridos.', 422);
            return null;
        }

        $clienteId = $input['cliente_id'];
        if (!is_int($clienteId) || $clienteId <= 0) {
            $this->error('El cliente_id debe ser un entero positivo.', 422);
            return null;
        }

        $fechaVenta = $input['fecha_venta'];
        if (!is_string($fechaVenta) || !$this->isValidDate($fechaVenta)) {
            $this->error('La fecha de venta no es válida.', 422);
            return null;
        }

        $tipoPago = $input['tipo_pago'];
        if (!is_string($tipoPago) || !in_array($tipoPago, ['contado', 'credito'], true)) {
            $this->error('El tipo de pago debe ser contado o credito.', 422);
            return null;
        }

        $fechaVencimiento = $input['fecha_vencimiento'] ?? null;
        if ($tipoPago === 'credito') {
            if (
                !is_string($fechaVencimiento)
                || !$this->isValidDate($fechaVencimiento)
            ) {
                $this->error(
                    'La fecha de vencimiento es obligatoria para ventas al crédito.',
                    422
                );
                return null;
            }

            if ($fechaVencimiento < $fechaVenta) {
                $this->error(
                    'La fecha de vencimiento no puede ser anterior a la fecha de venta.',
                    422
                );
                return null;
            }
        } elseif (array_key_exists('fecha_vencimiento', $input)) {
            $this->error(
                'La fecha de vencimiento solo aplica a ventas al crédito.',
                422
            );
            return null;
        }

        $detalles = $input['detalles'];
        if (!is_array($detalles) || $detalles === [] || !array_is_list($detalles)) {
            $this->error('Los detalles deben ser una lista no vacía.', 422);
            return null;
        }

        foreach ($detalles as $detalle) {
            if (
                !is_array($detalle)
                || array_diff(array_keys($detalle), ['producto_id', 'cantidad']) !== []
                || array_diff(['producto_id', 'cantidad'], array_keys($detalle)) !== []
                || !is_int($detalle['producto_id'])
                || $detalle['producto_id'] <= 0
                || !is_int($detalle['cantidad'])
                || $detalle['cantidad'] <= 0
            ) {
                $this->error(
                    'Cada detalle debe incluir un producto_id y una cantidad enteros positivos.',
                    422
                );
                return null;
            }
        }

        $data = [
            'cliente_id' => $clienteId,
            'fecha_venta' => $fechaVenta,
            'tipo_pago' => $tipoPago,
            'detalles' => $detalles,
        ];

        if ($tipoPago === 'credito') {
            $data['fecha_vencimiento'] = $fechaVencimiento;
        }

        return $data;
    }

    private function isValidDate(string $date): bool
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsedDate !== false
            && $parsedDate->format('Y-m-d') === $date
            && DateTimeImmutable::getLastErrors() === false;
    }

    private function databaseError(PDOException $exception): void
    {
        Logger::error('Error en el módulo de ventas: ' . $exception->getMessage());
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
        $message = $status === 409
            ? 'La operación entra en conflicto con datos existentes.'
            : 'No se pudo completar la operación en la base de datos.';
        $this->error($message, $status);
    }
}
