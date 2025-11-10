<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/logger.php';

class CampoFormulario {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtener campos maestro de un formulario
     */
    public function getCamposMaestro($idformulario) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM campos_formulario_maestro WHERE idformulario = ? ORDER BY orden ASC");
            $stmt->execute([$idformulario]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener campos maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener campos detalle de un formulario
     */
    public function getCamposDetalle($idformulario) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM campos_formulario_detalle WHERE idformulario = ? ORDER BY orden ASC");
            $stmt->execute([$idformulario]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener campos detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Crear campo maestro
     */
    public function createCampoMaestro($data) {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO campos_formulario_maestro (idformulario, nombre_campo, etiqueta, tipo_campo, requerido, orden, opciones, validacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['idformulario'],
                $data['nombre_campo'],
                $data['etiqueta'],
                $data['tipo_campo'],
                isset($data['requerido']) ? $data['requerido'] : 0,
                isset($data['orden']) ? $data['orden'] : 0,
                isset($data['opciones']) ? $data['opciones'] : null,
                isset($data['validacion']) ? $data['validacion'] : null
            ]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al crear campo maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Crear campo detalle
     */
    public function createCampoDetalle($data) {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO campos_formulario_detalle (idformulario, nombre_campo, etiqueta, tipo_campo, requerido, orden, opciones, validacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['idformulario'],
                $data['nombre_campo'],
                $data['etiqueta'],
                $data['tipo_campo'],
                isset($data['requerido']) ? $data['requerido'] : 0,
                isset($data['orden']) ? $data['orden'] : 0,
                isset($data['opciones']) ? $data['opciones'] : null,
                isset($data['validacion']) ? $data['validacion'] : null
            ]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al crear campo detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar campo maestro
     */
    public function deleteCampoMaestro($idcampo) {
        try {
            $stmt = $this->db->prepare("DELETE FROM campos_formulario_maestro WHERE idcampo = ?");
            $stmt->execute([$idcampo]);
            return true;
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar campo maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar campo detalle
     */
    public function deleteCampoDetalle($idcampo) {
        try {
            $stmt = $this->db->prepare("DELETE FROM campos_formulario_detalle WHERE idcampo = ?");
            $stmt->execute([$idcampo]);
            return true;
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar campo detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Contar campos maestro de un formulario
     */
    public function countCamposMaestro($idformulario) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM campos_formulario_maestro WHERE idformulario = ?");
            $stmt->execute([$idformulario]);
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            throw new Exception("Error al contar campos maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Contar campos detalle de un formulario
     */
    public function countCamposDetalle($idformulario) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM campos_formulario_detalle WHERE idformulario = ?");
            $stmt->execute([$idformulario]);
            $result = $stmt->fetch();
            return $result['total'];
        } catch (PDOException $e) {
            throw new Exception("Error al contar campos detalle: " . $e->getMessage());
        }
    }
}
?>

