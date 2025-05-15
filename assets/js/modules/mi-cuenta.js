document.addEventListener('DOMContentLoaded', function() {
    // Obtener todos los enlaces de paginación
    const paginationLinks = document.querySelectorAll('.paginacion a');
    
    // Añadir evento click a cada enlace
    paginationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault(); // Prevenir el comportamiento predeterminado del enlace
            
            const url = this.getAttribute('href');
            
            // Realizar petición AJAX
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    // Crear un DOM temporal para analizar el HTML
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    // Determinar qué sección actualizar basado en la URL
                    if (url.includes('pagina_pedidos')) {
                        // Actualizar solo la sección de pedidos
                        const newPedidosContent = doc.querySelector('#pedidos');
                        document.querySelector('#pedidos').innerHTML = newPedidosContent.innerHTML;
                    } else if (url.includes('pagina_valoraciones')) {
                        // Actualizar solo la sección de valoraciones
                        const newValoracionesContent = doc.querySelector('#valoraciones');
                        document.querySelector('#valoraciones').innerHTML = newValoracionesContent.innerHTML;
                    }
                    
                    // Actualizar la URL del navegador sin recargar la página
                    history.pushState({}, '', url);
                    
                    // Volver a añadir los eventos a los nuevos enlaces de paginación
                    addPaginationEvents();
                })
                .catch(error => {
                    console.error('Error al cargar la página:', error);
                });
        });
    });
    
    // Función para añadir eventos a los enlaces de paginación
    function addPaginationEvents() {
        const newPaginationLinks = document.querySelectorAll('.paginacion a');
        newPaginationLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const url = this.getAttribute('href');
                
                // Realizar la misma petición AJAX que antes
                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        
                        if (url.includes('pagina_pedidos')) {
                            const newPedidosContent = doc.querySelector('#pedidos');
                            document.querySelector('#pedidos').innerHTML = newPedidosContent.innerHTML;
                        } else if (url.includes('pagina_valoraciones')) {
                            const newValoracionesContent = doc.querySelector('#valoraciones');
                            document.querySelector('#valoraciones').innerHTML = newValoracionesContent.innerHTML;
                        }
                        
                        history.pushState({}, '', url);
                        addPaginationEvents();
                    })
                    .catch(error => {
                        console.error('Error al cargar la página:', error);
                    });
            });
        });
    }
});