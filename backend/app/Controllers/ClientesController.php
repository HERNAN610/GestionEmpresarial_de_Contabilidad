<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\ClienteModel;
use PDOException;
use RuntimeException;

final class ClientesController extends Controller
{
    public function index(): void
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        if (!Permissions::canAccessModule($user['rol_id'], 'clientes')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return;
        }

        try {
            $clientes = (new ClienteModel(Database::getConnection()))
                ->getAll($user['empresa_id']);
        } catch (PDOException | RuntimeException $exception) {
            Logger::error(
                'No se pudo consultar la lista de clientes: '
                . $exception->getMessage()
            );
            $this->error(
                'No se pudo completar la operación en la base de datos.',
                503
            );
            return;
        }

        $this->success(
            ['clientes' => $clientes],
            'Clientes obtenidos correctamente.'
        );
    }
}
