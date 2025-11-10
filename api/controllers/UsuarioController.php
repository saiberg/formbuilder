<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Usuario.php';

class UsuarioController extends BaseController {
    private $model;
    
    public function __construct() {
        $this->model = new Usuario();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $pathParts = explode('/', trim($path, '/'));
        
        // Buscar 'api' en la URL
        $apiIndex = array_search('api', $pathParts);
        if ($apiIndex !== false) {
            $pathParts = array_slice($pathParts, $apiIndex + 1);
        }
        
        // Endpoints especiales
        if (count($pathParts) > 1) {
            if ($pathParts[1] === 'login') {
                $this->login();
                return;
            }
            if ($pathParts[1] === 'validate-token') {
                $this->validateToken();
                return;
            }
            if ($pathParts[1] === 'change-password') {
                $this->changePassword();
                return;
            }
        }
        
        // Endpoints estándar
        switch ($method) {
            case 'GET':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->getById((int)$pathParts[1]);
                } else {
                    $this->sendError('Endpoint no válido', 404);
                }
                break;
            default:
                $this->sendError('Método no permitido', 405);
        }
    }
    
    private function login() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['owner']) || !isset($input['clave'])) {
            $this->sendError('Datos inválidos', 400);
            return;
        }
        
        try {
            $usuario = $this->model->validateCredentials($input['owner'], $input['clave']);
            
            if ($usuario) {
                $token = $this->generateJWT($usuario);
                
                $this->sendResponse([
                    'success' => true,
                    'token' => $token,
                    'usuario' => [
                        'iduser' => $usuario['iduser'],
                        'owner' => $usuario['owner'],
                        'NombreUsuario' => $usuario['NombreUsuario'],
                        'IdRole' => $usuario['IdRole'],
                        'max_campos_maestro' => $usuario['max_campos_maestro'],
                        'max_campos_detalle' => $usuario['max_campos_detalle']
                    ]
                ]);
            } else {
                $this->sendError('Credenciales inválidas', 401);
            }
        } catch (Exception $e) {
            $this->sendError('Error en login: ' . $e->getMessage(), 500);
        }
    }
    
    private function validateToken() {
        $user = $this->getAuthenticatedUser();
        
        if ($user) {
            $usuario = $this->model->getById($user['iduser']);
            $this->sendResponse([
                'success' => true,
                'valid' => true,
                'usuario' => $usuario
            ]);
        } else {
            $this->sendError('Token inválido', 401);
        }
    }
    
    private function changePassword() {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            $this->sendError('No autenticado', 401);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['clave_actual']) || !isset($input['clave_nueva'])) {
            $this->sendError('Datos inválidos', 400);
            return;
        }
        
        try {
            $this->model->changePassword($user['iduser'], $input['clave_actual'], $input['clave_nueva']);
            $this->sendResponse(['success' => true, 'mensaje' => 'Contraseña actualizada']);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 400);
        }
    }
    
    private function getById($id) {
        try {
            $usuario = $this->model->getById($id);
            if ($usuario) {
                $this->sendResponse(['success' => true, 'data' => $usuario]);
            } else {
                $this->sendError('Usuario no encontrado', 404);
            }
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
}
?>

