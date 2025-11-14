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
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            $this->sendError('No autenticado', 401);
            return;
        }
        
        switch ($method) {
            case 'GET':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->getById((int)$pathParts[1], $user);
                } else {
                    $this->getAll($user);
                }
                break;
            case 'POST':
                $this->create($user);
                break;
            case 'PUT':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->update((int)$pathParts[1], $user);
                } else {
                    $this->sendError('ID requerido', 400);
                }
                break;
            case 'DELETE':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->delete((int)$pathParts[1], $user);
                } else {
                    $this->sendError('ID requerido', 400);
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
                        'idcliente' => isset($usuario['idcliente']) ? $usuario['idcliente'] : null,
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
    
    private function getAll($user) {
        try {
            // Si es administrador (IdRole = 1), solo mostrar usuarios de su mismo cliente
            // Si es superuser (IdRole = 3), mostrar todos los usuarios
            $idcliente = null;
            if ($user['IdRole'] == 1) {
                // Administrador: solo usuarios de su cliente
                $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
                if (!$idcliente) {
                    $this->sendError('No se puede determinar el cliente del usuario', 403);
                    return;
                }
            } elseif ($user['IdRole'] != 3) {
                // Usuario normal: no tiene acceso
                $this->sendError('No tiene permisos para ver usuarios', 403);
                return;
            }
            
            $usuarios = $this->model->getAll($idcliente);
            $this->sendResponse(['success' => true, 'data' => $usuarios]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function getById($id, $user) {
        try {
            $usuario = $this->model->getById($id);
            if (!$usuario) {
                $this->sendError('Usuario no encontrado', 404);
                return;
            }
            
            // Si es administrador (IdRole = 1), solo puede ver usuarios de su mismo cliente
            if ($user['IdRole'] == 1) {
                $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
                if (!$idcliente || $usuario['idcliente'] != $idcliente) {
                    $this->sendError('No tiene permisos para ver este usuario', 403);
                    return;
                }
            } elseif ($user['IdRole'] != 3) {
                // Usuario normal: no tiene acceso
                $this->sendError('No tiene permisos para ver usuarios', 403);
                return;
            }
            
            $this->sendResponse(['success' => true, 'data' => $usuario]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function create($user) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['owner']) || !isset($input['clave'])) {
            $this->sendError('Owner y contraseña son requeridos', 400);
            return;
        }
        
        // Validar permisos según rol
        if ($user['IdRole'] == 1) {
            // Administrador: solo puede crear usuarios de su mismo cliente y con rol "usuario"
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if (!$idcliente) {
                $this->sendError('No se puede determinar el cliente del usuario', 403);
                return;
            }
            
            // Forzar el cliente del administrador
            $input['idcliente'] = $idcliente;
            
            // Solo puede crear usuarios con rol "usuario" (IdRole = 2)
            if (isset($input['IdRole']) && $input['IdRole'] != 2) {
                $this->sendError('Solo puede crear usuarios con rol "Usuario"', 403);
                return;
            }
            $input['IdRole'] = 2; // Forzar rol usuario
        } elseif ($user['IdRole'] != 3) {
            // Usuario normal: no tiene acceso
            $this->sendError('No tiene permisos para crear usuarios', 403);
            return;
        }
        
        try {
            $usuario = $this->model->create($input);
            $this->sendResponse(['success' => true, 'data' => $usuario], 201);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 400);
        }
    }
    
    private function update($id, $user) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            $this->sendError('Datos inválidos', 400);
            return;
        }
        
        // Obtener el usuario actual para validar permisos
        $usuarioActual = $this->model->getById($id);
        if (!$usuarioActual) {
            $this->sendError('Usuario no encontrado', 404);
            return;
        }
        
        // Validar permisos según rol
        if ($user['IdRole'] == 1) {
            // Administrador: solo puede editar usuarios de su mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if (!$idcliente || $usuarioActual['idcliente'] != $idcliente) {
                $this->sendError('No tiene permisos para editar este usuario', 403);
                return;
            }
            
            // No puede cambiar el cliente
            if (isset($input['idcliente']) && $input['idcliente'] != $idcliente) {
                $this->sendError('No puede cambiar el cliente del usuario', 403);
                return;
            }
            // Forzar el cliente del administrador
            $input['idcliente'] = $idcliente;
            
            // Solo puede asignar rol "usuario" (IdRole = 2)
            if (isset($input['IdRole']) && $input['IdRole'] != 2) {
                $this->sendError('Solo puede asignar rol "Usuario"', 403);
                return;
            }
            // Si no se especifica, mantener el rol actual (pero debe ser usuario)
            if (!isset($input['IdRole'])) {
                $input['IdRole'] = $usuarioActual['IdRole'];
            }
            if ($input['IdRole'] != 2) {
                $this->sendError('Solo puede asignar rol "Usuario"', 403);
                return;
            }
        } elseif ($user['IdRole'] != 3) {
            // Usuario normal: no tiene acceso
            $this->sendError('No tiene permisos para editar usuarios', 403);
            return;
        }
        
        try {
            $usuario = $this->model->update($id, $input);
            $this->sendResponse(['success' => true, 'data' => $usuario]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 400);
        }
    }
    
    private function delete($id, $user) {
        try {
            // Obtener el usuario para validar permisos
            $usuarioActual = $this->model->getById($id);
            if (!$usuarioActual) {
                $this->sendError('Usuario no encontrado', 404);
                return;
            }
            
            // Validar permisos según rol
            if ($user['IdRole'] == 1) {
                // Administrador: solo puede desactivar usuarios de su mismo cliente
                $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
                if (!$idcliente || $usuarioActual['idcliente'] != $idcliente) {
                    $this->sendError('No tiene permisos para desactivar este usuario', 403);
                    return;
                }
            } elseif ($user['IdRole'] != 3) {
                // Usuario normal: no tiene acceso
                $this->sendError('No tiene permisos para desactivar usuarios', 403);
                return;
            }
            
            $this->model->delete($id);
            $this->sendResponse(['success' => true, 'mensaje' => 'Usuario desactivado']);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 400);
        }
    }
}
?>

