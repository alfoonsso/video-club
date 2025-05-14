<?php
// Obtener todos los pedidos
$query = "SELECT p.*, u.nombre as usuario_nombre 
          FROM pedidos p 
          JOIN usuarios u ON p.usuario_id = u.id 
          ORDER BY p.fecha DESC";
$resultado = $conexion->query($query);
$pedidos = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($pedido = $resultado->fetch_assoc()) {
        $pedidos[] = $pedido;
    }
}

// Cambiar estado del pedido si se solicita
if (isset($_GET['cambiar_estado'])) {
    $pedido_id = filter_var($_GET['pedido_id'] ?? 0, FILTER_VALIDATE_INT);
    $nuevo_estado = $_GET['nuevo_estado'] ?? '';
    
    if ($pedido_id && in_array($nuevo_estado, ['pendiente', 'enviado', 'entregado'])) {
        $query = "UPDATE pedidos SET estado = ? WHERE id = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('si', $nuevo_estado, $pedido_id);
        
        if ($stmt->execute()) {
            $_SESSION['mensaje_tipo'] = 'exito';
        } else {
            $_SESSION['mensaje_tipo'] = 'error';
        }
        
        redirigir('admin.php?accion=pedidos');
    }
}

// Obtener detalles de un pedido específico si se solicita
$mostrar_detalles = false;
$detalles_pedido = [];
$pedido_actual = null;

if (isset($_GET['ver_detalles'])) {
    $pedido_id = filter_var($_GET['ver_detalles'] ?? 0, FILTER_VALIDATE_INT);
    
    if ($pedido_id) {
        // Obtener información del pedido
        $query = "SELECT p.*, u.nombre as usuario_nombre, u.email as usuario_email 
                  FROM pedidos p 
                  JOIN usuarios u ON p.usuario_id = u.id 
                  WHERE p.id = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('i', $pedido_id);
        $stmt->execute();
        $pedido_actual = $stmt->get_result()->fetch_assoc();
        
        if ($pedido_actual) {
            // Obtener detalles del pedido
            $query = "SELECT dp.*, p.titulo, p.imagen 
                      FROM detalle_pedido dp 
                      JOIN peliculas p ON dp.pelicula_id = p.id 
                      WHERE dp.pedido_id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('i', $pedido_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            while ($detalle = $resultado->fetch_assoc()) {
                $detalles_pedido[] = $detalle;
            }
            
            $mostrar_detalles = true;
        }
    }
} else {
    // Configuración de paginación
    $pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    $resultados_por_pagina = 10;
    $offset = ($pagina_actual - 1) * $resultados_por_pagina;

    // Contar total de pedidos para la paginación
    $query_total = "SELECT COUNT(*) as total FROM pedidos";
    $resultado_total = $conexion->query($query_total);
    $total_pedidos = $resultado_total->fetch_assoc()['total'];
    $total_paginas = ceil($total_pedidos / $resultados_por_pagina);

    // Obtener pedidos con paginación
    $query = "SELECT p.*, u.nombre as usuario_nombre 
              FROM pedidos p 
              JOIN usuarios u ON p.usuario_id = u.id 
              ORDER BY p.fecha DESC LIMIT ? OFFSET ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $resultados_por_pagina, $offset);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $pedidos = [];

    if ($resultado && $resultado->num_rows > 0) {
        while ($pedido = $resultado->fetch_assoc()) {
            $pedidos[] = $pedido;
        }
    }
}
?>

<div class="panel-header">
    <h2>Gestión de Pedidos</h2>
</div>

