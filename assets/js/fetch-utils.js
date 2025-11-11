/**
 * Utilidades para fetch con cache-busting automático
 */

/**
 * Función auxiliar para hacer fetch con cache-busting automático
 * @param {string} url - URL a la que hacer la petición
 * @param {object} options - Opciones adicionales para fetch (method, headers, body, etc.)
 * @returns {Promise<Response>} - Promise con la respuesta del fetch
 */
async function fetchWithCacheBusting(url, options = {}) {
    const timestamp = Date.now();
    const separator = url.includes('?') ? '&' : '?';
    const urlWithTimestamp = `${url}${separator}t=${timestamp}`;
    
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Cache-Control': 'no-cache, no-store, must-revalidate',
            'Pragma': 'no-cache',
            'Expires': '0'
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    if (finalOptions.headers) {
        finalOptions.headers = { ...defaultOptions.headers, ...finalOptions.headers };
    }
    
    return fetch(urlWithTimestamp, finalOptions);
}

