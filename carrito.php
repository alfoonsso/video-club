<?php
require_once 'includes/header.php';

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    $_SESSION['mensaje'] = 'Debe iniciar sesión para acceder al carrito';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('login.php');
}

// Obtener el carrito del usuario
$conexion = conectarDB();
$usuario_id = $_SESSION['usuario_id'];

$query = "SELECT c.*, p.titulo, p.precio, p.imagen, p.stock 
          FROM carrito c 
          JOIN peliculas p ON c.pelicula_id = p.id 
          WHERE c.usuario_id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$resultado = $stmt->get_result();
$items_carrito = [];
$total = 0;

if ($resultado && $resultado->num_rows > 0) {
    while ($item = $resultado->fetch_assoc()) {
        $items_carrito[] = $item;
        $total += $item['precio'] * $item['cantidad'];
    }
}

$carrito_esta_vacio = empty($items_carrito);

// Cerrar conexión
$conexion->close();
?>

<section class="carrito-pagina">
    <div class="contenedor">
        <h1 class="titulo-pagina">Carrito de Compra</h1>
        
        <?php if (!empty($items_carrito)): ?>
            <div class="carrito-contenido">
                <div class="carrito-items">
                    <div class="carrito-cabecera">
                        <div class="carrito-col">Imagen</div>
                        <div class="carrito-col">Película</div>
                        <div class="carrito-col">Precio</div>
                        <div class="carrito-col">Cantidad</div>
                        <div class="carrito-col">Subtotal</div>
                        <div class="carrito-col">Acciones</div>
                    </div>

                    <div class="carrito-vacio" <?php if (!$carrito_esta_vacio): ?>style="display: none;"<?php endif; ?>>
                        <i class="fas fa-shopping-cart"></i>
                        <p>No hay productos en el carrito</p>
                        <a href="catalogo.php" class="btn btn-primario">Ver Catálogo</a>
                    </div>
                    
                    <?php foreach ($items_carrito as $item): ?>
                        <div class="carrito-item" data-id="<?php echo $item['pelicula_id']; ?>">
                            <div class="carrito-col">
                                <img src="assets/img/peliculas/<?php echo $item['imagen']; ?>" alt="<?php echo $item['titulo']; ?>" class="carrito-imagen">
                            </div>
                            
                            <div class="carrito-col">
                                <h3 class="carrito-titulo"><?php echo $item['titulo']; ?></h3>
                            </div>
                            
                            <div class="carrito-col">
                                <p class="carrito-precio"><?php echo formatearPrecio($item['precio']); ?></p>
                            </div>
                            
                            <div class="carrito-col">
                                <div class="carrito-cantidad">
                                    <button class="decrementar" data-accion="decrementar">-</button>
                                    <input type="number" value="<?php echo $item['cantidad']; ?>" min="1" max="<?php echo $item['stock']; ?>" readonly>
                                    <button class="incrementar" data-accion="incrementar">+</button>
                                </div>
                            </div>
                            
                            <div class="carrito-col">
                                <p class="carrito-subtotal"><?php echo formatearPrecio($item['precio'] * $item['cantidad']); ?></p>
                            </div>
                            
                            <div class="carrito-col">
                                <button class="eliminar-carrito" data-id="<?php echo $item['pelicula_id']; ?>">Eliminar</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="carrito-resumen" <?php if ($carrito_esta_vacio): ?>style="display: none;"<?php endif; ?>>
                    <h2>Resumen del Pedido</h2>
                    
                    <div class="resumen-info">
                        <div class="resumen-fila">
                            <span>Total:</span>
                            <span class="carrito-total-valor"><?php echo formatearPrecio($total); ?></span>
                        </div>
                    </div>
                    
                    <div class="resumen-acciones">
                        <a href="catalogo.php" class="btn btn-secundario">Seguir Comprando</a>
                        <a href="checkout.php" class="btn btn-primario">Finalizar Compra</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="carrito-vacio">
                <p>No hay productos en el carrito</p>
                <a href="catalogo.php" class="btn btn-primario">Ver Catálogo</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Actualizar cantidad de productos
        const botonesCantidad = document.querySelectorAll('.carrito-cantidad button');
        
        if (botonesCantidad.length > 0) {
            botonesCantidad.forEach(boton => {
                boton.addEventListener('click', function() {
                    const accion = this.getAttribute('data-accion');
                    const item = this.closest('.carrito-item');
                    const peliculaId = item.getAttribute('data-id');
                    const inputCantidad = this.parentElement.querySelector('input');
                    let cantidad = parseInt(inputCantidad.value);
                    
                    // Aplicamos la operación según el botón pulsado
                    if (accion === 'incrementar') {
                        cantidad = cantidad + 1; // Incrementamos exactamente en 1
                    } else if (accion === 'decrementar' && cantidad > 1) {
                        cantidad = cantidad - 1; // Decrementamos exactamente en 1
                    }
                    
                    // Asignamos la nueva cantidad al input
                    inputCantidad.value = cantidad;
                    
                    // Actualizar carrito en la base de datos
                    actualizarCantidad(peliculaId, cantidad, item);
                });
            });
        }
        
        // Eliminar productos del carrito
        const botonesEliminar = document.querySelectorAll('.eliminar-carrito');
        
        if (botonesEliminar.length > 0) {
            botonesEliminar.forEach(boton => {
                boton.addEventListener('click', function() {
                    const peliculaId = this.getAttribute('data-id');
                    eliminarProducto(peliculaId, this.closest('.carrito-item'));
                });
            });
        }
        
        // Función para actualizar cantidad
        function actualizarCantidad(peliculaId, cantidad, item) {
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
                    // Actualizar subtotal
                    const subtotalElement = item.querySelector('.carrito-subtotal');
                    subtotalElement.textContent = data.subtotal;
                    
                    // Actualizar total
                    const totalElement = document.querySelector('.carrito-total-valor');
                    totalElement.textContent = data.total;
                    
                } else {
                    mostrarNotificacion(data.mensaje, 'error');
                }
            })
            .catch(error => {
                mostrarNotificacion('Error al actualizar el carrito', 'error');
                console.error('Error:', error);
            });
        }
        
        // Función para eliminar producto
        function eliminarProducto(peliculaId, item) {
            if (confirm('¿Estás seguro de que deseas eliminar este producto?')) {
                const formData = new FormData();
                formData.append('pelicula_id', peliculaId);
                
                fetch('controllers/carrito.php?accion=eliminar', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.exito) {
                        // Eliminar item del DOM
                        item.remove();
                        
                        // Obtener elementos necesarios
                        const carritoContenido = document.querySelector('.carrito-contenido');
                        const itemsRestantes = document.querySelectorAll('.carrito-item');

                        // Si no quedan items, mostrar vista de carrito vacío
                        if (itemsRestantes.length === 0) {
                            const seccionCarrito = document.querySelector('.carrito-pagina .contenedor');
                            // Mantener el título y agregar el contenido del carrito vacío
                            seccionCarrito.innerHTML = `
                                <h1 class="titulo-pagina">Carrito de Compra</h1>
                                <div class="carrito-vacio">
                                    <p>No hay productos en el carrito</p>
                                    <a href="catalogo.php" class="btn btn-primario">Ver Catálogo</a>
                                </div>
                            `;
                        } else {
                            // Actualizar total si quedan items
                            const totalElement = document.querySelector('.carrito-total-valor');
                            if (totalElement) totalElement.textContent = data.total;
                        }

                        // Actualizar contador del carrito en el header si existe
                        const contadorCarrito = document.querySelector('.contador-carrito');
                        if (contadorCarrito) {
                            contadorCarrito.textContent = data.total_items || '0';
                        }
                    } else {
                        mostrarNotificacion(data.mensaje, 'error');
                    }
                })
                .catch(error => {
                    mostrarNotificacion('Error al eliminar el producto', 'error');
                    console.error('Error:', error);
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
    });
</script>

<?php require_once 'includes/footer.php'; ?> 