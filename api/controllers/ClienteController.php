<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Cliente.php';

class ClienteController extends BaseController {
    private $model;
    
    public function __construct() {
        $this->model = new Cliente();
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
        
        // Todos los endpoints requieren autenticación
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            $this->sendError('No autenticado', 401);
            return;
        }
        
        // Endpoints especiales que permiten acceso a admin para obtener su cliente
        if ($method === 'GET' && count($pathParts) > 1 && is_numeric($pathParts[1])) {
            $idcliente = (int)$pathParts[1];
            // Si es admin y está consultando su propio cliente, permitir
            if ($user['IdRole'] == 1 && isset($user['idcliente']) && $user['idcliente'] == $idcliente) {
                $this->getById($idcliente);
                return;
            }
        }
        
        // Solo superuser (IdRole = 3) puede acceder a clientes
        if ($user['IdRole'] != 3) {
            $this->sendError('No tiene permisos para gestionar clientes', 403);
            return;
        }
        
        switch ($method) {
            case 'GET':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->getById((int)$pathParts[1]);
                } else {
                    $this->getAll();
                }
                break;
            case 'POST':
                $this->create();
                break;
            case 'PUT':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->update((int)$pathParts[1]);
                } else {
                    $this->sendError('ID requerido', 400);
                }
                break;
            case 'DELETE':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->delete((int)$pathParts[1]);
                } else {
                    $this->sendError('ID requerido', 400);
                }
                break;
            default:
                $this->sendError('Método no permitido', 405);
        }
    }
    
    private function getAll() {
        try {
            $clientes = $this->model->getAll();
            $this->sendResponse(['success' => true, 'data' => $clientes]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 500);
        }
    }
    
    private function getById($id) {
        try {
            $cliente = $this->model->getById($id);
            if ($cliente) {
                $this->sendResponse(['success' => true, 'data' => $cliente]);
            } else {
                $this->sendError('Cliente no encontrado', 404);
            }
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 500);
        }
    }
    
    private function create() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                $this->sendError('Datos inválidos', 400);
                return;
            }
            
            // Validar campos requeridos
            if (!isset($input['rutcliente']) || !isset($input['nombre'])) {
                $this->sendError('RUT y nombre son requeridos', 400);
                return;
            }
            
            $cliente = $this->model->create($input);
            
            $this->sendResponse(['success' => true, 'data' => $cliente], 201);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 500);
        }
    }
    
    private function update($id) {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                $this->sendError('Datos inválidos', 400);
                return;
            }
            
            $cliente = $this->model->update($id, $input);
            $this->sendResponse(['success' => true, 'data' => $cliente]);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 500);
        }
    }
    
    private function delete($id) {
        try {
            $this->model->delete($id);
            $this->sendResponse(['success' => true, 'message' => 'Cliente eliminado correctamente']);
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), 500);
        }
    }
}
?>
