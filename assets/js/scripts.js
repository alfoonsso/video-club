/**
 * Scripts principales para VideoClub Online
 */

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar todas las funcionalidades
    iniciarMenuResponsivo();
    iniciarCarrito();
    iniciarFiltros();
    iniciarValoraciones();
});

// Función para inicializar funcionalidades del carrito
function iniciarCarrito() {
    // Botones para añadir películas al carrito
    const botonesAñadir = document.querySelectorAll('.añadir-carrito');
    
    if (botonesAñadir.length > 0) {
        botonesAñadir.forEach(boton => {
            boton.addEventListener('click', añadirPeliculaCarrito);
        });
    }
    
    // Botones para incrementar/decrementar cantidad en el carrito
    const botonesCantidad = document.querySelectorAll('.carrito-cantidad button');
    
    if (botonesCantidad.length > 0) {
        botonesCantidad.forEach(boton => {
            boton.addEventListener('click', actualizarCantidadCarrito);
        });
    }
    
    // Botones para eliminar películas del carrito
    const botonesEliminar = document.querySelectorAll('.eliminar-carrito');
    
    if (botonesEliminar.length > 0) {
        botonesEliminar.forEach(boton => {
            boton.addEventListener('click', eliminarPeliculaCarrito);
        });
    }
}

// Función para añadir una película al carrito
function añadirPeliculaCarrito(event) {
    event.preventDefault();
    
    const peliculaId = this.getAttribute('data-id');
    
    // Realizar petición AJAX para añadir la película al carrito
    const formData = new FormData();
    formData.append('pelicula_id', peliculaId);
    
    fetch('controllers/carrito.php?accion=agregar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.exito) {
            mostrarNotificacion('Película añadida al carrito', 'exito');
            
            // Actualizar contador del carrito
            const contadorCarrito = document.querySelector('.contador-carrito');
            if (contadorCarrito) {
                // Si no existe el contador, lo creamos
                if (!document.querySelector('.contador-carrito')) {
                    const btnCarrito = document.querySelector('.btn-carrito');
                    const contador = document.createElement('span');
                    contador.className = 'contador-carrito';
                    btnCarrito.appendChild(contador);
                }
                contadorCarrito.textContent = data.total_items;
                contadorCarrito.style.display = data.total_items > 0 ? 'flex' : 'none';
            }
        } else {
            mostrarNotificacion(data.mensaje, 'error');
        }
    })
    .catch(error => {
        mostrarNotificacion('Error al añadir la película al carrito', 'error');
        console.error('Error:', error);
    });
}

// Función para actualizar la cantidad de una película en el carrito
function actualizarCantidadCarrito() {
    const accion = this.getAttribute('data-accion');
    const peliculaId = this.closest('.carrito-item').getAttribute('data-id');
    const inputCantidad = this.parentElement.querySelector('input');
    let cantidad = parseInt(inputCantidad.value);
    
    if (accion === 'incrementar') {
        cantidad++;
    } else if (accion === 'decrementar' && cantidad > 1) {
        cantidad--;
    }
    
    inputCantidad.value = cantidad;
    
    // Realizar petición AJAX para actualizar la cantidad
    const formData = new FormData();
    formData.append('pelicula_id', peliculaId);
    formData.append('cantidad', cantidad);
    
    fetch('controllers/carrito.php?accion=actualizar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.exito) {
            // Actualizar subtotal y total
            const subtotalElement = this.closest('.carrito-item').querySelector('.carrito-subtotal');
            if (subtotalElement) {
                subtotalElement.textContent = data.subtotal;
            }
            
            const totalElement = document.querySelector('.carrito-total-valor');
            if (totalElement) {
                totalElement.textContent = data.total;
            }
        } else {
            mostrarNotificacion(data.mensaje, 'error');
        }
    })
    .catch(error => {
        mostrarNotificacion('Error al actualizar el carrito', 'error');
        console.error('Error:', error);
    });
}

// Función para eliminar una película del carrito
function eliminarPeliculaCarrito() {
    const peliculaId = this.closest('.carrito-item').getAttribute('data-id');
    
    // Realizar petición AJAX para eliminar la película
    const formData = new FormData();
    formData.append('pelicula_id', peliculaId);
    
    fetch('controllers/carrito.php?accion=eliminar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.exito) {
            // Eliminar el elemento del DOM
            this.closest('.carrito-item').remove();
            
            // Actualizar total
            const totalElement = document.querySelector('.carrito-total-valor');
            if (totalElement) {
                totalElement.textContent = data.total;
            }
            
            // Actualizar contador del carrito
            const contadorCarrito = document.querySelector('.contador-carrito');
            if (contadorCarrito) {
                contadorCarrito.textContent = data.total_items;
            }
            
            // Si el carrito está vacío, mostrar mensaje
            /*
            if (data.total_items === 0) {
                const seccionCarrito = document.querySelector('.carrito-pagina .contenedor');
                seccionCarrito.innerHTML = `
                    <h1 class="titulo-pagina">Carrito de Compra</h1>
                    <div class="carrito-vacio">
                        <i class="fas fa-shopping-cart"></i>
                        <p>No hay productos en el carrito</p>
                        <a href="catalogo.php" class="btn btn-primario">Ver Catálogo</a>
                    </div>
                `;
            }
                */
        } else {
            mostrarNotificacion(data.mensaje, 'error');
        }
    })
    .catch(error => {
        mostrarNotificacion('Error al eliminar la película del carrito', 'error');
        console.error('Error:', error);
    });
}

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

// Función para inicializar las valoraciones
function iniciarValoraciones() {
    const formValoracion = document.getElementById('valoracion-form');
    
    if (formValoracion) {
        formValoracion.addEventListener('submit', function(event) {
            event.preventDefault();
            
            const formData = new FormData(this);
            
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