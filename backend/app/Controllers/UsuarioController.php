<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Middleware\SessionMiddleware;
use App\Models\UsuarioModel;
use JsonException;
use PDOException;
use stdClass;

final class UsuarioController extends Controller
{
    private const ADMIN_ROLE_ID = 1;

    public function index(): void
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        if (!Permissions::canAccessModule($user['rol_id'], 'usuarios')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return;
        }

        $empresaId = $this->isAdministrador($user) ? null : $user['empresa_id'];

        try {
            $usuarios = (new UsuarioModel(Database::getConnection()))->getAll($empresaId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar la lista de usuarios: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(['usuarios' => $usuarios], 'Usuarios obtenidos correctamente.');
    }

    public function roles(): void
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        if (!Permissions::canAccessModule($user['rol_id'], 'usuarios')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return;
        }

        try {
            $roles = (new UsuarioModel(Database::getConnection()))->getRoles();
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar el catálogo de roles: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(['roles' => $roles], 'Roles obtenidos correctamente.');
    }

    public function store(): void
    {
        $actor = $this->authorizeWrite();
        if ($actor === null) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateUserData($input, true);
        if ($data === null) {
            return;
        }

        $esAdmin = $this->isAdministrador($actor);
        $empresaId = $this->resolveEmpresaId($data, $actor, $esAdmin);
        if ($empresaId === null) {
            return;
        }

        if ($data['rol_id'] === self::ADMIN_ROLE_ID && !$esAdmin) {
            $this->error('No tiene permiso para asignar el rol Administrador.', 403);
            return;
        }

        try {
            $model = new UsuarioModel(Database::getConnection());
            if (!$model->roleExists($data['rol_id'])) {
                $this->error('El rol seleccionado no existe.', 422);
                return;
            }
            if (!$model->companyExists($empresaId)) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }
            if ($model->correoExists($data['correo'])) {
                $this->error('Ya existe un usuario registrado con ese correo.', 409);
                return;
            }

            $usuarioId = $model->create([
                'empresa_id' => $empresaId,
                'rol_id' => $data['rol_id'],
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'correo' => $data['correo'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'estado' => $data['estado'],
                'fecha_registro' => date('Y-m-d H:i:s'),
            ]);
            $usuario = $model->getById($usuarioId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo registrar el usuario: ' . $exception->getMessage());
            $this->databaseError($exception, 'Ya existe un usuario registrado con ese correo.');
            return;
        }

        if ($usuario === null) {
            Logger::error('El usuario registrado no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro del usuario.', 500);
            return;
        }

        $this->success(['usuario' => $usuario], 'Usuario registrado correctamente.', 201);
    }

    public function changeStatus(string $id): void
    {
        $actor = $this->authorizeWrite();
        if ($actor === null) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $usuarioId = $this->parseId($id);
        if ($usuarioId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        if (
            array_diff(array_keys($input), ['estado']) !== []
            || !isset($input['estado'])
            || !is_string($input['estado'])
            || !in_array($input['estado'], ['activo', 'inactivo'], true)
        ) {
            $this->error('El estado debe ser "activo" o "inactivo".', 422);
            return;
        }
        $nuevoEstado = $input['estado'];
        $esAdmin = $this->isAdministrador($actor);

        try {
            $model = new UsuarioModel(Database::getConnection());
            $actual = $model->getById($usuarioId);
            if ($actual === null) {
                $this->error('No se encontró el usuario solicitado.', 404);
                return;
            }

            if (!$esAdmin && (int) $actual['empresa_id'] !== $actor['empresa_id']) {
                $this->error('No tiene permiso para cambiar el estado de usuarios de otra empresa.', 403);
                return;
            }

            $estadoActual = (string) $actual['estado'];
            if ($estadoActual === $nuevoEstado) {
                $etiqueta = $nuevoEstado === 'activo' ? 'activo' : 'inactivo';
                $this->error('El usuario ya está ' . $etiqueta . '.', 409);
                return;
            }

            if ($nuevoEstado === 'inactivo' && $usuarioId === $actor['usuario_id']) {
                $this->error('No puede desactivar su propia cuenta.', 409);
                return;
            }

            if (
                $nuevoEstado === 'inactivo'
                && (int) $actual['rol_id'] === self::ADMIN_ROLE_ID
                && $model->countActiveAdmins($usuarioId) === 0
            ) {
                $this->error('No se puede dejar al sistema sin al menos un Administrador activo.', 409);
                return;
            }

            if (!$model->updateStatus($usuarioId, $estadoActual, $nuevoEstado)) {
                $this->error(
                    'El estado del usuario cambió mientras se procesaba la solicitud. Actualice la lista e inténtelo de nuevo.',
                    409
                );
                return;
            }

            $usuario = $model->getById($usuarioId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo cambiar el estado del usuario: ' . $exception->getMessage());
            $this->databaseError($exception, 'No se pudo cambiar el estado del usuario.');
            return;
        }

        if ($usuario === null) {
            $this->error('No se encontró el usuario solicitado.', 404);
            return;
        }

        $mensaje = $nuevoEstado === 'inactivo'
            ? 'Usuario desactivado correctamente.'
            : 'Usuario reactivado correctamente.';
        $this->success(['usuario' => $usuario], $mensaje);
    }

    public function update(string $id): void
    {
        $actor = $this->authorizeWrite();
        if ($actor === null) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $usuarioId = $this->parseId($id);
        if ($usuarioId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateUserData($input, false);
        if ($data === null) {
            return;
        }

        $esAdmin = $this->isAdministrador($actor);

        try {
            $model = new UsuarioModel(Database::getConnection());
            $actual = $model->getById($usuarioId);
            if ($actual === null) {
                $this->error('No se encontró el usuario solicitado.', 404);
                return;
            }

            if (!$esAdmin && (int) $actual['empresa_id'] !== $actor['empresa_id']) {
                $this->error('No tiene permiso para modificar usuarios de otra empresa.', 403);
                return;
            }

            $empresaId = $this->resolveEmpresaId($data, $actor, $esAdmin);
            if ($empresaId === null) {
                return;
            }

            if ($data['rol_id'] === self::ADMIN_ROLE_ID && !$esAdmin) {
                $this->error('No tiene permiso para asignar el rol Administrador.', 403);
                return;
            }

            if (!$model->roleExists($data['rol_id'])) {
                $this->error('El rol seleccionado no existe.', 422);
                return;
            }
            if (!$model->companyExists($empresaId)) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }
            if ($model->correoExists($data['correo'], $usuarioId)) {
                $this->error('Ya existe otro usuario registrado con ese correo.', 409);
                return;
            }

            if ($usuarioId === $actor['usuario_id'] && $data['estado'] === 'inactivo') {
                $this->error('No puede desactivar su propia cuenta.', 409);
                return;
            }

            $eraAdminActivo = (int) $actual['rol_id'] === self::ADMIN_ROLE_ID
                && (string) $actual['estado'] === 'activo';
            $seraAdminActivo = $data['rol_id'] === self::ADMIN_ROLE_ID
                && $data['estado'] === 'activo';
            if ($eraAdminActivo && !$seraAdminActivo && $model->countActiveAdmins($usuarioId) === 0) {
                $this->error('No se puede dejar al sistema sin al menos un Administrador activo.', 409);
                return;
            }

            $update = [
                'empresa_id' => $empresaId,
                'rol_id' => $data['rol_id'],
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'correo' => $data['correo'],
                'estado' => $data['estado'],
            ];
            if (array_key_exists('password', $data)) {
                $update['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            $model->update($usuarioId, $update);
            $usuario = $model->getById($usuarioId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo actualizar el usuario: ' . $exception->getMessage());
            $this->databaseError($exception, 'Ya existe otro usuario registrado con ese correo.');
            return;
        }

        if ($usuario === null) {
            $this->error('No se encontró el usuario solicitado.', 404);
            return;
        }

        $this->success(['usuario' => $usuario], 'Usuario actualizado correctamente.');
    }

    private function databaseError(PDOException $exception, string $conflictMessage): void
    {
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
        $this->error(
            $status === 409 ? $conflictMessage : 'No se pudo completar la operación en la base de datos.',
            $status
        );
    }

    private function authorizeWrite(): ?array
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return null;
        }

        if (!Permissions::canAccessModule($user['rol_id'], 'usuarios')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return null;
        }

        if (!Permissions::canWriteModule($user['rol_id'], 'usuarios')) {
            $this->error('Su rol solo permite consultar este módulo.', 403);
            return null;
        }

        return $user;
    }

    private function isAdministrador(array $user): bool
    {
        return Permissions::getAccessMode($user['rol_id']) === 'full';
    }

    private function resolveEmpresaId(array $data, array $actor, bool $esAdmin): ?int
    {
        if (!$esAdmin) {
            return $actor['empresa_id'];
        }

        $empresaId = $data['empresa_id'] ?? null;
        if (!is_int($empresaId)) {
            $this->error('La empresa es obligatoria y debe ser válida.', 422);
            return null;
        }

        return $empresaId;
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
        );

        if ($id === false) {
            $this->error('El identificador del usuario no es válido.', 400);
            return null;
        }

        return $id;
    }

    private function readJsonInput(): ?array
    {
        $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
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
        } catch (JsonException $exception) {
            $this->error('El cuerpo de la solicitud no contiene JSON válido.', 400);
            return null;
        }

        if (!$decoded instanceof stdClass) {
            $this->error('El cuerpo JSON debe ser un objeto.', 400);
            return null;
        }

        return get_object_vars($decoded);
    }

    private function validateUserData(array $input, bool $requirePassword): ?array
    {
        $allowedFields = ['empresa_id', 'rol_id', 'nombres', 'apellidos', 'correo', 'estado', 'password'];
        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $nombres = $input['nombres'] ?? null;
        if (!is_string($nombres) || trim($nombres) === '') {
            $this->error('El nombre del usuario es obligatorio.', 422);
            return null;
        }
        $nombres = trim($nombres);
        if (mb_strlen($nombres, 'UTF-8') > 100) {
            $this->error('El nombre del usuario no puede superar 100 caracteres.', 422);
            return null;
        }

        $apellidos = $input['apellidos'] ?? null;
        if ($apellidos !== null && !is_string($apellidos)) {
            $this->error('Los apellidos deben ser texto.', 422);
            return null;
        }
        $apellidos = $apellidos === null ? null : trim($apellidos);
        if ($apellidos === '') {
            $apellidos = null;
        }
        if ($apellidos !== null && mb_strlen($apellidos, 'UTF-8') > 100) {
            $this->error('Los apellidos no pueden superar 100 caracteres.', 422);
            return null;
        }

        $correo = $input['correo'] ?? null;
        if (!is_string($correo) || trim($correo) === '') {
            $this->error('El correo es obligatorio.', 422);
            return null;
        }
        $correo = trim($correo);
        if (
            mb_strlen($correo, 'UTF-8') > 100
            || filter_var($correo, FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->error('El correo no tiene un formato válido.', 422);
            return null;
        }

        $rolId = filter_var(
            $input['rol_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($rolId === false) {
            $this->error('El rol es obligatorio y debe ser válido.', 422);
            return null;
        }

        $estado = $input['estado'] ?? 'activo';
        if (!is_string($estado) || !in_array($estado, ['activo', 'inactivo'], true)) {
            $this->error('El estado debe ser "activo" o "inactivo".', 422);
            return null;
        }

        $data = [
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'correo' => $correo,
            'rol_id' => $rolId,
            'estado' => $estado,
        ];

        if (array_key_exists('empresa_id', $input)) {
            $empresaId = filter_var(
                $input['empresa_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
            );
            if ($empresaId === false) {
                $this->error('La empresa no es válida.', 422);
                return null;
            }
            $data['empresa_id'] = $empresaId;
        }

        if (array_key_exists('password', $input)) {
            $password = $input['password'];
            if (!is_string($password) || $password === '') {
                $this->error('La contraseña no puede estar vacía.', 422);
                return null;
            }
            if (strlen($password) < 8 || strlen($password) > 4096) {
                $this->error('La contraseña debe tener entre 8 y 4096 caracteres.', 422);
                return null;
            }
            $data['password'] = $password;
        } elseif ($requirePassword) {
            $this->error('La contraseña es obligatoria.', 422);
            return null;
        }

        return $data;
    }
}
