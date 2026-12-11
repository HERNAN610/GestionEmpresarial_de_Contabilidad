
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

    /**
     * Lista usuarios según los permisos y el alcance de la empresa.
     */
    public function index(): void
    {
        $user = $this->requireReader();

        if ($user === null) {
            return;
        }

        $empresaId = $this->isAdministrador($user)
            ? null
            : (int) $user['empresa_id'];

        try {
            $usuarios = (new UsuarioModel(Database::getConnection()))
                ->getAll($empresaId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['usuarios' => $usuarios],
            'Usuarios obtenidos correctamente.'
        );
    }

    /**
     * Consulta individual de un usuario.
     */
    public function show(string $id): void
    {
        $user = $this->requireReader();

        if ($user === null) {
            return;
        }

        $usuarioId = $this->parseId($id);

        if ($usuarioId === null) {
            return;
        }

        $empresaId = $this->isAdministrador($user)
            ? null
            : (int) $user['empresa_id'];

        try {
            $usuario = (new UsuarioModel(Database::getConnection()))
                ->getById($usuarioId, $empresaId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($usuario === null) {
            $this->error('No se encontró el usuario solicitado.', 404);
            return;
        }

        $this->success(
            ['usuario' => $usuario],
            'Usuario obtenido correctamente.'
        );
    }

    /**
     * Catálogo de roles disponibles.
     */
    public function roles(): void
    {
        $user = $this->requireReader();

        if ($user === null) {
            return;
        }

        try {
            $roles = (new UsuarioModel(Database::getConnection()))
                ->getRoles();
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $payload = array_map(
            fn (array $role): array => [
                'rol_id' => (int) $role['rol_id'],
                'nombre' => $role['nombre'],
                'descripcion' => $role['descripcion'] ?? null,
                'asignable' => $this->isRoleAssignable(
                    $user,
                    (int) $role['rol_id']
                ),
            ],
            $roles
        );

        $this->success(
            ['roles' => $payload],
            'Roles obtenidos correctamente.'
        );
    }

    /**
     * Registra un usuario.
     */
    public function store(): void
    {
        $actor = $this->authorizeWrite();

        if ($actor === null) {
            return;
        }

        if (!$this->validateCsrf()) {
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

        if (!$this->isRoleAssignable($actor, $data['rol_id'])) {
            $this->error(
                'No tiene permiso para asignar el rol seleccionado.',
                403
            );
            return;
        }

        $esAdmin = $this->isAdministrador($actor);

        $empresaId = $this->resolveEmpresaId(
            $data,
            $actor,
            $esAdmin
        );

        if ($empresaId === null) {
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
                $this->error(
                    'Ya existe un usuario registrado con ese correo.',
                    409
                );
                return;
            }

            $usuarioId = $model->create([
                'empresa_id' => $empresaId,
                'rol_id' => $data['rol_id'],
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'correo' => $data['correo'],
                'password' => password_hash(
                    $data['password'],
                    PASSWORD_DEFAULT
                ),
                'estado' => $data['estado'],
            ]);

            $usuario = $model->getById($usuarioId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'Ya existe un usuario registrado con ese correo.'
            );
            return;
        }

        if ($usuario === null) {
            Logger::error(
                'El usuario registrado no pudo volver a consultarse.'
            );
            $this->error(
                'No se pudo completar el registro del usuario.',
                500
            );
            return;
        }

        $this->success(
            ['usuario' => $usuario],
            'Usuario registrado correctamente.',
            201
        );
    }

    /**
     * Cambia el estado de un usuario.
     */
    public function changeStatus(string $id): void
    {
        $actor = $this->authorizeWrite();

        if ($actor === null) {
            return;
        }

        if (!$this->validateCsrf()) {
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
            || !in_array(
                strtolower(trim($input['estado'])),
                ['activo', 'inactivo'],
                true
            )
        ) {
            $this->error(
                'El estado debe ser "activo" o "inactivo".',
                422
            );
            return;
        }

        $nuevoEstado = strtolower(trim($input['estado']));
        $esAdmin = $this->isAdministrador($actor);

        try {
            $model = new UsuarioModel(Database::getConnection());

            $actual = $model->getById($usuarioId);

            if ($actual === null) {
                $this->error('No se encontró el usuario solicitado.', 404);
                return;
            }

            if (
                !$esAdmin
                && (int) $actual['empresa_id'] !== (int) $actor['empresa_id']
            ) {
                $this->error(
                    'No tiene permiso para modificar usuarios de otra empresa.',
                    403
                );
                return;
            }

            $estadoActual = (string) $actual['estado'];

            if ($estadoActual === $nuevoEstado) {
                $this->error(
                    'El usuario ya tiene ese estado.',
                    409
                );
                return;
            }

            if (
                $nuevoEstado === 'inactivo'
                && (int) $actor['usuario_id'] === $usuarioId
            ) {
                $this->error(
                    'No puede desactivar su propia cuenta.',
                    409
                );
                return;
            }

            if (
                $nuevoEstado === 'inactivo'
                && (int) $actual['rol_id'] === self::ADMIN_ROLE_ID
                && $model->countActiveAdmins($usuarioId) === 0
            ) {
                $this->error(
                    'No se puede dejar al sistema sin al menos un Administrador activo.',
                    409
                );
                return;
            }

            if (
                !$model->updateStatus(
                    $usuarioId,
                    $estadoActual,
                    $nuevoEstado
                )
            ) {
                $this->error(
                    'El estado del usuario cambió mientras se procesaba la solicitud. Actualice la lista e inténtelo de nuevo.',
                    409
                );
                return;
            }

            $usuario = $model->getById($usuarioId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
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

    /**
     * Alias compatible con la ruta utilizada por Rivera.
     */
    public function updateEstado(string $id): void
    {
        $this->changeStatus($id);
    }

    /**
     * Actualiza los datos de un usuario.
     */
    public function update(string $id): void
    {
        $actor = $this->authorizeWrite();

        if ($actor === null) {
            return;
        }

        if (!$this->validateCsrf()) {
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

        if (!$this->isRoleAssignable($actor, $data['rol_id'])) {
            $this->error(
                'No tiene permiso para asignar el rol seleccionado.',
                403
            );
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

            if (
                !$esAdmin
                && (int) $actual['empresa_id'] !== (int) $actor['empresa_id']
            ) {
                $this->error(
                    'No tiene permiso para modificar usuarios de otra empresa.',
                    403
                );
                return;
            }

            if (!$model->roleExists($data['rol_id'])) {
                $this->error('El rol seleccionado no existe.', 422);
                return;
            }

            if (
                $model->correoExists($data['correo'], $usuarioId)
            ) {
                $this->error(
                    'Ya existe otro usuario registrado con ese correo.',
                    409
                );
                return;
            }

            $empresaId = $this->resolveEmpresaId(
                $data,
                $actor,
                $esAdmin
            );

            if ($empresaId === null) {
                return;
            }

            if (!$model->companyExists($empresaId)) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            if (
                $usuarioId === (int) $actor['usuario_id']
                && $data['estado'] === 'inactivo'
            ) {
                $this->error(
                    'No puede desactivar su propia cuenta.',
                    409
                );
                return;
            }

            $eraAdminActivo =
                (int) $actual['rol_id'] === self::ADMIN_ROLE_ID
                && $actual['estado'] === 'activo';

            $seraAdminActivo =
                $data['rol_id'] === self::ADMIN_ROLE_ID
                && $data['estado'] === 'activo';

            if (
                $eraAdminActivo
                && !$seraAdminActivo
                && $model->countActiveAdmins($usuarioId) === 0
            ) {
                $this->error(
                    'No se puede dejar al sistema sin al menos un Administrador activo.',
                    409
                );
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

            if ($data['password'] !== null) {
                $update['password'] = password_hash(
                    $data['password'],
                    PASSWORD_DEFAULT
                );
            }

            // Se valida previamente el alcance de empresa.
            $model->update($usuarioId, $update);

            $usuario = $model->getById($usuarioId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'Ya existe otro usuario registrado con ese correo.'
            );
            return;
        }

        if ($usuario === null) {
            $this->error('No se encontró el usuario solicitado.', 404);
            return;
        }

        $this->success(
            ['usuario' => $usuario],
            'Usuario actualizado correctamente.'
        );
    }

    private function requireReader(): ?array
    {
        $user = AuthMiddleware::requireAuthenticated();

        if ($user === null) {
            return null;
        }

        if (
            !Permissions::canAccessModule(
                $user['rol_id'],
                'usuarios'
            )
        ) {
            $this->error(
                'No tiene permiso para acceder a este módulo.',
                403
            );
            return null;
        }

        return $user;
    }

    private function authorizeWrite(): ?array
    {
        $user = $this->requireReader();

        if ($user === null) {
            return null;
        }

        if (
            !Permissions::canWriteModule(
                $user['rol_id'],
                'usuarios'
            )
        ) {
            $this->error(
                'Su rol solo permite consultar este módulo.',
                403
            );
            return null;
        }

        return $user;
    }

    private function isAdministrador(array $user): bool
    {
        return Permissions::getAccessMode($user['rol_id']) === 'full';
    }

    private function isRoleAssignable(
        array $user,
        int $roleId
    ): bool {
        return $this->isAdministrador($user)
            || $roleId !== self::ADMIN_ROLE_ID;
    }

    private function resolveEmpresaId(
        array $data,
        array $actor,
        bool $esAdmin
    ): ?int {
        if (!$esAdmin) {
            return (int) $actor['empresa_id'];
        }

        $empresaId = $data['empresa_id'] ?? null;

        if (!is_int($empresaId)) {
            $this->error(
                'La empresa es obligatoria y debe ser válida.',
                422
            );
            return null;
        }

        return $empresaId;
    }

    private function validateCsrf(): bool
    {
        if (
            !SessionMiddleware::validateCsrfToken(
                $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''
            )
        ) {
            $this->error(
                'La solicitud no superó la validación CSRF.',
                403
            );
            return false;
        }

        return true;
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647,
                ],
            ]
        );

        if ($id === false) {
            $this->error(
                'El identificador del usuario no es válido.',
                400
            );
            return null;
        }

        return $id;
    }

    private function readJsonInput(): ?array
    {
        $contentType = strtolower(
            trim(
                explode(
                    ';',
                    $_SERVER['CONTENT_TYPE'] ?? ''
                )[0]
            )
        );

        if ($contentType !== 'application/json') {
            $this->error(
                'El cuerpo de la solicitud debe ser JSON.',
                415
            );
            return null;
        }

        $body = file_get_contents('php://input');

        if ($body === false) {
            $this->error(
                'No se pudo leer el cuerpo de la solicitud.',
                400
            );
            return null;
        }

        try {
            $decoded = json_decode(
                $body,
                false,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            $this->error(
                'El cuerpo de la solicitud no contiene JSON válido.',
                400
            );
            return null;
        }

        if (!$decoded instanceof stdClass) {
            $this->error(
                'El cuerpo JSON debe ser un objeto.',
                400
            );
            return null;
        }

        return get_object_vars($decoded);
    }

    private function validateUserData(
        array $input,
        bool $requirePassword
    ): ?array {
        $allowedFields = [
            'empresa_id',
            'rol_id',
            'nombres',
            'apellidos',
            'correo',
            'estado',
            'password',
        ];

        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error(
                'La solicitud contiene campos no permitidos.',
                422
            );
            return null;
        }

        $nombres = $input['nombres'] ?? null;

        if (!is_string($nombres) || trim($nombres) === '') {
            $this->error(
                'El nombre del usuario es obligatorio.',
                422
            );
            return null;
        }

        $nombres = trim($nombres);

        if (mb_strlen($nombres, 'UTF-8') > 100) {
            $this->error(
                'El nombre del usuario no puede superar 100 caracteres.',
                422
            );
            return null;
        }

        $apellidos = $input['apellidos'] ?? null;

        if ($apellidos !== null && !is_string($apellidos)) {
            $this->error(
                'Los apellidos deben ser texto.',
                422
            );
            return null;
        }

        $apellidos = $apellidos === null
            ? null
            : trim($apellidos);

        if ($apellidos === '') {
            $apellidos = null;
        }

        if (
            $apellidos !== null
            && mb_strlen($apellidos, 'UTF-8') > 100
        ) {
            $this->error(
                'Los apellidos no pueden superar 100 caracteres.',
                422
            );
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
            $this->error(
                'El correo no tiene un formato válido.',
                422
            );
            return null;
        }

        $rolId = filter_var(
            $input['rol_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($rolId === false) {
            $this->error(
                'El rol es obligatorio y debe ser válido.',
                422
            );
            return null;
        }

        $estado = $input['estado'] ?? 'activo';

        if (
            !is_string($estado)
            || !in_array($estado, ['activo', 'inactivo'], true)
        ) {
            $this->error(
                'El estado debe ser "activo" o "inactivo".',
                422
            );
            return null;
        }

        $empresaId = null;

        if (array_key_exists('empresa_id', $input)) {
            $empresaId = filter_var(
                $input['empresa_id'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 2147483647,
                    ],
                ]
            );

            if ($empresaId === false) {
                $this->error('La empresa no es válida.', 422);
                return null;
            }
        }

        $password = $input['password'] ?? null;

        if ($password !== null && !is_string($password)) {
            $this->error(
                'La contraseña debe ser texto.',
                422
            );
            return null;
        }

        if ($requirePassword && ($password === null || $password === '')) {
            $this->error(
                'La contraseña es obligatoria.',
                422
            );
            return null;
        }

        if ($password !== null && $password !== '') {
            $length = strlen($password);

            if ($length < 8 || $length > 4096) {
                $this->error(
                    'La contraseña debe tener entre 8 y 4096 caracteres.',
                    422
                );
                return null;
            }
        } else {
            $password = null;
        }

        return [
            'empresa_id' => $empresaId,
            'rol_id' => (int) $rolId,
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'correo' => $correo,
            'estado' => $estado,
            'password' => $password,
        ];
    }

    private function databaseError(
        PDOException $exception,
        string $conflictMessage = 'La operación entra en conflicto con datos existentes.'
    ): void {
        Logger::error(
            'Error en el módulo de usuarios: ' . $exception->getMessage()
        );

        $status = strncmp(
            (string) $exception->getCode(),
            '23',
            2
        ) === 0 ? 409 : 503;

        $message = $status === 409
            ? $conflictMessage
            : 'No se pudo completar la operación en la base de datos.';

        $this->error($message, $status);
    }
}
