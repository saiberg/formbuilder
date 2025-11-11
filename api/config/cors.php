<?php
/**
 * Configuración CORS
 */
// Solo establecer headers si no se han establecido ya
if (!headers_sent()) {
    header('Access-Control-Allow-Origin: ' . CORS_ALLOW_ORIGIN);
    header('Access-Control-Allow-Methods: ' . CORS_ALLOW_METHODS);
    header('Access-Control-Allow-Headers: ' . CORS_ALLOW_HEADERS);
    // No establecer Content-Type aquí, se establece en index.php antes
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
