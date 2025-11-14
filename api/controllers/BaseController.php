<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/logger.php';

class BaseController {
    protected $startTime;
    
    protected function sendResponse($data, $statusCode = 200) {
        // Limpiar cualquier output buffer previo
        while (ob_get_level()) {
            ob_end_clean();
        }
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    protected function sendError($message, $statusCode = 400) {
        // Limpiar cualquier output buffer previo
        while (ob_get_level()) {
            ob_end_clean();
        }
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => $message
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    /**
     * Generar JWT token
     */
    protected function generateJWT($usuario) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'iduser' => $usuario['iduser'],
            'idcliente' => isset($usuario['idcliente']) ? $usuario['idcliente'] : null,
            'owner' => $usuario['owner'],
            'NombreUsuario' => isset($usuario['NombreUsuario']) ? $usuario['NombreUsuario'] : null,
            'IdRole' => isset($usuario['IdRole']) ? $usuario['IdRole'] : null,
            'max_campos_maestro' => isset($usuario['max_campos_maestro']) ? $usuario['max_campos_maestro'] : 10,
            'max_campos_detalle' => isset($usuario['max_campos_detalle']) ? $usuario['max_campos_detalle'] : 20,
            'iat' => time(),
            'exp' => time() + JWT_EXPIRATION
        ]);
        
        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, JWT_SECRET, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }
    
    /**
     * Validar JWT token
     */
    protected function validateJWT($token) {
        try {
            // Limpiar el token de espacios en blanco
            $token = trim($token);
            
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                Logger::error('Token JWT no tiene 3 partes. Partes encontradas: ' . count($parts));
                return false;
            }
            
            // Decodificar con padding correcto
            $headerBase64 = str_replace(['-', '_'], ['+', '/'], $parts[0]);
            $payloadBase64 = str_replace(['-', '_'], ['+', '/'], $parts[1]);
            
            // Agregar padding si es necesario
            $headerBase64 = $this->addBase64Padding($headerBase64);
            $payloadBase64 = $this->addBase64Padding($payloadBase64);
            
            $header = json_decode(base64_decode($headerBase64), true);
            $payload = json_decode(base64_decode($payloadBase64), true);
            $signature = str_replace(['-', '_'], ['+', '/'], $parts[2]);
            
            if (!$header || !$payload) {
                Logger::error('Error al decodificar header o payload del JWT');
                return false;
            }
            
            // Verificar expiración
            if (isset($payload['exp'])) {
                $currentTime = time();
                if ($payload['exp'] < $currentTime) {
                    Logger::error('Token JWT expirado. Exp: ' . $payload['exp'] . ', Actual: ' . $currentTime);
                    return false;
                }
            }
            
            // Verificar firma
            $expectedSignature = hash_hmac('sha256', $parts[0] . "." . $parts[1], JWT_SECRET, true);
            $expectedSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($expectedSignature));
            
            // La firma recibida ya está en formato base64url, comparar directamente
            $receivedSignature = str_replace(['+', '/', '='], ['-', '_', ''], $parts[2]);
            
            if ($receivedSignature !== $expectedSignature) {
                Logger::error('Firma JWT no coincide. Esperada: ' . substr($expectedSignature, 0, 20) . '..., Recibida: ' . substr($receivedSignature, 0, 20) . '...');
                return false;
            }
            
            return $payload;
        } catch (Exception $e) {
            Logger::error('Error al validar JWT: ' . $e->getMessage() . ' - Stack: ' . $e->getTraceAsString());
            return false;
        }
    }
    
    /**
     * Agregar padding a base64 si es necesario
     */
    private function addBase64Padding($data) {
        $padding = 4 - (strlen($data) % 4);
        if ($padding !== 4) {
            $data .= str_repeat('=', $padding);
        }
        return $data;
    }
    
    /**
     * Obtener usuario autenticado desde token
     */
    protected function getAuthenticatedUser() {
        $token = null;
        $authHeader = null;
        
        // Método 1: Intentar con apache_request_headers() (más confiable en Apache)
        if (function_exists('apache_request_headers')) {
            $apacheHeaders = apache_request_headers();
            if ($apacheHeaders) {
                // Buscar en diferentes variaciones de mayúsculas/minúsculas
                foreach ($apacheHeaders as $key => $value) {
                    if (strtolower($key) === 'authorization') {
                        $authHeader = $value;
                        break;
                    }
                }
            }
        }
        
        // Método 2: Intentar con getallheaders() si está disponible
        if (!$authHeader && function_exists('getallheaders')) {
            $headers = getallheaders();
            if ($headers) {
                if (isset($headers['Authorization'])) {
                    $authHeader = $headers['Authorization'];
                } elseif (isset($headers['authorization'])) {
                    $authHeader = $headers['authorization'];
                } else {
                    // Buscar case-insensitive
                    foreach ($headers as $key => $value) {
                        if (strtolower($key) === 'authorization') {
                            $authHeader = $value;
                            break;
                        }
                    }
                }
            }
        }
        
        // Método 3: Intentar desde $_SERVER directamente
        if (!$authHeader) {
            if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
            } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                // Algunos servidores con mod_rewrite pasan el header aquí
                $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
            } else {
                // Fallback: construir desde $_SERVER manualmente
                foreach ($_SERVER as $name => $value) {
                    if (strtoupper($name) === 'HTTP_AUTHORIZATION') {
                        $authHeader = $value;
                        break;
                    }
                }
            }
        }
        
        // Método 4: Intentar leer desde php://input (último recurso)
        if (!$authHeader && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = file_get_contents('php://input');
            if ($input) {
                $data = json_decode($input, true);
                if (isset($data['token'])) {
                    $token = $data['token'];
                }
            }
        }
        
        // Extraer token del header Authorization
        if ($authHeader) {
            // Intentar diferentes formatos
            if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
                $token = trim($matches[1]);
            } elseif (preg_match('/Token\s+(\S+)/i', $authHeader, $matches)) {
                $token = trim($matches[1]);
            } elseif (preg_match('/(\S+)/', $authHeader, $matches)) {
                // Si no tiene prefijo, asumir que es el token directamente
                $token = trim($matches[1]);
            }
        }
        
        // Fallback: buscar en GET
        if (!$token && isset($_GET['token'])) {
            $token = $_GET['token'];
        }
        
        if (!$token) {
            // Log detallado para debugging
            $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'UNKNOWN';
            $allHeaders = function_exists('getallheaders') ? getallheaders() : array();
            $allHeadersKeys = is_array($allHeaders) ? array_keys($allHeaders) : array();
            
            $debugInfo = array(
                'method' => $method,
                'has_apache_request_headers' => function_exists('apache_request_headers'),
                'has_getallheaders' => function_exists('getallheaders'),
                'HTTP_AUTHORIZATION' => isset($_SERVER['HTTP_AUTHORIZATION']) ? 'SET' : 'NOT SET',
                'REDIRECT_HTTP_AUTHORIZATION' => isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) ? 'SET' : 'NOT SET',
                'all_headers_keys' => $allHeadersKeys
            );
            Logger::error('No se encontró token en la petición. Debug: ' . json_encode($debugInfo));
            return null;
        }
        
        // Limpiar el token de espacios y caracteres especiales
        $token = trim($token);
        
        return $this->validateJWT($token);
    }
}
