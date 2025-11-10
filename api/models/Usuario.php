<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/logger.php';

class Usuario {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Validar credenciales de usuario
     */
    public function validateCredentials($owner, $clave) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE owner = ? AND activo = 1");
            $stmt->execute([$owner]);
            $usuario = $stmt->fetch();
            
            if ($usuario && password_verify($clave, $usuario['clave'])) {
                unset($usuario['clave']);
                return $usuario;
            }
            
            return null;
        } catch (PDOException $e) {
            Logger::error('Error al validar credenciales: ' . $e->getMessage());
            throw new Exception("Error al validar credenciales: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener usuario por ID
     */
    public function getById($id) {
        try {
            $stmt = $this->db->prepare("SELECT iduser, owner, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle, activo FROM usuarios WHERE iduser = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error al obtener usuario: " . $e->getMessage());
        }
    }
    
    /**
     * Cambiar contraseña
     */
    public function changePassword($iduser, $claveActual, $claveNueva) {
        try {
            $this->db->beginTransaction();
            
            // Verificar contraseña actual
            $stmt = $this->db->prepare("SELECT clave FROM usuarios WHERE iduser = ?");
            $stmt->execute([$iduser]);
            $usuario = $stmt->fetch();
            
            if (!$usuario || !password_verify($claveActual, $usuario['clave'])) {
                throw new Exception("La contraseña actual es incorrecta");
            }
            
            // Actualizar contraseña
            $claveEncriptada = password_hash($claveNueva, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE usuarios SET clave = ? WHERE iduser = ?");
            $stmt->execute([$claveEncriptada, $iduser]);
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Error al cambiar contraseña: " . $e->getMessage());
        }
    }
}
?>