<?php if (!empty($pedidos)): ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Cliente</th>
                <th>Fecha</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Dirección</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pedidos as $pedido): ?>
                <tr>
                    <td><?php echo $pedido['id']; ?></td>
                    <td><?php echo $pedido['usuario_nombre']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></td>
                    <td><?php echo formatearPrecio($pedido['total']); ?></td>
                    <td>
                        <span class="estado-<?php echo $pedido['estado']; ?>">
                            <?php echo ucfirst($pedido['estado']); ?>
                        </span>
                    </td>
                    <td>
                        <?php echo $pedido['ciudad']; ?>, <?php echo $pedido['pais']; ?>
                    </td>
                    <td class="acciones">
                        <select name="nuevo_estado" class="select-estado" 
                                onchange="cambiarEstado(<?php echo $pedido['id']; ?>, this.value)">
                            <option value="pendiente" <?php echo $pedido['estado'] === 'pendiente' ? 'selected' : ''; ?>>
                                Pendiente
                            </option>
                            <option value="enviado" <?php echo $pedido['estado'] === 'enviado' ? 'selected' : ''; ?>>
                                Enviado
                            </option>
                            <option value="entregado" <?php echo $pedido['estado'] === 'entregado' ? 'selected' : ''; ?>>
                                Entregado
                            </option>
                        </select>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Paginación -->
    <?php if ($total_paginas > 1): ?>
        <div class="paginacion">
            <?php if ($pagina_actual > 1): ?>
                <a href="admin.php?accion=pedidos&pagina=1" class="btn-pagina"><i class="fas fa-angle-double-left"></i></a>
                <a href="admin.php?accion=pedidos&pagina=<?php echo $pagina_actual - 1; ?>" class="btn-pagina"><i class="fas fa-angle-left"></i></a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $pagina_actual - 2); $i <= min($total_paginas, $pagina_actual + 2); $i++): ?>
                <a href="admin.php?accion=pedidos&pagina=<?php echo $i; ?>" class="btn-pagina <?php echo $i === $pagina_actual ? 'activa' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($pagina_actual < $total_paginas): ?>
                <a href="admin.php?accion=pedidos&pagina=<?php echo $pagina_actual + 1; ?>" class="btn-pagina"><i class="fas fa-angle-right"></i></a>
                <a href="admin.php?accion=pedidos&pagina=<?php echo $total_paginas; ?>" class="btn-pagina"><i class="fas fa-angle-double-right"></i></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <p>No hay pedidos registrados</p>
<?php endif; ?>

<style>
    .detalles-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .detalles-info {
        display: grid;
        grid-template-columns: 1fr;
        gap: 2rem;
        margin-bottom: 3rem;
    }
    
    @media (min-width: 768px) {
        .detalles-info {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    .detalles-cliente,
    .detalles-envio,
    .detalles-estado {
        background-color: var(--gris-claro);
        padding: 2rem;
        border-radius: 0.5rem;
    }
    
    .detalles-cliente h4,
    .detalles-envio h4,
    .detalles-estado h4,
    .detalles-productos h4 {
        margin-bottom: 1.5rem;
        font-size: 1.8rem;
    }
    
    .detalles-productos {
        margin-top: 3rem;
    }
    
    .cambiar-estado {
        margin-top: 1.5rem;
    }
    
    .select-estado {
    padding: 0.5rem;
    border: 1px solid var(--gris-claro);
    border-radius: 0.3rem;
    background-color: var(--blanco);
    font-size: 1.3rem;
    cursor: pointer;
}

    .select-estado:hover {
        border-color: var(--primario);
    }   
    
    .estado-pendiente {
        background-color: rgba(255, 152, 0, 0.1);
        color: #FF9800;
        padding: 0.3rem 0.8rem;
        border-radius: 0.5rem;
        font-size: 1.2rem;
    }
    
    .estado-enviado {
        background-color: rgba(33, 150, 243, 0.1);
        color: #2196F3;
        padding: 0.3rem 0.8rem;
        border-radius: 0.5rem;
        font-size: 1.2rem;
    }
    
    .estado-entregado {
        background-color: rgba(76, 175, 80, 0.1);
        color: #4CAF50;
        padding: 0.3rem 0.8rem;
        border-radius: 0.5rem;
        font-size: 1.2rem;
    }
    
    .estado-cancelado {
        background-color: rgba(244, 67, 54, 0.1);
        color: #F44336;
        padding: 0.3rem 0.8rem;
        border-radius: 0.5rem;
        font-size: 1.2rem;
    }
    
    .paginacion {
        display: flex;
        justify-content: center;
        margin-top: 2rem;
        gap: 0.5rem;
    }
    
    .btn-pagina {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 3rem;
        height: 3rem;
        background-color: var(--gris-claro);
        color: var(--texto);
        border-radius: var(--border-radius);
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .btn-pagina.activa {
        background-color: var(--primario);
        color: white;
    }
    
    .btn-pagina:hover {
        background-color: var(--primario-claro);
        color: var(--blanco);
    }
    
    .volver-enlace {
        margin-bottom: 1.5rem;
    }
</style> 
<script>
    function cambiarEstado(pedidoId, nuevoEstado) {
        if (confirm('¿Estás seguro de cambiar el estado del pedido?')) {
            window.location.href = `admin.php?accion=pedidos&cambiar_estado=1&pedido_id=${pedidoId}&nuevo_estado=${nuevoEstado}`;
        }
    }
</script>