/**
 * Script de validación de token JWT
 */

async function validarToken() {
    const token = localStorage.getItem('token');
    
    if (!token) {
        console.warn('No hay token en localStorage');
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        window.location.href = loginPath;
        return false;
    }
    
    try {
        // Determinar la ruta base según la ubicación actual
        const basePath = window.location.pathname.includes('/pages/') ? '../api' : 'api';
        const url = basePath + '/usuario/validate-token';
        
        console.log('Validando token en:', url);
        console.log('Token (primeros 30 chars):', token.substring(0, 30) + '...');
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            },
            cache: 'no-cache'
        });
        
        console.log('Response status:', response.status);
        console.log('Response ok:', response.ok);
        
        if (!response.ok) {
            let errorText = '';
            try {
                errorText = await response.text();
            } catch (e) {
                errorText = 'Error desconocido';
            }
            console.error('Error en respuesta:', response.status, errorText);
            localStorage.removeItem('token');
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.href = loginPath;
            return false;
        }
        
        let result;
        try {
            result = await response.json();
        } catch (error) {
            console.error('Error al parsear JSON:', error);
            localStorage.removeItem('token');
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.href = loginPath;
            return false;
        }
        console.log('Resultado de validación:', result);
        
        if (result.success && result.valid) {
            const usuario = result.usuario;
            localStorage.setItem('iduser', usuario.iduser || '');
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
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.href = loginPath;
            return false;
        }
    } catch (error) {
        console.error('Error al verificar el token:', error);
        console.error('Error details:', error.message, error.stack);
        localStorage.removeItem('token');
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        window.location.href = loginPath;
        return false;
    }
}

function cerrarSesion() {
    localStorage.removeItem('token');
    localStorage.removeItem('iduser');
    localStorage.removeItem('owner');
    localStorage.removeItem('NombreUsuario');
    localStorage.removeItem('IdRole');
    localStorage.removeItem('max_campos_maestro');
    localStorage.removeItem('max_campos_detalle');
    const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
    window.location.href = loginPath;
}

function getAuthHeaders() {
    const token = localStorage.getItem('token');
    return {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
    };
}

