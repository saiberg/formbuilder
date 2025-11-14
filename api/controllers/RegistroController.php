<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Registro.php';
require_once __DIR__ . '/../models/Formulario.php';

class RegistroController extends BaseController {
    private $model;
    private $formularioModel;
    
    public function __construct() {
        $this->model = new Registro();
        $this->formularioModel = new Formulario();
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
            
            if ($pathParts[2] === 'estadisticas') {
                $this->getEstadisticas($idformulario, $user);
                return;
            }
        }
        
        // Endpoints estándar
        switch ($method) {
            case 'GET':
                // /api/registro/detalle/{idregistro} - obtener un registro específico
                if (count($pathParts) > 2 && $pathParts[1] === 'detalle' && is_numeric($pathParts[2])) {
                    $this->getById((int)$pathParts[2], $user);
                }
                // /api/registro/{idformulario} - obtener todos los registros de un formulario
                else if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->getByFormulario((int)$pathParts[1], $user);
                } else {
                    $this->sendError('ID de formulario o registro requerido', 400);
                }
                break;
            case 'POST':
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->create((int)$pathParts[1], $user);
                } else {
                    $this->sendError('ID de formulario requerido', 400);
                }
                break;
            case 'PUT':
                // /api/registro/{idregistro} - actualizar un registro
                if (count($pathParts) > 1 && is_numeric($pathParts[1])) {
                    $this->update((int)$pathParts[1], $user);
                } else {
                    $this->sendError('ID de registro requerido', 400);
                }
                break;
            default:
                $this->sendError('Método no permitido', 405);
        }
    }
    
    private function getByFormulario($idformulario, $user) {
        $formulario = $this->formularioModel->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede ver todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->formularioModel->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        try {
            $registros = $this->model->getRegistrosByFormulario($idformulario);
            
            // Los usuarios pueden ver todos los registros de su cliente (no se filtra aquí)
            // La restricción de edición se maneja en el frontend y en el método update()
            
            // Obtener datos de cada registro
            foreach ($registros as &$registro) {
                $registro['datos_maestro'] = $this->model->getDatosMaestro($registro['idregistro']);
                $registrosDetalle = $this->model->getRegistrosDetalle($registro['idregistro']);
                
                foreach ($registrosDetalle as &$detalle) {
                    $detalle['datos'] = $this->model->getDatosDetalle($detalle['idregistro_detalle']);
                }
                
                $registro['registros_detalle'] = $registrosDetalle;
            }
            
            $this->sendResponse(['success' => true, 'data' => $registros]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function getById($idregistro, $user) {
        try {
            // Obtener registro maestro
            require_once __DIR__ . '/../config/database.php';
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM registros_maestro WHERE idregistro = ?");
            $stmt->execute([$idregistro]);
            $registro = $stmt->fetch();
            
            if (!$registro) {
                $this->sendError('Registro no encontrado', 404);
                return;
            }
            
            // Verificar que el formulario pertenece al mismo cliente
            $formulario = $this->formularioModel->getById($registro['idformulario']);
            if (!$formulario) {
                $this->sendError('No autorizado', 403);
                return;
            }
            
            // Superuser puede ver todos los registros
            if ($user['IdRole'] != 3) {
                $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
                if ($idcliente && !$this->formularioModel->belongsToCliente($registro['idformulario'], $idcliente)) {
                    $this->sendError('No autorizado', 403);
                    return;
                }
            }
            
            // Los usuarios pueden ver todos los registros de su cliente
            // La restricción de edición se maneja en el método update()
            
            $registro['datos_maestro'] = $this->model->getDatosMaestro($idregistro);
            $registrosDetalle = $this->model->getRegistrosDetalle($idregistro);
            
            foreach ($registrosDetalle as &$detalle) {
                $detalle['datos'] = $this->model->getDatosDetalle($detalle['idregistro_detalle']);
            }
            
            $registro['registros_detalle'] = $registrosDetalle;
            
            $this->sendResponse(['success' => true, 'data' => $registro]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function create($idformulario, $user) {
        $formulario = $this->formularioModel->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede ver todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->formularioModel->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['datos_maestro'])) {
            $this->sendError('Datos maestro requeridos', 400);
            return;
        }
        
        try {
            // Crear registro maestro
            $idregistro = $this->model->createRegistroMaestro($idformulario, $user['iduser']);
            
            // Guardar datos maestro
            $this->model->saveDatosMaestro($idregistro, $input['datos_maestro']);
            
            // Crear registros detalle si existen
            if (isset($input['registros_detalle']) && is_array($input['registros_detalle'])) {
                foreach ($input['registros_detalle'] as $detalle) {
                    $idregistro_detalle = $this->model->createRegistroDetalle($idregistro);
                    if (isset($detalle['datos'])) {
                        $this->model->saveDatosDetalle($idregistro_detalle, $detalle['datos']);
                    }
                }
            }
            
            // Obtener registro completo
            $registro = $this->model->getRegistrosByFormulario($idformulario);
            $registro = array_filter($registro, function($r) use ($idregistro) {
                return $r['idregistro'] == $idregistro;
            });
            $registro = reset($registro);
            
            $registro['datos_maestro'] = $this->model->getDatosMaestro($idregistro);
            $registrosDetalle = $this->model->getRegistrosDetalle($idregistro);
            
            foreach ($registrosDetalle as &$detalle) {
                $detalle['datos'] = $this->model->getDatosDetalle($detalle['idregistro_detalle']);
            }
            
            $registro['registros_detalle'] = $registrosDetalle;
            
            $this->sendResponse(['success' => true, 'data' => $registro], 201);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function update($idregistro, $user) {
        // Verificar que el registro existe
        require_once __DIR__ . '/../config/database.php';
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM registros_maestro WHERE idregistro = ?");
        $stmt->execute([$idregistro]);
        $registro = $stmt->fetch();
        
        if (!$registro) {
            $this->sendError('Registro no encontrado', 404);
            return;
        }
        
        // Verificar que el formulario pertenece al mismo cliente
        $formulario = $this->formularioModel->getById($registro['idformulario']);
        if (!$formulario) {
            $this->sendError('No autorizado', 403);
            return;
        }
        
        // Superuser puede editar todos los registros
        if ($user['IdRole'] != 3) {
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->formularioModel->belongsToCliente($registro['idformulario'], $idcliente)) {
                $this->sendError('No autorizado', 403);
                return;
            }
        }
        
        // Si es usuario (no admin ni superuser), verificar que el registro le pertenece
        $idRole = isset($user['IdRole']) ? $user['IdRole'] : 2;
        if ($idRole != 1 && $idRole != 3 && $registro['iduser'] != $user['iduser']) {
            $this->sendError('Solo puede editar sus propios registros', 403);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['datos_maestro'])) {
            $this->sendError('Datos maestro requeridos', 400);
            return;
        }
        
        try {
            // Actualizar datos maestro
            $this->model->updateDatosMaestro($idregistro, $input['datos_maestro']);
            
            // Eliminar registros detalle existentes
            $this->model->deleteRegistrosDetalle($idregistro);
            
            // Crear nuevos registros detalle si existen
            if (isset($input['registros_detalle']) && is_array($input['registros_detalle'])) {
                foreach ($input['registros_detalle'] as $detalle) {
                    $idregistro_detalle = $this->model->createRegistroDetalle($idregistro);
                    if (isset($detalle['datos'])) {
                        $this->model->saveDatosDetalle($idregistro_detalle, $detalle['datos']);
                    }
                }
            }
            
            // Obtener registro actualizado
            $registroActualizado = $this->model->getRegistrosByFormulario($registro['idformulario']);
            $registroActualizado = array_filter($registroActualizado, function($r) use ($idregistro) {
                return $r['idregistro'] == $idregistro;
            });
            $registroActualizado = reset($registroActualizado);
            
            $registroActualizado['datos_maestro'] = $this->model->getDatosMaestro($idregistro);
            $registrosDetalle = $this->model->getRegistrosDetalle($idregistro);
            
            foreach ($registrosDetalle as &$detalle) {
                $detalle['datos'] = $this->model->getDatosDetalle($detalle['idregistro_detalle']);
            }
            
            $registroActualizado['registros_detalle'] = $registrosDetalle;
            
            $this->sendResponse(['success' => true, 'data' => $registroActualizado]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
    
    private function getEstadisticas($idformulario, $user) {
        $formulario = $this->formularioModel->getById($idformulario);
        
        if (!$formulario) {
            $this->sendError('Formulario no encontrado', 404);
            return;
        }
        
        // Superuser puede ver todos los formularios
        if ($user['IdRole'] != 3) {
            // Verificar que el formulario pertenece al mismo cliente
            $idcliente = isset($user['idcliente']) ? $user['idcliente'] : null;
            if ($idcliente && !$this->formularioModel->belongsToCliente($idformulario, $idcliente)) {
                $this->sendError('Formulario no encontrado', 404);
                return;
            }
        }
        
        try {
            $estadisticas = $this->model->getEstadisticas($idformulario);
            $this->sendResponse(['success' => true, 'data' => $estadisticas]);
        } catch (Exception $e) {
            $this->sendError('Error: ' . $e->getMessage(), 500);
        }
    }
}
?>

