# Guía de Instalación - Sistema de Formularios Dinámicos

## Requisitos Previos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache con mod_rewrite habilitado)
- XAMPP, WAMP, o servidor similar

## Pasos de Instalación

### 1. Base de Datos

1. Abre phpMyAdmin o tu cliente MySQL preferido
2. Importa el archivo `api/sql/database.sql`
3. Verifica que se haya creado la base de datos `sistema_formularios`

### 2. Configuración de Base de Datos

Edita el archivo `api/config/database.php` y actualiza las credenciales:

```php
$host = 'localhost';
$dbname = 'sistema_formularios';
$username = 'root';  // Tu usuario de MySQL
$password = 'tu_contraseña';  // Tu contraseña de MySQL
```

### 3. Configuración del Servidor

Si usas Apache, asegúrate de que `mod_rewrite` esté habilitado.

Para XAMPP:
- El archivo `.htaccess` ya está incluido en `api/.htaccess`
- Asegúrate de que Apache tenga habilitado `mod_rewrite`

### 4. Librerías Externas

El sistema requiere las siguientes librerías en la carpeta `lib/`:

- Bootstrap 4
- jQuery
- Chart.js
- Feather Icons
- Perfect Scrollbar

Puedes copiar estas librerías desde el proyecto `appgestionppto` o descargarlas desde sus sitios oficiales.

### 5. Acceso al Sistema

1. Abre tu navegador
2. Navega a: `http://localhost/sistema-formularios/pages/page-signin.html`
3. Usa las credenciales por defecto:
   - Usuario: `admin`
   - Contraseña: `password`

### 6. Primera Configuración

Después del primer login:
1. Cambia la contraseña del administrador
2. Crea usuarios adicionales si es necesario
3. Configura los límites de campos por usuario

## Estructura del Proyecto

```
sistema-formularios/
├── api/                    # Backend API
│   ├── config/            # Configuración
│   ├── controllers/        # Controladores
│   ├── models/            # Modelos de datos
│   ├── sql/               # Scripts SQL
│   └── index.php          # Punto de entrada API
├── assets/                # Recursos estáticos
│   ├── css/
│   ├── js/
│   └── img/
├── pages/                 # Páginas HTML
│   ├── page-signin.html   # Login
│   ├── formularios-crear.html
│   ├── formularios-llenar.html
│   └── formularios-dashboard.html
├── lib/                   # Librerías externas
└── index.html             # Dashboard principal
```

## Funcionalidades

### Crear Formularios
- Los usuarios pueden crear formularios con campos personalizados
- Cada usuario tiene límites de campos (maestro y detalle)
- Los campos pueden ser de diferentes tipos: texto, número, fecha, email, select, textarea

### Llenar Formularios
- Los formularios se llenan dinámicamente según los campos definidos
- Soporte para múltiples registros detalle por cada registro maestro

### Dashboard
- Visualización de estadísticas de registros
- Gráficos de registros por mes
- Lista de registros recientes

## Solución de Problemas

### Error de conexión a la base de datos
- Verifica las credenciales en `api/config/database.php`
- Asegúrate de que MySQL esté corriendo
- Verifica que la base de datos exista

### Error 404 en la API
- Verifica que `mod_rewrite` esté habilitado en Apache
- Asegúrate de que el archivo `.htaccess` esté en `api/.htaccess`

### Error de autenticación
- Verifica que el token JWT se esté guardando correctamente
- Revisa la consola del navegador para errores de JavaScript

## Soporte

Para más información, consulta el archivo `README.md` en la raíz del proyecto.

