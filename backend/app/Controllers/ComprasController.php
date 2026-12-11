<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\CompraModel;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use PDOException;
use RuntimeException;
use stdClass;

final class ComprasController extends Controller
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
            $compras = $model->getAll($user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['compras' => $compras],
            'Compras obtenidas correctamente.'
        );
    }

    public function show(string $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $compraId = $this->parseId($id);
        if ($compraId === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $compra = $model->getById($compraId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($compra === null) {
            $this->error('No se encontró la compra solicitada.', 404);
            return;
        }

        $this->success(['compra' => $compra], 'Compra obtenida correctamente.');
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

        $data = $this->validatePurchaseData($input);
        if ($data === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $compraId = $model->create([
                'empresa_id' => $user['empresa_id'],
                'usuario_id' => $user['usuario_id'],
                ...$data,
            ]);
            $compra = $model->getById($compraId, $user['empresa_id']);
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

        if ($compra === null) {
            Logger::error('La compra creada no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro de la compra.', 500);
            return;
        }

        $this->success(
            ['compra' => $compra],
            'Compra registrada correctamente.',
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
        if (!Permissions::canAccessModule($roleId, 'compras')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return null;
        }

        if ($write && !Permissions::canWriteModule($roleId, 'compras')) {
            $this->error('Su rol solo permite consultar este módulo.', 403);
            return null;
        }

        return $user;
    }

    private function createModel(): ?CompraModel
    {
        try {
            return new CompraModel(Database::getConnection());
        } catch (PDOException | RuntimeException $exception) {
            Logger::error(
                'No se pudo conectar con la base de datos: '
                . $exception->getMessage()
            );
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
            $this->error('El identificador de la compra no es válido.', 400);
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
            $this->error(
                'El cuerpo de la solicitud no contiene JSON válido.',
                400
            );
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

    private function validatePurchaseData(array $input): ?array
    {
        $allowedFields = [
            'proveedor_id',
            'fecha_compra',
            'tipo_pago',
            'fecha_vencimiento',
            'detalles',
        ];

        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $requiredFields = [
            'proveedor_id',
            'fecha_compra',
            'tipo_pago',
            'detalles',
        ];
        if (array_diff($requiredFields, array_keys($input)) !== []) {
            $this->error(
                'La solicitud no contiene todos los campos requeridos.',
                422
            );
            return null;
        }

        $proveedorId = $input['proveedor_id'];
        if (!is_int($proveedorId) || $proveedorId <= 0) {
            $this->error('El proveedor_id debe ser un entero positivo.', 422);
            return null;
        }

        $fechaCompra = $input['fecha_compra'];
        if (!is_string($fechaCompra) || !$this->isValidDate($fechaCompra)) {
            $this->error('La fecha de compra no es válida.', 422);
            return null;
        }

        $tipoPago = $input['tipo_pago'];
        if (
            !is_string($tipoPago)
            || !in_array($tipoPago, ['contado', 'credito'], true)
        ) {
            $this->error(
                'El tipo de pago debe ser contado o credito.',
                422
            );
            return null;
        }

        $fechaVencimiento = $input['fecha_vencimiento'] ?? null;
        if ($tipoPago === 'credito') {
            if (
                !is_string($fechaVencimiento)
                || !$this->isValidDate($fechaVencimiento)
            ) {
                $this->error(
                    'La fecha de vencimiento es obligatoria para compras al crédito.',
                    422
                );
                return null;
            }

            if ($fechaVencimiento < $fechaCompra) {
                $this->error(
                    'La fecha de vencimiento no puede ser anterior a la fecha de compra.',
                    422
                );
                return null;
            }
        } elseif (array_key_exists('fecha_vencimiento', $input)) {
            $this->error(
                'La fecha de vencimiento solo aplica a compras al crédito.',
                422
            );
            return null;
        }

        $detalles = $input['detalles'];
        if (
            !is_array($detalles)
            || $detalles === []
            || !array_is_list($detalles)
        ) {
            $this->error('Los detalles deben ser una lista no vacía.', 422);
            return null;
        }

        $productIds = [];

        foreach ($detalles as $detalle) {
            if (
                !is_array($detalle)
                || array_diff(
                    array_keys($detalle),
                    ['producto_id', 'cantidad']
                ) !== []
                || array_diff(
                    ['producto_id', 'cantidad'],
                    array_keys($detalle)
                ) !== []
                || !is_int($detalle['producto_id'])
                || $detalle['producto_id'] <= 0
                || !is_int($detalle['cantidad'])
                || $detalle['cantidad'] <= 0
            ) {
                $this->error(
                    'Cada detalle debe incluir un producto_id y una cantidad '
                    . 'enteros positivos.',
                    422
                );
                return null;
            }

            if (isset($productIds[$detalle['producto_id']])) {
                $this->error(
                    'No se puede agregar el mismo producto más de una vez.',
                    422
                );
                return null;
            }

            $productIds[$detalle['producto_id']] = true;
        }

        $data = [
            'proveedor_id' => $proveedorId,
            'fecha_compra' => $fechaCompra,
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
        Logger::error(
            'Error en el módulo de compras: ' . $exception->getMessage()
        );
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0
            ? 409
            : 503;
        $message = $status === 409
            ? 'La operación entra en conflicto con datos existentes.'
            : 'No se pudo completar la operación en la base de datos.';
        $this->error($message, $status);
    }
}
