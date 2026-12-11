<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\ProductoModel;
use PDOException;
use RuntimeException;

final class ProductosController extends Controller
{
    public function index(): void
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        if (
            !Permissions::canReadProductsForSales($user['rol_id'])
            && !Permissions::canReadProductsForPurchases($user['rol_id'])
        ) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return;
        }

        try {
            $productos = (new ProductoModel(Database::getConnection()))
                ->getAll($user['empresa_id']);
        } catch (PDOException | RuntimeException $exception) {
            Logger::error(
                'No se pudo consultar la lista de productos: '
                . $exception->getMessage()
            );
            $this->error(
                'No se pudo completar la operación en la base de datos.',
                503
            );
            return;
        }

        $this->success(
            ['productos' => $productos],
            'Productos obtenidos correctamente.'
        );
    }
}
