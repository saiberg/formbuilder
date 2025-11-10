# Sistema de Formularios Dinámicos - FormBuilder

Sistema completo para crear y gestionar formularios tipo maestro-detalle con dashboard de visualización.

## Características

- ✅ Creación dinámica de formularios
- ✅ Campos personalizables (texto, número, fecha, select, etc.)
- ✅ Sistema maestro-detalle
- ✅ Control de permisos por usuario (límite de campos)
- ✅ Dashboard con visualización de datos
- ✅ Autenticación JWT
- ✅ API RESTful

## Estructura del Proyecto

```
sistema-formularios/
├── api/                    # Backend API
│   ├── config/            # Configuración
│   ├── controllers/        # Controladores
│   ├── models/            # Modelos de datos
│   └── sql/               # Scripts SQL
├── assets/                # Recursos estáticos
│   ├── css/
│   ├── js/
│   └── img/
├── pages/                 # Páginas HTML
└── lib/                   # Librerías externas
```

## Instalación

1. Importar la base de datos desde `api/sql/database.sql`
2. Configurar `api/config/database.php` con tus credenciales
3. Acceder a `pages/page-signin.html` para iniciar sesión

## Tecnologías

- Frontend: HTML5, CSS3, JavaScript (ES6+), Bootstrap 4
- Backend: PHP 7.4+, MySQL
- Autenticación: JWT
- Gráficos: Chart.js

