document.addEventListener('DOMContentLoaded', function() {
    // --- Paginación AJAX para valoraciones ---
    const valoracionesContainer = document.getElementById('valoraciones-dinamicas-contenido');
    if (valoracionesContainer) {
        valoracionesContainer.addEventListener('click', function(event) {
            const targetLink = event.target.closest('.paginacion a');
            
            if (targetLink && !targetLink.classList.contains('activa')) {
                event.preventDefault();
                const url = targetLink.href;

                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Respuesta de red no fue correcta: ' + response.statusText);
                        }
                        return response.text();
                    })
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const nuevoContenidoValoraciones = doc.getElementById('valoraciones-dinamicas-contenido');
                        
                        if (nuevoContenidoValoraciones) {
                            valoracionesContainer.innerHTML = nuevoContenidoValoraciones.innerHTML;
                            history.pushState(null, '', url); // Actualizar URL sin recargar
                        } else {
                            console.error('No se pudo encontrar el contenedor #valoraciones-dinamicas-contenido en la respuesta AJAX.');
                            mostrarNotificacion('Error al actualizar las valoraciones.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error al cargar las valoraciones:', error);
                        mostrarNotificacion('Error de conexión al cargar valoraciones.', 'error');
                    })
                    .finally(() => {
                        const valoracionesSeccion = document.querySelector('.pelicula-valoraciones-seccion') || document.querySelector('#valoraciones-dinamicas-contenido');
                        if (valoracionesSeccion) {
                             valoracionesSeccion.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    });
            }
        });
    }

    // --- Lógica para añadir a carrito ---
    const botonAñadir = document.querySelector('.añadir-carrito');
    if (botonAñadir) {
        botonAñadir.addEventListener('click', function() {
            const peliculaId = this.getAttribute('data-id');
            const cantidad = 1;
            
            const formData = new FormData();
            formData.append('pelicula_id', peliculaId);
            formData.append('cantidad', cantidad);
            
            fetch('controllers/carrito.php?accion=agregar', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    const contadorCarrito = document.querySelector('.contador-carrito');
                    if (contadorCarrito) {
                        contadorCarrito.textContent = data.total_items;
                    }
                    mostrarNotificacion(data.mensaje || 'Película añadida al carrito', 'exito');
                } else {
                    mostrarNotificacion(data.mensaje || 'Error al añadir la película al carrito', 'error');
                }
            })
            .catch(error => {
                mostrarNotificacion('Error de conexión al añadir al carrito.', 'error');
                console.error('Error:', error);
            });
        });
    }

    // --- Elementos y lógica para editar valoración ---
    const btnEditarValoracion = document.getElementById('btn-editar-valoracion');
    const formEditarValoracion = document.getElementById('form-editar-valoracion');
    const valoracionExistente = document.getElementById('valoracion-existente');
    const btnCancelarEdicion = document.getElementById('btn-cancelar-edicion');

    if (btnEditarValoracion && formEditarValoracion && valoracionExistente) {
        btnEditarValoracion.addEventListener('click', function() {
            valoracionExistente.style.display = 'none';
            formEditarValoracion.style.display = 'block';
        });
    }

    if (btnCancelarEdicion && formEditarValoracion && valoracionExistente) {
        btnCancelarEdicion.addEventListener('click', function() {
            formEditarValoracion.style.display = 'none';
            valoracionExistente.style.display = 'block';
        });
    }

});
