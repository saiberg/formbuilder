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
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }
            
            $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[0])), true);
            $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
            $signature = str_replace(['-', '_'], ['+', '/'], $parts[2]);
            
            if (!$header || !$payload) {
                return false;
            }
            
            // Verificar expiración
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return false;
            }
            
            // Verificar firma
            $expectedSignature = hash_hmac('sha256', $parts[0] . "." . $parts[1], JWT_SECRET, true);
            $expectedSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($expectedSignature));
            
            if ($signature !== $expectedSignature) {
                return false;
            }
            
            return $payload;
        } catch (Exception $e) {
            Logger::error('Error al validar JWT: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener usuario autenticado desde token
     */
    protected function getAuthenticatedUser() {
        $token = null;
        
        // Intentar obtener headers de diferentes formas
        $headers = array();
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } else {
            // Fallback para servidores que no soportan getallheaders()
            foreach ($_SERVER as $name => $value) {
                if (substr($name, 0, 5) == 'HTTP_') {
                    $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
                }
            }
        }
        
        // Buscar Authorization header
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $authHeader = $headers['authorization'];
        } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } else {
            $authHeader = null;
        }
        
        if ($authHeader && preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            $token = $matches[1];
        }
        
        // Fallback: buscar en GET
        if (!$token && isset($_GET['token'])) {
            $token = $_GET['token'];
        }
        
        if (!$token) {
            Logger::error('No se encontró token en la petición');
            return null;
        }
        
        return $this->validateJWT($token);
    }
}
