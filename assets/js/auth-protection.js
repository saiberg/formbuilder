/**
 * Script de protección de autenticación
 * Previene acceso a páginas protegidas después de logout
 * y detecta navegación con botón "atrás" del navegador
 */

// Prevenir cache del navegador - validar inmediatamente
// Verificar token ANTES de que se cargue cualquier contenido
(function() {
    const token = localStorage.getItem('token');
    if (!token) {
        console.warn('No hay token, redirigiendo inmediatamente');
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        window.location.replace(loginPath);
        return;
    }
})();

// Detectar cuando se navega con el botón "atrás" del navegador
window.addEventListener('pageshow', function(event) {
    // Si la página se carga desde el cache (botón atrás)
    if (event.persisted) {
        console.warn('Página cargada desde cache, validando token nuevamente');
        const token = localStorage.getItem('token');
        if (!token) {
            const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
            window.location.replace(loginPath);
        } else {
            // Forzar recarga sin cache para validar token nuevamente
            window.location.reload();
        }
    }
});

// Detectar navegación con popstate (botón atrás/adelante)
window.addEventListener('popstate', function(event) {
    console.warn('Navegación detectada con popstate, validando token');
    const token = localStorage.getItem('token');
    if (!token) {
        const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
        window.location.replace(loginPath);
    } else {
        // Re-validar el token si está disponible la función
        if (typeof validarToken === 'function') {
            validarToken().then(valid => {
                if (!valid) {
                    const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
                    window.location.replace(loginPath);
                }
            }).catch(() => {
                const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
                window.location.replace(loginPath);
            });
        } else {
            // Si no hay función de validación, verificar token básico
            const token = localStorage.getItem('token');
            if (!token) {
                const loginPath = window.location.pathname.includes('/pages/') ? 'page-signin.html' : 'pages/page-signin.html';
                window.location.replace(loginPath);
            }
        }
    }
});

// Reemplazar la entrada actual del historial para prevenir navegación atrás
// después de un logout
if (window.history && window.history.replaceState) {
    window.history.replaceState(null, '', window.location.href);
}

