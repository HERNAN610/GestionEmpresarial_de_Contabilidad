<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Models\DatabaseTestModel;
use RuntimeException;

final class HealthController extends Controller
{
    public function health(): void
    {
        $this->success(['status' => 'ok'], 'Backend funcionando.');
    }

    public function testDatabase(): void
    {
        try {
            $model = new DatabaseTestModel(Database::getConnection());
            $databaseName = $model->getDatabaseName();
        } catch (RuntimeException $exception) {
            Logger::error('No se pudo comprobar la conexión MySQL: ' . $exception->getMessage());
            $this->error('No se pudo conectar con la base de datos.', 503);
            return;
        }

        if ($databaseName === null) {
            Logger::error('La consulta de prueba no devolvió una base de datos seleccionada.');
            $this->error('La conexión no tiene una base de datos seleccionada.', 503);
            return;
        }

        $this->success(
            ['database_name' => $databaseName],
            'Conexión a MySQL exitosa.'
        );
    }
}
