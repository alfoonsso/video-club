/**
 * Script para VideoClub Online
 */

document.addEventListener('DOMContentLoaded', function() {
    iniciarFiltros(); // Inicializar filtros
});

// Función para inicializar los filtros de búsqueda
function iniciarFiltros() {
    const filtroForm = document.getElementById('filtro-form');
    
    if (filtroForm) {
        filtroForm.addEventListener('submit', function(event) {
            event.preventDefault();
            
            const formData = new FormData(this);
            const params = new URLSearchParams(formData);
            
            // Redirigir a la página de catálogo con los filtros
            window.location.href = `catalogo.php?${params.toString()}`;
        });
    }
}

// Función para mostrar notificaciones
function mostrarNotificacion(mensaje, tipo = 'info') {
    // Crear elemento de notificación
    const notificacion = document.createElement('div');
    notificacion.className = `notificacion ${tipo}`;
    notificacion.textContent = mensaje;
    
    // Añadir al DOM
    document.body.appendChild(notificacion);
    
    // Mostrar con animación
    setTimeout(() => {
        notificacion.classList.add('mostrar');
    }, 10);
    
    // Ocultar después de 3 segundos
    setTimeout(() => {
        notificacion.classList.remove('mostrar');
        setTimeout(() => {
            notificacion.remove();
        }, 300);
    }, 3000);
} 