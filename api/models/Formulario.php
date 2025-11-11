<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/logger.php';

class Formulario {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtener todos los formularios de un usuario
     */
    public function getAllByUser($iduser) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM formularios WHERE iduser = ? AND activo = 1 ORDER BY fecha_creacion DESC");
            $stmt->execute([$iduser]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            Logger::error('Error al obtener formularios: ' . $e->getMessage());
            throw new Exception("Error al obtener formularios: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener todos los formularios de un cliente (a través de los usuarios del cliente)
     */
    public function getAllByCliente($idcliente) {
        try {
            $stmt = $this->db->prepare("SELECT f.* FROM formularios f 
                                       INNER JOIN usuarios u ON f.iduser = u.iduser 
                                       WHERE u.idcliente = ? AND f.activo = 1 
                                       ORDER BY f.fecha_creacion DESC");
            $stmt->execute([$idcliente]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            Logger::error('Error al obtener formularios por cliente: ' . $e->getMessage());
            throw new Exception("Error al obtener formularios por cliente: " . $e->getMessage());
        }
    }
    
    /**
     * Verificar que un formulario pertenece al mismo cliente que el usuario
     */
    public function belongsToCliente($idformulario, $idcliente) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM formularios f 
                                       INNER JOIN usuarios u ON f.iduser = u.iduser 
                                       WHERE f.idformulario = ? AND u.idcliente = ?");
            $stmt->execute([$idformulario, $idcliente]);
            $result = $stmt->fetch();
            return $result && $result['total'] > 0;
        } catch (PDOException $e) {
            Logger::error('Error al verificar pertenencia de formulario: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener formulario por ID
     */
    public function getById($idformulario) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM formularios WHERE idformulario = ?");
            $stmt->execute([$idformulario]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener formulario: " . $e->getMessage());
        }
    }
    
    /**
     * Crear nuevo formulario
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO formularios (iduser, nombre, descripcion, layout) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $data['iduser'],
                $data['nombre'],
                isset($data['descripcion']) ? $data['descripcion'] : null,
                isset($data['layout']) ? $data['layout'] : 'vertical'
            ]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al crear formulario: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar formulario
     */
    public function update($idformulario, $data) {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("UPDATE formularios SET nombre = ?, descripcion = ?, layout = ? WHERE idformulario = ?");
            $stmt->execute([
                $data['nombre'],
                isset($data['descripcion']) ? $data['descripcion'] : null,
                isset($data['layout']) ? $data['layout'] : 'vertical',
                $idformulario
            ]);
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al actualizar formulario: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar formulario (soft delete)
     */
    public function delete($idformulario) {
        try {
            $stmt = $this->db->prepare("UPDATE formularios SET activo = 0 WHERE idformulario = ?");
            $stmt->execute([$idformulario]);
            return true;
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar formulario: " . $e->getMessage());
        }
    }
}
?>

