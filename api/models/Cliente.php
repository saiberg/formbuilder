<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/logger.php';

class Cliente {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtener todos los clientes
     */
    public function getAll() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre ASC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            Logger::error('Error al obtener clientes: ' . $e->getMessage());
            throw new Exception("Error al obtener clientes: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener cliente por ID
     */
    public function getById($idcliente) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM clientes WHERE idcliente = ? AND activo = 1");
            $stmt->execute([$idcliente]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            Logger::error('Error al obtener cliente: ' . $e->getMessage());
            throw new Exception("Error al obtener cliente: " . $e->getMessage());
        }
    }
    
    /**
     * Crear nuevo cliente
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            // Verificar que no exista un cliente con el mismo RUT
            $stmt = $this->db->prepare("SELECT idcliente FROM clientes WHERE rutcliente = ? AND activo = 1");
            $stmt->execute([$data['rutcliente']]);
            if ($stmt->fetch()) {
                throw new Exception("Ya existe un cliente con este RUT");
            }
            
            $stmt = $this->db->prepare("INSERT INTO clientes (rutcliente, nombre, telefono, direccion, activo) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['rutcliente'],
                $data['nombre'],
                isset($data['telefono']) ? $data['telefono'] : null,
                isset($data['direccion']) ? $data['direccion'] : null,
                isset($data['activo']) ? $data['activo'] : 1
            ]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $this->getById($id);
        } catch (PDOException $e) {
            $this->db->rollBack();
            Logger::error('Error al crear cliente: ' . $e->getMessage());
            throw new Exception("Error al crear cliente: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar cliente
     */
    public function update($idcliente, $data) {
        try {
            $this->db->beginTransaction();
            
            // Verificar que el cliente existe
            $cliente = $this->getById($idcliente);
            if (!$cliente) {
                throw new Exception("Cliente no encontrado");
            }
            
            // Verificar que no exista otro cliente con el mismo RUT (excluyendo el actual)
            if (isset($data['rutcliente']) && $data['rutcliente'] !== $cliente['rutcliente']) {
                $stmt = $this->db->prepare("SELECT idcliente FROM clientes WHERE rutcliente = ? AND idcliente != ? AND activo = 1");
                $stmt->execute([$data['rutcliente'], $idcliente]);
                if ($stmt->fetch()) {
                    throw new Exception("Ya existe otro cliente con este RUT");
                }
            }
            
            $stmt = $this->db->prepare("UPDATE clientes SET rutcliente = ?, nombre = ?, telefono = ?, direccion = ? WHERE idcliente = ?");
            $stmt->execute([
                isset($data['rutcliente']) ? $data['rutcliente'] : $cliente['rutcliente'],
                isset($data['nombre']) ? $data['nombre'] : $cliente['nombre'],
                isset($data['telefono']) ? $data['telefono'] : $cliente['telefono'],
                isset($data['direccion']) ? $data['direccion'] : $cliente['direccion'],
                $idcliente
            ]);
            
            $this->db->commit();
            
            return $this->getById($idcliente);
        } catch (PDOException $e) {
            $this->db->rollBack();
            Logger::error('Error al actualizar cliente: ' . $e->getMessage());
            throw new Exception("Error al actualizar cliente: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar cliente (soft delete)
     */
    public function delete($idcliente) {
        try {
            $this->db->beginTransaction();
            
            // Verificar que el cliente existe
            $cliente = $this->getById($idcliente);
            if (!$cliente) {
                throw new Exception("Cliente no encontrado");
            }
            
            // Verificar que no tenga usuarios asociados activos
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM usuarios WHERE idcliente = ? AND activo = 1");
            $stmt->execute([$idcliente]);
            $result = $stmt->fetch();
            if ($result && $result['total'] > 0) {
                throw new Exception("No se puede eliminar el cliente porque tiene usuarios asociados");
            }
            
            $stmt = $this->db->prepare("UPDATE clientes SET activo = 0 WHERE idcliente = ?");
            $stmt->execute([$idcliente]);
            
            $this->db->commit();
            
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            Logger::error('Error al eliminar cliente: ' . $e->getMessage());
            throw new Exception("Error al eliminar cliente: " . $e->getMessage());
        }
    }
}
?>
