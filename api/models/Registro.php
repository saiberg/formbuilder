<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/logger.php';

class Registro {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Crear registro maestro
     */
    public function createRegistroMaestro($idformulario, $iduser) {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO registros_maestro (idformulario, iduser) VALUES (?, ?)");
            $stmt->execute([$idformulario, $iduser]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al crear registro maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Guardar datos maestro
     */
    public function saveDatosMaestro($idregistro, $datos) {
        try {
            $this->db->beginTransaction();
            
            foreach ($datos as $idcampo => $valor) {
                $stmt = $this->db->prepare("INSERT INTO datos_maestro (idregistro, idcampo, valor) VALUES (?, ?, ?) 
                                           ON DUPLICATE KEY UPDATE valor = ?");
                $stmt->execute([$idregistro, $idcampo, $valor, $valor]);
            }
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al guardar datos maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Crear registro detalle
     */
    public function createRegistroDetalle($idregistro) {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO registros_detalle (idregistro) VALUES (?)");
            $stmt->execute([$idregistro]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al crear registro detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Guardar datos detalle
     */
    public function saveDatosDetalle($idregistro_detalle, $datos) {
        try {
            $this->db->beginTransaction();
            
            foreach ($datos as $idcampo => $valor) {
                $stmt = $this->db->prepare("INSERT INTO datos_detalle (idregistro_detalle, idcampo, valor) VALUES (?, ?, ?) 
                                           ON DUPLICATE KEY UPDATE valor = ?");
                $stmt->execute([$idregistro_detalle, $idcampo, $valor, $valor]);
            }
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al guardar datos detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener todos los registros de un formulario
     */
    public function getRegistrosByFormulario($idformulario) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM registros_maestro WHERE idformulario = ? ORDER BY fecha_registro DESC");
            $stmt->execute([$idformulario]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener registros: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener datos de un registro maestro
     */
    public function getDatosMaestro($idregistro) {
        try {
            $stmt = $this->db->prepare("SELECT dm.*, cfm.nombre_campo, cfm.etiqueta, cfm.tipo_campo 
                                       FROM datos_maestro dm
                                       INNER JOIN campos_formulario_maestro cfm ON dm.idcampo = cfm.idcampo
                                       WHERE dm.idregistro = ?");
            $stmt->execute([$idregistro]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener datos maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener registros detalle de un registro maestro
     */
    public function getRegistrosDetalle($idregistro) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM registros_detalle WHERE idregistro = ? ORDER BY fecha_registro ASC");
            $stmt->execute([$idregistro]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener registros detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener datos de un registro detalle
     */
    public function getDatosDetalle($idregistro_detalle) {
        try {
            $stmt = $this->db->prepare("SELECT dd.*, cfd.nombre_campo, cfd.etiqueta, cfd.tipo_campo 
                                       FROM datos_detalle dd
                                       INNER JOIN campos_formulario_detalle cfd ON dd.idcampo = cfd.idcampo
                                       WHERE dd.idregistro_detalle = ?");
            $stmt->execute([$idregistro_detalle]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener datos detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar datos maestro
     */
    public function updateDatosMaestro($idregistro, $datos) {
        try {
            $this->db->beginTransaction();
            
            // Eliminar datos maestro existentes
            $stmt = $this->db->prepare("DELETE FROM datos_maestro WHERE idregistro = ?");
            $stmt->execute([$idregistro]);
            
            // Insertar nuevos datos
            foreach ($datos as $idcampo => $valor) {
                $stmt = $this->db->prepare("INSERT INTO datos_maestro (idregistro, idcampo, valor) VALUES (?, ?, ?)");
                $stmt->execute([$idregistro, $idcampo, $valor]);
            }
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al actualizar datos maestro: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar registros detalle de un registro maestro
     */
    public function deleteRegistrosDetalle($idregistro) {
        try {
            $this->db->beginTransaction();
            
            // Obtener IDs de registros detalle
            $stmt = $this->db->prepare("SELECT idregistro_detalle FROM registros_detalle WHERE idregistro = ?");
            $stmt->execute([$idregistro]);
            $registrosDetalle = $stmt->fetchAll();
            
            // Eliminar datos detalle
            foreach ($registrosDetalle as $detalle) {
                $stmt = $this->db->prepare("DELETE FROM datos_detalle WHERE idregistro_detalle = ?");
                $stmt->execute([$detalle['idregistro_detalle']]);
            }
            
            // Eliminar registros detalle
            $stmt = $this->db->prepare("DELETE FROM registros_detalle WHERE idregistro = ?");
            $stmt->execute([$idregistro]);
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al eliminar registros detalle: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener estadísticas para dashboard
     */
    public function getEstadisticas($idformulario) {
        try {
            // Total de registros
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM registros_maestro WHERE idformulario = ?");
            $stmt->execute([$idformulario]);
            $totalRegistros = $stmt->fetch()['total'];
            
            // Registros por mes
            $stmt = $this->db->prepare("SELECT DATE_FORMAT(fecha_registro, '%Y-%m') as mes, COUNT(*) as cantidad 
                                       FROM registros_maestro 
                                       WHERE idformulario = ? 
                                       GROUP BY mes 
                                       ORDER BY mes DESC 
                                       LIMIT 12");
            $stmt->execute([$idformulario]);
            $registrosPorMes = $stmt->fetchAll();
            
            return [
                'total_registros' => $totalRegistros,
                'registros_por_mes' => $registrosPorMes
            ];
        } catch (PDOException $e) {
            throw new Exception("Error al obtener estadísticas: " . $e->getMessage());
        }
    }
}
?>

