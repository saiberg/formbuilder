/**
 * Script de validación de token JWT
 */

// Cargar fetch-utils si está disponible
if (typeof fetchWithCacheBusting === 'undefined') {
    // Si no está disponible, usar fetch normal
    window.fetchWithCacheBusting = fetch;
}

async function validarToken() {
    const token = localStorage.getItem('token');
    
    if (!token) {
        console.warn('No hay token en localStorage');
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        // Usar replace para evitar problemas de historial
        window.location.replace(loginPath);
        return false;
    }
    
    // Validar formato básico del token (debe tener al menos 3 partes separadas por puntos)
    const tokenParts = token.split('.');
    if (tokenParts.length !== 3) {
        console.error('Token con formato inválido');
        localStorage.removeItem('token');
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        window.location.replace(loginPath);
        return false;
    }
    
    try {
        // Determinar la ruta base según la ubicación actual
        const basePath = window.location.pathname.includes('/pages/') ? '../api' : 'api';
        const url = basePath + '/usuario/validate-token';
        
        console.log('Validando token en:', url);
        console.log('Token (primeros 30 chars):', token.substring(0, 30) + '...');
        
        // Intentar validar el token con un timeout
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000); // 10 segundos timeout
        
        let response;
        try {
            response = await fetchWithCacheBusting(url, {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json'
                },
                signal: controller.signal
            });
            clearTimeout(timeoutId);
        } catch (fetchError) {
            clearTimeout(timeoutId);
            if (fetchError.name === 'AbortError') {
                console.error('Timeout al validar token');
                throw new Error('Timeout al validar token');
            }
            throw fetchError;
        }
        
        console.log('Response status:', response.status);
        console.log('Response ok:', response.ok);
        
        if (!response.ok) {
            let errorText = '';
            let errorData = null;
            try {
                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    errorData = await response.json();
                    errorText = errorData.error || errorData.message || 'Error desconocido';
                } else {
                    errorText = await response.text();
                }
            } catch (e) {
                errorText = 'Error desconocido';
            }
            console.error('Error en respuesta:', response.status, errorText);
            
            // Solo limpiar el token si es un error de autenticación (401 o 403)
            if (response.status === 401 || response.status === 403) {
                localStorage.removeItem('token');
                localStorage.removeItem('iduser');
                localStorage.removeItem('idcliente');
                localStorage.removeItem('owner');
                localStorage.removeItem('NombreUsuario');
                localStorage.removeItem('IdRole');
                localStorage.removeItem('max_campos_maestro');
                localStorage.removeItem('max_campos_detalle');
            }
            
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.replace(loginPath);
            return false;
        }
        
        let result;
        try {
            result = await response.json();
        } catch (error) {
            console.error('Error al parsear JSON:', error);
            localStorage.removeItem('token');
            localStorage.removeItem('iduser');
            localStorage.removeItem('idcliente');
            localStorage.removeItem('owner');
            localStorage.removeItem('NombreUsuario');
            localStorage.removeItem('IdRole');
            localStorage.removeItem('max_campos_maestro');
            localStorage.removeItem('max_campos_detalle');
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.replace(loginPath);
            return false;
        }
        console.log('Resultado de validación:', result);
        
        if (result.success && result.valid && result.usuario) {
            const usuario = result.usuario;
            // Actualizar todos los datos del usuario
            localStorage.setItem('iduser', usuario.iduser || '');
            localStorage.setItem('idcliente', usuario.idcliente || '');
            localStorage.setItem('owner', usuario.owner || '');
            localStorage.setItem('NombreUsuario', usuario.NombreUsuario || '');
            localStorage.setItem('IdRole', usuario.IdRole || '');
            localStorage.setItem('max_campos_maestro', usuario.max_campos_maestro || 10);
            localStorage.setItem('max_campos_detalle', usuario.max_campos_detalle || 20);
            console.log('Token válido, usuario autenticado');
            return true;
        } else {
            console.warn('Token inválido según respuesta:', result);
            localStorage.removeItem('token');
            localStorage.removeItem('iduser');
            localStorage.removeItem('idcliente');
            localStorage.removeItem('owner');
            localStorage.removeItem('NombreUsuario');
            localStorage.removeItem('IdRole');
            localStorage.removeItem('max_campos_maestro');
            localStorage.removeItem('max_campos_detalle');
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.replace(loginPath);
            return false;
        }
    } catch (error) {
        console.error('Error al verificar el token:', error);
        console.error('Error details:', error.message, error.stack);
        
        // Solo limpiar el token si es un error de red o timeout
        if (error.message.includes('Timeout') || error.message.includes('Failed to fetch')) {
            // No limpiar el token en caso de error de red, podría ser temporal
            console.warn('Error de red al validar token, manteniendo token en localStorage');
        } else {
            localStorage.removeItem('token');
            localStorage.removeItem('iduser');
            localStorage.removeItem('idcliente');
            localStorage.removeItem('owner');
            localStorage.removeItem('NombreUsuario');
            localStorage.removeItem('IdRole');
            localStorage.removeItem('max_campos_maestro');
            localStorage.removeItem('max_campos_detalle');
        }
        
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        window.location.replace(loginPath);
        return false;
    }
}

function cerrarSesion() {
    // Limpiar todos los datos de sesión
    localStorage.removeItem('token');
    localStorage.removeItem('iduser');
    localStorage.removeItem('idcliente');
    localStorage.removeItem('owner');
    localStorage.removeItem('NombreUsuario');
    localStorage.removeItem('IdRole');
    localStorage.removeItem('max_campos_maestro');
    localStorage.removeItem('max_campos_detalle');
    
    // Reemplazar la entrada actual del historial para evitar que el botón "atrás" funcione
    const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
    
    // Usar replace en lugar de href para no agregar entrada al historial
    // Esto previene que el usuario pueda volver atrás después del logout
    window.location.replace(loginPath);
}

function getAuthHeaders() {
    const token = localStorage.getItem('token');
    return {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
    };
}

