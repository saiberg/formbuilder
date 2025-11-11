# Script de Migración - Sistema de Clientes

## Descripción

Este script actualiza bases de datos existentes para incluir la funcionalidad de clientes, donde los usuarios ahora pertenecen a un cliente en lugar de que los clientes pertenezcan a un usuario.

## ¿Cuándo usar este script?

- Si ya tienes una base de datos en uso con usuarios y formularios creados
- Si necesitas actualizar la estructura para que los usuarios pertenezcan a clientes
- Si ejecutaste el script `database.sql` antes de la actualización del sistema de clientes

## ¿Qué hace el script?

1. **Elimina la tabla `clientes` antigua** (si existe con la estructura que incluía `iduser`)
2. **Crea la nueva tabla `clientes`** sin el campo `iduser`
3. **Crea un cliente por defecto** llamado "Cliente Sistema" con RUT "00000000-0"
4. **Agrega la columna `idcliente`** a la tabla `usuarios` (si no existe)
5. **Asigna el cliente por defecto** a todos los usuarios existentes
6. **Hace la columna `idcliente` NOT NULL** y agrega la foreign key
7. **Agrega índices** necesarios para optimizar las consultas

## Instrucciones de uso

### Opción 1: Desde phpMyAdmin o MySQL Workbench

1. Abre phpMyAdmin o MySQL Workbench
2. Selecciona la base de datos `sistema_formularios`
3. Ve a la pestaña "SQL" o "Query"
4. Copia y pega el contenido de `migracion_clientes.sql`
5. Ejecuta el script

### Opción 2: Desde la línea de comandos

```bash
mysql -u tu_usuario -p sistema_formularios < api/sql/migracion_clientes.sql
```

### Opción 3: Desde XAMPP

1. Abre el panel de control de XAMPP
2. Haz clic en "Shell"
3. Ejecuta:
```bash
mysql -u root -p sistema_formularios < C:\xampp\htdocs\formbuilder\api\sql\migracion_clientes.sql
```

## Verificación

Después de ejecutar el script, verifica que:

1. La tabla `clientes` existe y tiene la estructura correcta (sin `iduser`)
2. Existe al menos un cliente con `idcliente = 1` llamado "Cliente Sistema"
3. Todos los usuarios tienen un valor en `idcliente` (no NULL)
4. La foreign key entre `usuarios.idcliente` y `clientes.idcliente` está creada

Puedes verificar ejecutando:

```sql
-- Verificar estructura de clientes
DESCRIBE clientes;

-- Verificar que existe el cliente por defecto
SELECT * FROM clientes WHERE idcliente = 1;

-- Verificar que todos los usuarios tienen cliente asignado
SELECT iduser, owner, idcliente FROM usuarios;

-- Verificar la foreign key
SHOW CREATE TABLE usuarios;
```

## Notas importantes

- **Backup**: Siempre haz un backup de tu base de datos antes de ejecutar scripts de migración
- **Datos existentes**: Todos los usuarios existentes serán asignados al "Cliente Sistema" por defecto
- **Sin pérdida de datos**: El script no elimina ningún usuario ni formulario, solo actualiza la estructura
- **Idempotente**: El script puede ejecutarse múltiples veces de forma segura (verifica antes de crear/modificar)

## Solución de problemas

### Error: "Table 'clientes' already exists"
- El script verifica y elimina la tabla antigua si tiene la estructura incorrecta
- Si persiste el error, verifica manualmente la estructura de la tabla

### Error: "Duplicate entry '1' for key 'PRIMARY'"
- El cliente por defecto ya existe, esto es normal
- El script usa `INSERT ... WHERE NOT EXISTS` para evitar este error

### Error: "Cannot add foreign key constraint"
- Verifica que la tabla `clientes` existe y tiene el registro con `idcliente = 1`
- Asegúrate de que todos los usuarios tienen `idcliente` asignado antes de agregar la foreign key

## Después de la migración

Una vez completada la migración:

1. Los usuarios existentes estarán asociados al "Cliente Sistema"
2. Puedes crear nuevos clientes desde la interfaz
3. Puedes asignar usuarios a diferentes clientes editándolos
4. Al crear nuevos usuarios, deberás seleccionar un cliente

