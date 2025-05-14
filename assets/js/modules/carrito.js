/**
 * Módulo para gestionar las funcionalidades del carrito
 */
document.addEventListener('DOMContentLoaded', function() {
    // Botones de agregar al carrito
    const botonesAgregar = document.querySelectorAll('.agregar-carrito');
    if (botonesAgregar.length > 0) {
        botonesAgregar.forEach(boton => {
            boton.addEventListener('click', agregarAlCarrito);
        });
    }
    
    // Botones de actualizar cantidad
    const botonesActualizar = document.querySelectorAll('.actualizar-cantidad');
    if (botonesActualizar.length > 0) {
        botonesActualizar.forEach(boton => {
            boton.addEventListener('click', actualizarCantidad);
        });
    }
    
    // Botones de eliminar del carrito
    const botonesEliminar = document.querySelectorAll('.eliminar-item');
    if (botonesEliminar.length > 0) {
        botonesEliminar.forEach(boton => {
            boton.addEventListener('click', eliminarDelCarrito);
        });
    }
});

/**
 * Función para agregar un producto al carrito
 */
function agregarAlCarrito(e) {
    e.preventDefault();
    const peliculaId = this.dataset.id;
    const cantidad = document.querySelector(`#cantidad-${peliculaId}`) ? 
                    document.querySelector(`#cantidad-${peliculaId}`).value : 1;
    
    // Crear FormData para enviar
    const formData = new FormData();
    formData.append('pelicula_id', peliculaId);
    formData.append('cantidad', cantidad);
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
    
    // Enviar petición AJAX
    fetch('controllers/carrito_controller.php?accion=agregar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.exito) {
            // Actualizar contador del carrito
            actualizarContadorCarrito(data.total_items);
            
            // Mostrar mensaje de éxito
            mostrarNotificacion(data.mensaje, 'exito');
        } else {
            mostrarNotificacion(data.mensaje, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Ha ocurrido un error al agregar al carrito', 'error');
    });
}

/**
 * Función para actualizar la cantidad de un producto en el carrito
 */
function actualizarCantidad(e) {
    e.preventDefault();
    const itemId = this.dataset.id;
    const cantidad = document.querySelector(`#cantidad-${itemId}`).value;
    
    // Crear FormData para enviar
    const formData = new FormData();
    formData.append('item_id', itemId);
    formData.append('cantidad', cantidad);
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
    
    // Enviar petición AJAX
    fetch('controllers/carrito_controller.php?accion=actualizar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.exito) {
            // Actualizar contador del carrito
            actualizarContadorCarrito(data.total_items);
            
            // Actualizar subtotal y total
            if (data.subtotal) {
                document.querySelector(`#subtotal-${itemId}`).textContent = data.subtotal;
            }
            if (data.total) {
                document.querySelector('#total-carrito').textContent = data.total;
            }
            
            // Mostrar mensaje de éxito
            mostrarNotificacion(data.mensaje, 'exito');
        } else {
            mostrarNotificacion(data.mensaje, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Ha ocurrido un error al actualizar el carrito', 'error');
    });
}

/**
 * Función para eliminar un producto del carrito
 */
function eliminarDelCarrito(e) {
    e.preventDefault();
    const itemId = this.dataset.id;
    
    if (confirm('¿Estás seguro de eliminar este producto del carrito?')) {
        // Crear FormData para enviar
        const formData = new FormData();
        formData.append('item_id', itemId);
        formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
        
        // Enviar petición AJAX
        fetch('controllers/carrito_controller.php?accion=eliminar', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.exito) {
                // Eliminar fila de la tabla
                const fila = document.querySelector(`#item-${itemId}`);
                if (fila) {
                    fila.remove();
                }
                
                // Actualizar contador del carrito
                actualizarContadorCarrito(data.total_items);
                
                // Actualizar total
                if (data.total) {
                    document.querySelector('#total-carrito').textContent = data.total;
                }
                
                // Si no hay más productos, mostrar mensaje
                if (data.total_items === 0) {
                    const tablaCarrito = document.querySelector('.tabla-carrito');
                    if (tablaCarrito) {
                        tablaCarrito.innerHTML = '<tr><td colspan="5">No hay productos en el carrito</td></tr>';
                    }
                    
                    const botonesCarrito = document.querySelector('.botones-carrito');
                    if (botonesCarrito) {
                        botonesCarrito.style.display = 'none';
                    }
                }
                
                // Mostrar mensaje de éxito
                mostrarNotificacion(data.mensaje, 'exito');
            } else {
                mostrarNotificacion(data.mensaje, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarNotificacion('Ha ocurrido un error al eliminar del carrito', 'error');
        });
    }
}

/**
 * Función para actualizar el contador del carrito
 */
function actualizarContadorCarrito(total) {
    const contador = document.querySelector('.contador-carrito');
    if (contador) {
        if (total > 0) {
            contador.textContent = total;
            contador.style.display = 'inline-block';
        } else {
            contador.style.display = 'none';
        }
    }
}

/**
 * Función para mostrar notificaciones
 */
function mostrarNotificacion(mensaje, tipo = 'exito') {
    const contenedor = document.querySelector('.alerta-container');
    
    if (!contenedor) {
        const nuevoContenedor = document.createElement('div');
        nuevoContenedor.className = 'contenedor alerta-container';
        document.querySelector('.contenido-principal').prepend(nuevoContenedor);
    }
    
    const notificacion = document.createElement('div');
    notificacion.className = `notificacion ${tipo}`;
    notificacion.textContent = mensaje;
    
    document.querySelector('.alerta-container').appendChild(notificacion);
    
    // Eliminar después de 3 segundos
    setTimeout(() => {
        notificacion.remove();
    }, 3000);
}