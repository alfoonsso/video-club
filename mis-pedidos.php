<?php
require_once 'includes/header.php';

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    $_SESSION['mensaje'] = 'Debe iniciar sesión para ver sus pedidos';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('login.php');
}

// Configuración de paginación
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$resultados_por_pagina = 10;
$offset = ($pagina_actual - 1) * $resultados_por_pagina;

// Obtener los pedidos del usuario
$conexion = conectarDB();
$usuario_id = $_SESSION['usuario_id'];

// Contar total de pedidos para la paginación
$query_total = "SELECT COUNT(*) as total FROM pedidos WHERE usuario_id = ?";
$stmt_total = $conexion->prepare($query_total);
$stmt_total->bind_param('i', $usuario_id);
$stmt_total->execute();
$resultado_total = $stmt_total->get_result();
$total_pedidos = $resultado_total->fetch_assoc()['total'];
$total_paginas = ceil($total_pedidos / $resultados_por_pagina);

// Obtener los pedidos con paginación
$query = "SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY fecha DESC LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('iii', $usuario_id, $resultados_por_pagina, $offset);
$stmt->execute();
$resultado = $stmt->get_result();
$pedidos = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($pedido = $resultado->fetch_assoc()) {
        $pedidos[] = $pedido;
    }
}

// Cerrar conexión
$conexion->close();
?>

<section class="pedidos-pagina">
    <div class="contenedor">  
    <h1 class="titulo-pagina">Mis Pedidos</h1>
        <?php if ($total_paginas > 1 && !empty($pedidos)): ?>
            <div class="paginacion paginacion-superior">
                <?php echo generarPaginacion($pagina_actual, $total_paginas, [], 'mis-pedidos.php'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($pedidos)): ?>
            <div class="pedidos-lista">
                <?php foreach ($pedidos as $pedido): ?>
                    <div class="pedido">
                        <div class="pedido-cabecera">
                            <div class="pedido-numero">
                                <h3>Pedido #<?php echo $pedido['id']; ?></h3>
                            </div>
                            
                            <div class="pedido-meta">
                                <p class="pedido-fecha">
                                    <span>Fecha:</span> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?>
                                </p>
                                
                                <p class="pedido-total">
                                    <span>Total:</span> <?php echo formatearPrecio($pedido['total']); ?>
                                </p>
                                
                                <p class="pedido-estado <?php echo $pedido['estado']; ?>">
                                    <span>Estado:</span> 
                                    <?php 
                                    switch($pedido['estado']) {
                                        case 'pendiente':
                                            echo 'Pendiente';
                                            break;
                                        case 'enviado':
                                            echo 'Enviado';
                                            break;
                                        case 'entregado':
                                            echo 'Entregado';
                                            break;
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="pedido-detalles">
                            <button class="btn-ver-detalles" data-id="<?php echo $pedido['id']; ?>">Ver Detalles</button>
                            
                            <div class="pedido-detalle-contenido" id="pedido-<?php echo $pedido['id']; ?>">
                                <p class="cargando">Cargando detalles...</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($total_paginas > 1): ?>
                <div class="paginacion">
                    <?php echo generarPaginacion($pagina_actual, $total_paginas, [], 'mis-pedidos.php'); ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="sin-pedidos">
                <p>No tienes pedidos realizados todavía.</p>
                <a href="catalogo.php" class="btn btn-primario">Ver Catálogo</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Botones para ver detalles de pedido
        const botonesVerDetalles = document.querySelectorAll('.btn-ver-detalles');
        
        if (botonesVerDetalles.length > 0) {
            botonesVerDetalles.forEach(boton => {
                boton.addEventListener('click', function() {
                    const pedidoId = this.getAttribute('data-id');
                    const detalleContenido = document.getElementById('pedido-' + pedidoId);
                    
                    // Toggle mostrar/ocultar detalles
                    if (detalleContenido.classList.contains('mostrar')) {
                        detalleContenido.classList.remove('mostrar');
                        this.textContent = 'Ver Detalles';
                    } else {
                        detalleContenido.classList.add('mostrar');
                        this.textContent = 'Ocultar Detalles';
                        
                        // Cargar detalles si no se han cargado antes
                        if (detalleContenido.querySelector('.cargando')) {
                            cargarDetallesPedido(pedidoId, detalleContenido);
                        }
                    }
                });
            });
        }
        
        // Función para cargar detalles de un pedido
        function cargarDetallesPedido(pedidoId, contenedor) {
            fetch('controllers/pedidos.php?accion=detalles&pedido_id=' + pedidoId)
                .then(response => response.json())
                .then(data => {
                    if (data.exito) {
                        let html = '<div class="detalle-pedido">';
                        html += '<div class="detalle-pedido-cabecera">';
                        html += '<div>Película</div>';
                        html += '<div>Precio</div>';
                        html += '<div>Cantidad</div>';
                        html += '<div>Subtotal</div>';
                        html += '</div>';
                        
                        data.detalles.forEach(detalle => {
                            html += '<div class="detalle-pedido-item">';
                            html += '<div>' + detalle.titulo + '</div>';
                            html += '<div>' + detalle.precio_unitario + '</div>';
                            html += '<div>' + detalle.cantidad + '</div>';
                            html += '<div>' + detalle.subtotal + '</div>';
                            html += '</div>';
                        });
                        
                        html += '</div>';
                        
                        contenedor.innerHTML = html;
                    } else {
                        contenedor.innerHTML = '<p class="error">Error al cargar los detalles: ' + data.mensaje + '</p>';
                    }
                })
                .catch(error => {
                    contenedor.innerHTML = '<p class="error">Error al cargar los detalles</p>';
                    console.error('Error:', error);
                });
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>