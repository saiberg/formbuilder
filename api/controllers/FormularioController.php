<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Formulario.php';
require_once __DIR__ . '/../models/CampoFormulario.php';
require_once __DIR__ . '/../config/database.php';

class FormularioController extends BaseController {
    private $model;
    private $campoModel;
    
    public function __construct() {
        $this->model = new Formulario();
        $this->campoModel = new CampoFormulario();
    }
    
    public function handleRequest() {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            $this->sendError('No autenticado', 401);
            return;
        }
        
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $pathParts = explode('/', trim($path, '/'));
        
        $apiIndex = array_search('api', $pathParts);
        if ($apiIndex !== false) {
            $pathParts = array_slice($pathParts, $apiIndex + 1);
        }
        
        // Endpoints especiales
        if (count($pathParts) > 2) {
            $idformulario = (int)$pathParts[1];
            
            if ($pathParts[2] === 'campos-maestro') {
                $this->handleCamposMaestro($idformulario, $method, $user);
                return;
            }
            
            if ($pathParts[2] === 'campos-detalle') {
                $this->handleCamposDetalle($idformulario, $method, $user);
                return;
            }
            
            if ($pathParts[2] === 'estadisticas') {
                $this->getEstadisticas($idformulario);
                return;
            }
        }
        
        // Endpoints estándar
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
    
