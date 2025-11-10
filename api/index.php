<?php
/**
 * API REST - Sistema de Formularios Dinámicos
 */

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
        echo json_encode(['error' => 'Método handleRequest no encontrado']);
    }
} catch (Exception $e) {
    Logger::error('Error en API: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}
?>

