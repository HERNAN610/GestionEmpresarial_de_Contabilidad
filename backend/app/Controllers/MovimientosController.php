<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\MovimientoModel;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use PDOException;
use RuntimeException;
use stdClass;

final class MovimientosController extends Controller
{
    private const PAYMENT_METHODS = [
        'Efectivo',
        'Transferencias',
        'Pagos móviles',
        'Tarjetas',
    ];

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
            $movimientos = $model->getAll($user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['movimientos' => $movimientos],
            'Movimientos obtenidos correctamente.'
        );
    }

    public function show(string $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $movementId = $this->parseId($id);
        if ($movementId === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $movement = $model->getById($movementId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($movement === null) {
            $this->error('No se encontró el movimiento solicitado.', 404);
            return;
        }

        $this->success(
            ['movimiento' => $movement],
            'Movimiento obtenido correctamente.'
        );
    }

    public function categories(string $tipo): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        if (!in_array($tipo, ['ingreso', 'egreso'], true)) {
            $this->error('El tipo de categoría no es válido.', 422);
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $categories = $model->getCategories($user['empresa_id'], $tipo);
        } catch (InvalidArgumentException | PDOException $exception) {
            if ($exception instanceof InvalidArgumentException) {
                $this->error($exception->getMessage(), 422);
                return;
            }

            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['categorias' => $categories],
            'Categorías obtenidas correctamente.'
        );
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

        $data = $this->validateMovementData($input);
        if ($data === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $movementId = $model->create([
                'empresa_id' => $user['empresa_id'],
                'usuario_id' => $user['usuario_id'],
                ...$data,
            ]);
            $movement = $model->getById($movementId, $user['empresa_id']);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage(), 422);
            return;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage(), 409);
            return;
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($movement === null) {
            Logger::error('El movimiento creado no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro del movimiento.', 500);
            return;
        }

        $this->success(
            ['movimiento' => $movement],
            'Movimiento registrado correctamente.',
            201
        );
    }

    public function update(string $id): void
    {
        $user = $this->requireAuthenticatedUser(true);
        if ($user === null) {
            return;
        }

        $movementId = $this->parseId($id);
        if ($movementId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateMovementData($input);
        if ($data === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $model->update($movementId, $user['empresa_id'], [
                'empresa_id' => $user['empresa_id'],
                'usuario_id' => $user['usuario_id'],
                ...$data,
            ]);
            $movement = $model->getById($movementId, $user['empresa_id']);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage(), 422);
            return;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage(), 409);
            return;
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($movement === null) {
            $this->error('No se encontró el movimiento solicitado.', 404);
            return;
        }

        $this->success(
            ['movimiento' => $movement],
            'Movimiento actualizado correctamente.'
        );
    }

    public function destroy(string $id): void
    {
        $user = $this->requireAuthenticatedUser(true);
        if ($user === null) {
            return;
        }

        $movementId = $this->parseId($id);
        if ($movementId === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $deleted = $model->delete($movementId, $user['empresa_id']);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage(), 409);
            return;
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if (!$deleted) {
            $this->error('No se encontró el movimiento solicitado.', 404);
            return;
        }

        $this->success(
            ['movimiento_id' => $movementId],
            'Movimiento eliminado correctamente.'
        );
    }

    private function requireAuthenticatedUser(bool $write = false): ?array
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return null;
        }

        $roleId = $user['rol_id'];
        if (!Permissions::canAccessModule($roleId, 'movimientos')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return null;
        }

        if ($write && !Permissions::canWriteModule($roleId, 'movimientos')) {
            $this->error('Su rol solo permite consultar este módulo.', 403);
            return null;
        }

        return $user;
    }

    private function createModel(): ?MovimientoModel
    {
        try {
            return new MovimientoModel(Database::getConnection());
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
            $this->error('El identificador del movimiento no es válido.', 400);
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

        return get_object_vars($decoded);
    }

    private function validateMovementData(array $input): ?array
    {
        $allowedFields = [
            'categoria_id',
            'tipo',
            'descripcion',
            'monto',
            'fecha',
            'metodo_pago',
        ];

        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $requiredFields = [
            'categoria_id',
            'tipo',
            'monto',
            'fecha',
            'metodo_pago',
        ];
        if (array_diff($requiredFields, array_keys($input)) !== []) {
            $this->error(
                'La solicitud no contiene todos los campos requeridos.',
                422
            );
            return null;
        }

        if (
            !is_int($input['categoria_id'])
            || $input['categoria_id'] <= 0
        ) {
            $this->error(
                'El campo categoria_id debe ser un entero positivo.',
                422
            );
            return null;
        }

        if (!in_array($input['tipo'], ['ingreso', 'egreso'], true)) {
            $this->error('El tipo debe ser ingreso o egreso.', 422);
            return null;
        }

        if (
            (!is_int($input['monto']) && !is_float($input['monto']))
            || !is_finite((float) $input['monto'])
            || round((float) $input['monto'], 2) <= 0
        ) {
            $this->error('El monto debe ser mayor que cero.', 422);
            return null;
        }

        if (
            !is_string($input['fecha'])
            || !$this->isValidDate($input['fecha'])
        ) {
            $this->error('La fecha no es válida.', 422);
            return null;
        }

        $descripcion = $input['descripcion'] ?? null;
        if (
            $descripcion !== null
            && (
                !is_string($descripcion)
                || mb_strlen(trim($descripcion), 'UTF-8') > 200
            )
        ) {
            $this->error(
                'La descripción no puede superar 200 caracteres.',
                422
            );
            return null;
        }

        if (
            !is_string($input['metodo_pago'])
            || !in_array($input['metodo_pago'], self::PAYMENT_METHODS, true)
        ) {
            $this->error(
                'El método de pago no es válido.',
                422
            );
            return null;
        }

        return [
            'categoria_id' => $input['categoria_id'],
            'tipo' => $input['tipo'],
            'descripcion' => $descripcion === null
                ? null
                : trim($descripcion),
            'monto' => round((float) $input['monto'], 2),
            'fecha' => $input['fecha'],
            'metodo_pago' => $input['metodo_pago'],
        ];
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
            'Error en el módulo de movimientos: ' . $exception->getMessage()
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
