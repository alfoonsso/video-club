/**
 * Módulo para gestionar las valoraciones de películas
 */
document.addEventListener('DOMContentLoaded', function() {
    iniciarValoraciones();
});

/**
 * Función para inicializar las valoraciones
 */
function iniciarValoraciones() {
    const formValoracion = document.getElementById('valoracion-form');
    
    if (formValoracion) {
        formValoracion.addEventListener('submit', function(event) {
            event.preventDefault();
            
            const formData = new FormData(this);
            
            // Añadir token CSRF si existe
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            if (csrfToken) {
                formData.append('csrf_token', csrfToken);
            }
            
            fetch('controllers/valoraciones.php?accion=agregar', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    // Limpiar el formulario
                    this.reset();
                    
                    // Añadir la nueva valoración al DOM
                    const valoracionesContenedor = document.querySelector('.valoraciones-contenedor');
                    if (valoracionesContenedor) {
                        valoracionesContenedor.insertAdjacentHTML('afterbegin', data.html);
                    }
                    
                    mostrarNotificacion('Valoración añadida correctamente', 'exito');
                } else {
                    mostrarNotificacion(data.mensaje, 'error');
                }
            })
            .catch(error => {
                mostrarNotificacion('Error al añadir la valoración', 'error');
                console.error('Error:', error);
            });
        });
    }
    
    // Inicializar estrellas interactivas
    inicializarEstrellasInteractivas();
}

/**
 * Función para inicializar las estrellas interactivas
 */
function inicializarEstrellasInteractivas() {
    const contenedorEstrellas = document.querySelector('.estrellas-valoracion');
    
    if (contenedorEstrellas) {
        const estrellas = contenedorEstrellas.querySelectorAll('.estrella');
        const inputValoracion = document.getElementById('puntuacion');
        
        estrellas.forEach((estrella, index) => {
            // Evento al pasar el mouse
            estrella.addEventListener('mouseover', () => {
                // Iluminar estrellas hasta la actual
                for (let i = 0; i <= index; i++) {
                    estrellas[i].classList.add('activa');
                }
            });
            
            // Evento al quitar el mouse
            estrella.addEventListener('mouseout', () => {
                // Restaurar estado basado en la valoración seleccionada
                const valorSeleccionado = parseInt(inputValoracion.value) || 0;
                
                estrellas.forEach((e, i) => {
                    if (i < valorSeleccionado) {
                        e.classList.add('activa');
                    } else {
                        e.classList.remove('activa');
                    }
                });
            });
            
            // Evento al hacer clic
            estrella.addEventListener('click', () => {
                // Establecer valoración
                const nuevaValoracion = index + 1;
                inputValoracion.value = nuevaValoracion;
                
                // Actualizar estrellas
                estrellas.forEach((e, i) => {
                    if (i < nuevaValoracion) {
                        e.classList.add('activa');
                    } else {
                        e.classList.remove('activa');
                    }
                });
            });
        });
    }
}

/**
 * Función para mostrar notificaciones
 */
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