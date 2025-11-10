<?php
/**
 * Configuración CORS
 */
header('Access-Control-Allow-Origin: ' . CORS_ALLOW_ORIGIN);
header('Access-Control-Allow-Methods: ' . CORS_ALLOW_METHODS);
header('Access-Control-Allow-Headers: ' . CORS_ALLOW_HEADERS);
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>

