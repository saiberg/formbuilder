<?php
/**
 * API REST - Sistema de Formularios Dinámicos
 */

// Iniciar output buffering para capturar cualquier salida no deseada
ob_start();

// Configurar manejo de errores ANTES de cualquier otra cosa
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Establecer Content-Type desde el inicio
header('Content-Type: application/json; charset=utf-8');

// Función para manejar errores fatales
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
});

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/cors.php';
require_once __DIR__ . '/config/logger.php';

// Obtener la ruta de la petición
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = trim($path, '/');
$pathParts = explode('/', $path);

// Buscar 'api' en la URL
$apiIndex = array_search('api', $pathParts);
if ($apiIndex !== false) {
    $pathParts = array_slice($pathParts, $apiIndex + 1);
}

// Determinar el controlador
$controllerName = null;
if (count($pathParts) > 0 && !empty($pathParts[0])) {
    $controllerName = ucfirst($pathParts[0]) . 'Controller';
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint no encontrado']);
    exit();
}

// Cargar el controlador
$controllerFile = __DIR__ . '/controllers/' . $controllerName . '.php';

if (!file_exists($controllerFile)) {
    http_response_code(404);
    echo json_encode(['error' => 'Controlador no encontrado']);
    exit();
}

require_once $controllerFile;

// Instanciar y ejecutar el controlador
try {
    $controller = new $controllerName();
    if (method_exists($controller, 'handleRequest')) {
        $controller->handleRequest();
    } else {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Método handleRequest no encontrado']);
    }
} catch (Exception $e) {
    Logger::error('Error en API: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor'
    ], JSON_UNESCAPED_UNICODE);
} catch (Error $e) {
    Logger::error('Error fatal en API: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor'
    ], JSON_UNESCAPED_UNICODE);
}