    private function getAll($user) {
        try {
            // Superuser (IdRole = 3) puede ver todos los formularios
            if ($user['IdRole'] == 3) {
                $db = Database::getInstance();
                $stmt = $db->prepare("SELECT * FROM formularios WHERE activo = 1 ORDER BY fecha_creacion DESC");
                $stmt->execute();
                $formularios = $stmt->fetchAll();
            } else {
                // Filtrar formularios por cliente (tanto admin como usuario ven solo formularios de su cliente)
                $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
                if ($idcliente) {
                    $formularios = $this->model->getAllByCliente($idcliente);
                } else {
                    // Fallback: si no hay idcliente, usar el método anterior
                    $formularios = $this->model->getAllByUser($user['iduser']);
                }
            }
            $this->sendResponse(['success' => true, 'data' => $formularios]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function getById($idformulario, $user) {
        try {
            $formulario = $this->model->getById($idformulario);
            
            if (!$formulario) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
            
            // Superuser puede ver todos los formularios
            if ($user['IdRole'] != 3) {
                // Verificar que el formulario pertenece al mismo cliente
                $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
                if ($idcliente && !$this->model->belongsToCliente($idformulario, $idcliente)) {
                    $this->sendError('Formulario no encontrado', 404);
                    return;
                }
            }
            
            // Obtener campos
            $camposMaestro = $this->campoModel->getCamposMaestro($idformulario);
            $camposDetalle = $this->campoModel->getCamposDetalle($idformulario);
            
            $formulario['campos_maestro'] = $camposMaestro;
            $formulario['campos_detalle'] = $camposDetalle;
            
            $this->sendResponse(['success' => true, 'data' => $formulario]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function create($user) {
        // Solo administradores y superusers pueden crear formularios
        $idRole = isset($user['IdRole']) ? $user['IdRole'] : 2;
        if ($idRole != 1 && $idRole != 3) {
            $this->sendError('No tiene permisos para crear formularios', 403);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['nombre'])) {
            $this->sendError('Nombre requerido', 400);
            return;
        }
        
        try {
            // Si es superuser y viene iduser en el input, usar ese
            // Si no, usar el iduser del usuario autenticado (comportamiento para administradores)
            if ($user['IdRole'] == 3 && isset($input['iduser'])) {
                // Superuser puede especificar el usuario dueño
                // Validar que el usuario existe
                require_once __DIR__ . '/../models/Usuario.php';
                $usuarioModel = new Usuario();
                $usuarioDueño = $usuarioModel->getById($input['iduser']);
                if (!$usuarioDueño) {
                    $this->sendError('El usuario especificado no existe', 400);
                    return;
                }
                $input['iduser'] = (int)$input['iduser'];
            } else {
                // Administrador: usar su propio iduser
                $input['iduser'] = $user['iduser'];
            }
            
            $id = $this->model->create($input);
            $formulario = $this->model->getById($id);
            $this->sendResponse(['success' => true, 'data' => $formulario], 201);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function update($idformulario, $user) {
        // Solo administradores y superusers pueden editar formularios
        $idRole = isset($user['IdRole']) ? $user['IdRole'] : 2;
        if ($idRole != 1 && $idRole != 3) {
            $this->sendError('No tiene permisos para editar formularios', 403);
            return;
        }
        
        $formulario = $this->model->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede editar todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->model->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['nombre'])) {
            $this->sendError('Nombre requerido', 400);
            return;
        }
        
        try {
            $this->model->update($idformulario, $input);
            $formulario = $this->model->getById($idformulario);
            $this->sendResponse(['success' => true, 'data' => $formulario]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function delete($idformulario, $user) {
        // Solo administradores y superusers pueden eliminar formularios
        $idRole = isset($user['IdRole']) ? $user['IdRole'] : 2;
        if ($idRole != 1 && $idRole != 3) {
            $this->sendError('No tiene permisos para eliminar formularios', 403);
            return;
        }
        
        $formulario = $this->model->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede eliminar todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->model->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        try {
            $this->model->delete($idformulario);
            $this->sendResponse(['success' => true, 'mensaje' => 'Formulario eliminado']);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function handleCamposMaestro($idformulario, $method, $user) {
        // Solo administradores y superusers pueden gestionar campos
        $idRole = isset($user['IdRole']) ? $user['IdRole'] : 2;
        if ($idRole != 1 && $idRole != 3) {
            $this->sendError('No tiene permisos para gestionar campos', 403);
            return;
        }
        
        $formulario = $this->model->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede gestionar campos de todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->model->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        // Verificar límite de campos
        $totalCampos = $this->campoModel->countCamposMaestro($idformulario);
        if ($totalCampos >= $user['max_campos_maestro']) {
            $this->sendError('Límite de campos maestro alcanzado', 400);
            return;
        }
        
        switch ($method) {
            case 'GET':
                $campos = $this->campoModel->getCamposMaestro($idformulario);
                $this->sendResponse(['success' => true, 'data' => $campos]);
                break;
            case 'POST':
                $input = json_decode(file_get_contents('php://input'), true);
                if (!$input || !isset($input['nombre_campo']) || !isset($input['etiqueta']) || !isset($input['tipo_campo'])) {
                    $this->sendError('Datos incompletos', 400);
                    return;
                }
                $input['idformulario'] = $idformulario;
                $id = $this->campoModel->createCampoMaestro($input);
                $this->sendResponse(['success' => true, 'id' => $id], 201);
                break;
            case 'DELETE':
                if (isset($_GET['idcampo'])) {
                    $this->campoModel->deleteCampoMaestro((int)$_GET['idcampo']);
                    $this->sendResponse(['success' => true]);
                } else {
                    $this->sendError('ID requerido', 400);
                }
                break;
            default:
                $this->sendError('Método no permitido', 405);
        }
    }
    
    private function handleCamposDetalle($idformulario, $method, $user) {
        // Solo administradores y superusers pueden gestionar campos
        $idRole = isset($user['IdRole']) ? $user['IdRole'] : 2;
        if ($idRole != 1 && $idRole != 3) {
            $this->sendError('No tiene permisos para gestionar campos', 403);
            return;
        }
        
        $formulario = $this->model->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede gestionar campos de todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->model->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        // Verificar límite de campos
        $totalCampos = $this->campoModel->countCamposDetalle($idformulario);
        if ($totalCampos >= $user['max_campos_detalle']) {
            $this->sendError('Límite de campos detalle alcanzado', 400);
            return;
        }
        
        switch ($method) {
            case 'GET':
                $campos = $this->campoModel->getCamposDetalle($idformulario);
                $this->sendResponse(['success' => true, 'data' => $campos]);
                break;
            case 'POST':
                $input = json_decode(file_get_contents('php://input'), true);
                if (!$input || !isset($input['nombre_campo']) || !isset($input['etiqueta']) || !isset($input['tipo_campo'])) {
                    $this->sendError('Datos incompletos', 400);
                    return;
                }
                $input['idformulario'] = $idformulario;
                $id = $this->campoModel->createCampoDetalle($input);
                $this->sendResponse(['success' => true, 'id' => $id], 201);
                break;
            case 'DELETE':
                if (isset($_GET['idcampo'])) {
                    $this->campoModel->deleteCampoDetalle((int)$_GET['idcampo']);
                    $this->sendResponse(['success' => true]);
                } else {
                    $this->sendError('ID requerido', 400);
                }
                break;
            default:
                $this->sendError('Método no permitido', 405);
        }
    }
    
    private function getEstadisticas($idformulario) {
        require_once __DIR__ . '/../models/Registro.php';
        $registroModel = new Registro();
        
        try {
            $estadisticas = $registroModel->getEstadisticas($idformulario);
            $this->sendResponse(['success' => true, 'data' => $estadisticas]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
}
?>

