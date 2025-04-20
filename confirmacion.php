<?php
require_once 'includes/header.php';

// Verificar si hay un pedido confirmado en sesión
if (!isset($_SESSION['pedido_id'])) {
    $_SESSION['mensaje'] = 'No hay información de pedido para mostrar';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('index.php');
}

$pedido_id = $_SESSION['pedido_id'];

// Obtener datos del pedido
$conexion = conectarDB();
$query = "SELECT p.*, u.nombre as usuario_nombre, u.email as usuario_email 
          FROM pedidos p 
          JOIN usuarios u ON p.usuario_id = u.id 
          WHERE p.id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $pedido_id);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();

if (!$pedido) {
    $_SESSION['mensaje'] = 'El pedido solicitado no existe';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('index.php');
}

// Obtener detalles del pedido
$query = "SELECT dp.*, p.titulo, p.imagen 
          FROM detalle_pedido dp 
          JOIN peliculas p ON dp.pelicula_id = p.id 
          WHERE dp.pedido_id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $pedido_id);
$stmt->execute();
$resultado = $stmt->get_result();
$detalles = [];

while ($detalle = $resultado->fetch_assoc()) {
    $detalles[] = $detalle;
}

// Limpiar la información de la sesión
unset($_SESSION['pedido_id']);

// Cerrar conexión
$conexion->close();
?>

<section class="confirmacion-pagina">
    <div class="contenedor">
        <div class="confirmacion-header">
            <i class="fas fa-check-circle"></i>
            <h1 class="titulo-pagina">¡Pedido Confirmado!</h1>
            <p class="confirmacion-mensaje">Gracias por tu compra. Tu pedido ha sido procesado correctamente.</p>
        </div>
        
        <div class="confirmacion-contenido">
            <div class="confirmacion-info">
                <div class="info-pedido">
                    <h2>Detalles del Pedido</h2>
                    <ul>
                        <li><strong>Número de Pedido:</strong> #<?php echo $pedido_id; ?></li>
                        <li><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></li>
                        <li><strong>Total:</strong> <?php echo formatearPrecio($pedido['total']); ?></li>
                        <li><strong>Estado:</strong> <span class="estado-pedido"><?php echo ucfirst($pedido['estado']); ?></span></li>
                    </ul>
                </div>
                
                <div class="info-envio">
                    <h2>Información de Envío</h2>
                    <ul>
                        <li><strong>Nombre:</strong> <?php echo $pedido['usuario_nombre']; ?></li>
                        <li><strong>Email:</strong> <?php echo $pedido['usuario_email']; ?></li>
                        <li><strong>Dirección:</strong> <?php echo $pedido['direccion']; ?></li>
                        <li><strong>Código Postal:</strong> <?php echo $pedido['codigo_postal']; ?></li>
                        <li><strong>Ciudad:</strong> <?php echo $pedido['ciudad']; ?></li>
                        <li><strong>País:</strong> <?php echo $pedido['pais']; ?></li>
                    </ul>
                </div>
            </div>
            
            <div class="confirmacion-productos">
                <h2>Productos</h2>
                <div class="productos-lista">
                    <?php foreach ($detalles as $detalle): ?>
                        <div class="producto-item">
                            <div class="producto-imagen">
                                <img src="assets/img/peliculas/<?php echo $detalle['imagen']; ?>" alt="<?php echo $detalle['titulo']; ?>">
                            </div>
                            <div class="producto-info">
                                <h3><?php echo $detalle['titulo']; ?></h3>
                                <p>Cantidad: <?php echo $detalle['cantidad']; ?></p>
                                <p>Precio: <?php echo formatearPrecio($detalle['precio_unitario']); ?></p>
                                <p>Subtotal: <?php echo formatearPrecio($detalle['precio_unitario'] * $detalle['cantidad']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="confirmacion-resumen">
                <div class="resumen-fila">
                    <span>Subtotal:</span>
                    <span><?php echo formatearPrecio($pedido['total']); ?></span>
                </div>
                <div class="resumen-fila">
                    <span>Envío:</span>
                    <span>Gratis</span>
                </div>
                <div class="resumen-fila total">
                    <span>Total:</span>
                    <span><?php echo formatearPrecio($pedido['total']); ?></span>
                </div>
            </div>
            
            <div class="confirmacion-instrucciones">
                <h2>¿Qué sucede ahora?</h2>
                <ol>
                    <li>Tu pedido será procesado y enviado en las próximas 24-48 horas.</li>
                    <li>Puedes ver el estado de tu pedido en cualquier momento en la sección <a href="mis-pedidos.php">Mis Pedidos</a>.</li>
                </ol>
            </div>
            
            <div class="confirmacion-acciones">
                <a href="index.php" class="btn btn-secundario">Volver a la Tienda</a>
                <a href="mis-pedidos.php" class="btn btn-primario">Ver Mis Pedidos</a>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?> 