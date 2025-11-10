<?php
// Configuración de la aplicación

define('API_BASE_PATH', '/sistema-formularios/api/');
define('API_VERSION', '1.0.0');

define('APP_NAME', 'Sistema de Formularios Dinámicos');
define('APP_DESCRIPTION', 'API REST para gestión de formularios dinámicos');

define('DEBUG_MODE', true);

define('CORS_ALLOW_ORIGIN', '*');
define('CORS_ALLOW_METHODS', 'GET, POST, PUT, DELETE, OPTIONS');
define('CORS_ALLOW_HEADERS', 'Content-Type, Authorization, X-Requested-With');

define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

define('LOG_ENABLED', true);
define('LOG_FILE', __DIR__ . '/../logs/api.log');

define('JWT_SECRET', 'formbuilder_secret_key_2024_change_in_production');
define('JWT_EXPIRATION', 86400); // 24 horas
?>

