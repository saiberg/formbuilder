/**
 * Carga el sidebar de forma dinámica y marca el elemento activo según la página actual
 */
async function loadSidebar() {
    try {
        // Determinar la ruta correcta del sidebar según la ubicación de la página
        const isIndexPage = window.location.pathname.includes('index.html') || 
                           (window.location.pathname.endsWith('/') || window.location.pathname.endsWith('/formbuilder'));
        const sidebarPath = isIndexPage ? 'assets/components/sidebar.html' : '../assets/components/sidebar.html';
        
        // Usar fetchWithCacheBusting si está disponible, sino usar fetch normal
        const fetchFn = typeof fetchWithCacheBusting !== 'undefined' ? fetchWithCacheBusting : fetch;
        
        // Cargar el sidebar
        const response = await fetchFn(sidebarPath);
        if (!response.ok) {
            throw new Error('No se pudo cargar el sidebar');
        }
        
        const sidebarHTML = await response.text();
        const sidebarContainer = document.querySelector('.sidebar');
        
        if (sidebarContainer) {
            sidebarContainer.innerHTML = sidebarHTML;
            
            // Obtener el rol del usuario
            const idRole = parseInt(localStorage.getItem('IdRole') || '2');
            const isAdmin = idRole === 1;
            const isSuperuser = idRole === 3;
            const tieneAccesoAdmin = isAdmin || isSuperuser;
            
            // Ocultar elementos según el rol
            const setLink = (id, href) => {
                const el = document.getElementById(id);
                if (el) el.href = href;
            };
            
            const hideElement = (id) => {
                const el = document.getElementById(id);
                if (el) {
                    const li = el.closest('li');
                    if (li) li.style.display = 'none';
                }
            };
            
            // Ocultar opciones que no son para usuarios normales
            if (!tieneAccesoAdmin) {
                hideElement('nav-link-formularios'); // Crear formulario
                hideElement('nav-link-reportes'); // Reportes
                hideElement('nav-link-clientes'); // Clientes
                hideElement('nav-link-usuarios'); // Usuarios
            } else if (isAdmin) {
                // Administrador: ocultar clientes
                hideElement('nav-link-clientes');
            }
            
            if (isIndexPage) {
                // Estamos en index.html
                setLink('sidebar-logo-link', 'index.html');
                const headline = document.getElementById('sidebar-logo-headline');
                if (headline) headline.style.display = 'block';
                setLink('nav-link-index', 'index.html');
                setLink('nav-link-documentacion', 'pages/documentacion.html');
                if (tieneAccesoAdmin) {
                    setLink('nav-link-formularios', 'pages/formularios-crear.html');
                    setLink('nav-link-reportes', 'pages/reportes.html');
                    if (isSuperuser) {
                        setLink('nav-link-clientes', 'pages/clientes-listar.html');
                    }
                    setLink('nav-link-usuarios', 'pages/usuarios-listar.html');
                }
            } else {
                // Estamos en una página dentro de pages/
                setLink('sidebar-logo-link', '../index.html');
                setLink('nav-link-index', '../index.html');
                setLink('nav-link-documentacion', 'documentacion.html');
                if (tieneAccesoAdmin) {
                    setLink('nav-link-formularios', 'formularios-crear.html');
                    setLink('nav-link-reportes', 'reportes.html');
                    if (isSuperuser) {
                        setLink('nav-link-clientes', 'clientes-listar.html');
                    }
                    setLink('nav-link-usuarios', 'usuarios-listar.html');
                }
            }
            
            // Marcar el elemento activo según la página actual
            const currentPage = getCurrentPage();
            const activeItem = sidebarContainer.querySelector(`[data-page="${currentPage}"]`);
            if (activeItem) {
                activeItem.classList.add('active');
            }
            
            // Reemplazar los iconos de feather
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        }
    } catch (error) {
        console.error('Error al cargar el sidebar:', error);
    }
}

/**
 * Determina la página actual basándose en la URL
 */
function getCurrentPage() {
    const path = window.location.pathname;
    const filename = path.split('/').pop() || 'index.html';
    
    // Mapeo de archivos a identificadores de página
    if (filename === 'index.html' || filename === '' || path.endsWith('/formbuilder') || path.endsWith('/')) {
        return 'index';
    }
    
    if (filename.includes('formularios-crear')) {
        return 'formularios-crear';
    }
    
    if (filename.includes('formularios-editar')) {
        return 'formularios-crear'; // Comparte el mismo menú
    }
    
    if (filename.includes('formularios-llenar')) {
        return 'formularios-crear'; // Comparte el mismo menú
    }
    
    if (filename.includes('formularios-dashboard')) {
        return 'formularios-crear'; // Comparte el mismo menú
    }
    
    if (filename.includes('usuarios-listar')) {
        return 'usuarios-listar';
    }
    
    if (filename.includes('usuarios-crear')) {
        return 'usuarios-listar'; // Comparte el mismo menú
    }
    
    if (filename.includes('usuarios-editar')) {
        return 'usuarios-listar'; // Comparte el mismo menú
    }
    
    if (filename.includes('clientes-listar')) {
        return 'clientes-listar';
    }
    
    if (filename.includes('clientes-crear')) {
        return 'clientes-listar'; // Comparte el mismo menú
    }
    
    if (filename.includes('reportes')) {
        return 'reportes';
    }
    
    if (filename.includes('documentacion')) {
        return 'documentacion';
    }
    
    return 'index';
}

// Cargar el sidebar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadSidebar);
} else {
    loadSidebar();
}

