<?php
declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\EmpresaController;
use App\Controllers\AuthController;
use App\Controllers\VentasController;
use App\Controllers\ClientesController;
use App\Controllers\ProductosController;
use App\Core\Router;

$router = new Router();
$healthController = new HealthController();
$empresaController = new EmpresaController();
$authController = new AuthController();
$ventasController = new VentasController();
$clientesController = new ClientesController();
$productosController = new ProductosController();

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
$router->get('/api/ventas', [$ventasController, 'index']);
$router->get('/api/ventas/{id}', [$ventasController, 'show']);
$router->post('/api/ventas', [$ventasController, 'store']);
$router->get('/api/clientes', [$clientesController, 'index']);
$router->get('/api/productos', [$productosController, 'index']);

return $router;
