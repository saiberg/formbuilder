/**
 * Script para manejar el toggle del menú sidebar en dispositivos móviles
 */
(function() {
    // Función para toggle el menú
    function toggleMenu() {
        document.body.classList.toggle('toggle-sidebar');
    }
    
    // Agregar event listener al botón del menú cuando el DOM esté listo
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menuToggle');
        if (menuToggle) {
            menuToggle.addEventListener('click', function(e) {
                e.preventDefault();
                toggleMenu();
            });
        }
        
        // Cerrar el menú cuando se hace clic fuera del sidebar en móviles
        const sidebar = document.querySelector('.sidebar');
        const content = document.querySelector('.content');
        
        if (sidebar && content) {
            content.addEventListener('click', function(e) {
                // Solo cerrar en móviles (cuando el sidebar está oculto por defecto)
                if (window.innerWidth < 992 && document.body.classList.contains('toggle-sidebar')) {
                    // No cerrar si se hace clic en el botón del menú
                    if (!e.target.closest('#menuToggle') && !e.target.closest('.sidebar')) {
                        document.body.classList.remove('toggle-sidebar');
                    }
                }
            });
        }
        
        // Cerrar el menú cuando se hace clic en un enlace del sidebar en móviles
        if (sidebar) {
            sidebar.addEventListener('click', function(e) {
                if (e.target.closest('.nav-link')) {
                    // Cerrar el menú después de un pequeño delay para permitir la navegación
                    setTimeout(function() {
                        if (window.innerWidth < 992) {
                            document.body.classList.remove('toggle-sidebar');
                        }
                    }, 100);
                }
            });
        }
        
        // Asegurar que el icono del menú se renderice
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    });
})();

