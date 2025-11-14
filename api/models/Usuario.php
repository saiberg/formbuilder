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
            $stmt = $this->db->prepare("SELECT iduser, idcliente, owner, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle, activo FROM usuarios WHERE iduser = ?");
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
    
    /**
     * Obtener todos los usuarios
     * @param int|null $idcliente Si se proporciona, filtra por cliente
     */
    public function getAll($idcliente = null) {
        try {
            if ($idcliente !== null) {
                $stmt = $this->db->prepare("SELECT iduser, idcliente, owner, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle, activo, fecha_creacion FROM usuarios WHERE idcliente = ? ORDER BY fecha_creacion DESC");
                $stmt->execute([$idcliente]);
            } else {
                $stmt = $this->db->prepare("SELECT iduser, idcliente, owner, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle, activo, fecha_creacion FROM usuarios ORDER BY fecha_creacion DESC");
                $stmt->execute();
            }
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            Logger::error('Error al obtener usuarios: ' . $e->getMessage());
            throw new Exception("Error al obtener usuarios: " . $e->getMessage());
        }
    }
    
    /**
     * Crear nuevo usuario
     */
    public function create($data) {
        try {
            $this->db->beginTransaction();
            
            // Verificar que el owner no exista
            $stmt = $this->db->prepare("SELECT iduser FROM usuarios WHERE owner = ?");
            $stmt->execute([$data['owner']]);
            if ($stmt->fetch()) {
                throw new Exception("El nombre de usuario ya existe");
            }
            
            // Validar que el cliente existe
            if (!isset($data['idcliente'])) {
                throw new Exception("El cliente es requerido");
            }
            
            $stmt = $this->db->prepare("SELECT idcliente FROM clientes WHERE idcliente = ? AND activo = 1");
            $stmt->execute([$data['idcliente']]);
            if (!$stmt->fetch()) {
                throw new Exception("El cliente especificado no existe o está inactivo");
            }
            
            // Encriptar contraseña
            $claveEncriptada = password_hash($data['clave'], PASSWORD_DEFAULT);
            
            $stmt = $this->db->prepare("INSERT INTO usuarios (idcliente, owner, clave, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['idcliente'],
                $data['owner'],
                $claveEncriptada,
                isset($data['NombreUsuario']) ? $data['NombreUsuario'] : null,
                isset($data['IdRole']) ? $data['IdRole'] : 2,
                isset($data['max_campos_maestro']) ? $data['max_campos_maestro'] : 10,
                isset($data['max_campos_detalle']) ? $data['max_campos_detalle'] : 20,
                isset($data['activo']) ? $data['activo'] : 1
            ]);
            
            $id = $this->db->lastInsertId();
            $this->db->commit();
            
            return $this->getById($id);
        } catch (PDOException $e) {
            $this->db->rollBack();
            Logger::error('Error al crear usuario: ' . $e->getMessage());
            throw new Exception("Error al crear usuario: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar usuario
     */
    public function update($id, $data) {
        try {
            $this->db->beginTransaction();
            
            // Verificar que el usuario existe
            $usuario = $this->getById($id);
            if (!$usuario) {
                throw new Exception("Usuario no encontrado");
            }
            
            // Verificar que el owner no esté en uso por otro usuario
            if (isset($data['owner']) && $data['owner'] !== $usuario['owner']) {
                $stmt = $this->db->prepare("SELECT iduser FROM usuarios WHERE owner = ? AND iduser != ?");
                $stmt->execute([$data['owner'], $id]);
                if ($stmt->fetch()) {
                    throw new Exception("El nombre de usuario ya existe");
                }
            }
            
            // Si se está cambiando el cliente, validar que existe
            if (isset($data['idcliente']) && $data['idcliente'] != $usuario['idcliente']) {
                $stmt = $this->db->prepare("SELECT idcliente FROM clientes WHERE idcliente = ? AND activo = 1");
                $stmt->execute([$data['idcliente']]);
                if (!$stmt->fetch()) {
                    throw new Exception("El cliente especificado no existe o está inactivo");
                }
            }
            
            // Construir query de actualización
            $campos = [];
            $valores = [];
            
            if (isset($data['idcliente'])) {
                $campos[] = "idcliente = ?";
                $valores[] = $data['idcliente'];
            }
            if (isset($data['owner'])) {
                $campos[] = "owner = ?";
                $valores[] = $data['owner'];
            }
            if (isset($data['NombreUsuario'])) {
                $campos[] = "NombreUsuario = ?";
                $valores[] = $data['NombreUsuario'];
            }
            if (isset($data['IdRole'])) {
                $campos[] = "IdRole = ?";
                $valores[] = $data['IdRole'];
            }
            if (isset($data['max_campos_maestro'])) {
                $campos[] = "max_campos_maestro = ?";
                $valores[] = $data['max_campos_maestro'];
            }
            if (isset($data['max_campos_detalle'])) {
                $campos[] = "max_campos_detalle = ?";
                $valores[] = $data['max_campos_detalle'];
            }
            if (isset($data['activo'])) {
                $campos[] = "activo = ?";
                $valores[] = $data['activo'];
            }
            if (isset($data['clave']) && !empty($data['clave'])) {
                $claveEncriptada = password_hash($data['clave'], PASSWORD_DEFAULT);
                $campos[] = "clave = ?";
                $valores[] = $claveEncriptada;
            }
            
            if (empty($campos)) {
                throw new Exception("No hay datos para actualizar");
            }
            
            $valores[] = $id;
            $sql = "UPDATE usuarios SET " . implode(", ", $campos) . " WHERE iduser = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($valores);
            
            $this->db->commit();
            return $this->getById($id);
        } catch (PDOException $e) {
            $this->db->rollBack();
            Logger::error('Error al actualizar usuario: ' . $e->getMessage());
            throw new Exception("Error al actualizar usuario: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar/Desactivar usuario
     */
    public function delete($id) {
        try {
            $this->db->beginTransaction();
            
            // Verificar que el usuario existe
            $usuario = $this->getById($id);
            if (!$usuario) {
                throw new Exception("Usuario no encontrado");
            }
            
            // No permitir eliminar el último administrador activo (solo si no hay superusers)
            if ($usuario['IdRole'] == 1 && $usuario['activo'] == 1) {
                // Verificar si hay superusers activos
                $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM usuarios WHERE IdRole = 3 AND activo = 1");
                $stmt->execute();
                $resultSuperuser = $stmt->fetch();
                
                // Si no hay superusers, verificar que no sea el último administrador
                if ($resultSuperuser['total'] == 0) {
                    $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM usuarios WHERE IdRole = 1 AND activo = 1");
                    $stmt->execute();
                    $result = $stmt->fetch();
                    if ($result['total'] <= 1) {
                        throw new Exception("No se puede desactivar el último administrador activo");
                    }
                }
            }
            
            // No permitir eliminar el último superuser activo
            if ($usuario['IdRole'] == 3 && $usuario['activo'] == 1) {
                $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM usuarios WHERE IdRole = 3 AND activo = 1");
                $stmt->execute();
                $result = $stmt->fetch();
                if ($result['total'] <= 1) {
                    throw new Exception("No se puede desactivar el último superuser activo");
                }
            }
            
            // Desactivar en lugar de eliminar (soft delete)
            $stmt = $this->db->prepare("UPDATE usuarios SET activo = 0 WHERE iduser = ?");
            $stmt->execute([$id]);
            
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            Logger::error('Error al eliminar usuario: ' . $e->getMessage());
            throw new Exception("Error al eliminar usuario: " . $e->getMessage());
        }
    }
}