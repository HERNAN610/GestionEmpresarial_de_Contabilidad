<?php
declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\EmpresaController;
use App\Controllers\AuthController;
use App\Controllers\UsuarioController;
use App\Controllers\InformeController;
use App\Controllers\EstadisticaController;
use App\Controllers\DashboardController;
use App\Core\Router;

$router = new Router();
$healthController = new HealthController();
$empresaController = new EmpresaController();
$authController = new AuthController();
$usuarioController = new UsuarioController();
$informeController = new InformeController();
$estadisticaController = new EstadisticaController();
$dashboardController = new DashboardController();

$router->get('/api/health', [$healthController, 'health']);
$router->get('/api/test-db', [$healthController, 'testDatabase']);
$router->get('/api/auth/csrf', [$authController, 'csrf']);
$router->post('/api/auth/login', [$authController, 'login']);
$router->get('/api/auth/me', [$authController, 'me']);
$router->post('/api/auth/logout', [$authController, 'logout']);
$router->get('/api/empresas', [$empresaController, 'index']);
$router->get('/api/empresas/{id}', [$empresaController, 'show']);
$router->post('/api/empresas', [$empresaController, 'store']);
$router->put('/api/empresas/{id}', [$empresaController, 'update']);
$router->delete('/api/empresas/{id}', [$empresaController, 'destroy']);

$router->get('/api/usuarios/roles', [$usuarioController, 'roles']);
$router->get('/api/usuarios', [$usuarioController, 'index']);
$router->get('/api/usuarios/{id}', [$usuarioController, 'show']);
$router->post('/api/usuarios', [$usuarioController, 'store']);
$router->put('/api/usuarios/{id}/estado', [$usuarioController, 'updateEstado']);
$router->put('/api/usuarios/{id}', [$usuarioController, 'update']);

$router->get('/api/informes/catalogos', [$informeController, 'catalogos']);
$router->get('/api/informes/ventas/{id}', [$informeController, 'detalleVenta']);
$router->get('/api/informes/compras/{id}', [$informeController, 'detalleCompra']);
$router->get('/api/informes/{tipo}', [$informeController, 'index']);

$router->get('/api/estadisticas', [$estadisticaController, 'index']);

$router->get('/api/dashboard', [$dashboardController, 'index']);

return $router;
