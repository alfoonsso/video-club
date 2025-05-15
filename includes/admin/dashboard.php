<?php
// Obtener estadísticas para el dashboard

// Total de películas
$query = "SELECT COUNT(*) as total FROM peliculas";
$total_peliculas = $conexion->query($query)->fetch_assoc()['total'];

// Total de usuarios
$query = "SELECT COUNT(*) as total FROM usuarios";
$total_usuarios = $conexion->query($query)->fetch_assoc()['total'];

// Total de pedidos
$query = "SELECT COUNT(*) as total FROM pedidos";
$total_pedidos = $conexion->query($query)->fetch_assoc()['total'];

// Total de ventas (suma del total de todos los pedidos)
$query = "SELECT SUM(total) as total FROM pedidos";
$resultado = $conexion->query($query);
$total_ventas = $resultado->fetch_assoc()['total'] ?? 0;

// Pedidos recientes con paginación
$pagina_actual_pr = isset($_GET['pagina_pr']) ? (int)$_GET['pagina_pr'] : 1;
$resultados_por_pagina_pr = 5; // Puedes ajustar este número
$offset_pr = ($pagina_actual_pr - 1) * $resultados_por_pagina_pr;

$query_total_pr = "SELECT COUNT(*) as total FROM pedidos";
$total_pedidos_pr_count = $conexion->query($query_total_pr)->fetch_assoc()['total'];
$total_paginas_pr = ceil($total_pedidos_pr_count / $resultados_por_pagina_pr);

$query_pedidos_recientes = "SELECT p.*, u.nombre as usuario_nombre 
                            FROM pedidos p 
                            JOIN usuarios u ON p.usuario_id = u.id 
                            ORDER BY p.fecha DESC 
                            LIMIT ? OFFSET ?";
$stmt_pedidos_recientes = $conexion->prepare($query_pedidos_recientes);
$stmt_pedidos_recientes->bind_param('ii', $resultados_por_pagina_pr, $offset_pr);
$stmt_pedidos_recientes->execute();
$resultado_pr = $stmt_pedidos_recientes->get_result();
$pedidos_recientes = [];

if ($resultado_pr && $resultado_pr->num_rows > 0) {
    while ($pedido = $resultado_pr->fetch_assoc()) {
        $pedidos_recientes[] = $pedido;
    }
}

// Películas con poco stock con paginación
$pagina_actual_ps = isset($_GET['pagina_ps']) ? (int)$_GET['pagina_ps'] : 1;
$resultados_por_pagina_ps = 5; // Ajustado de 2 a 5 para mejor paginación
$offset_ps = ($pagina_actual_ps - 1) * $resultados_por_pagina_ps;

$query_total_ps = "SELECT COUNT(*) as total FROM peliculas WHERE stock < 5";
$total_peliculas_ps_count = $conexion->query($query_total_ps)->fetch_assoc()['total'];
$total_paginas_ps = ceil($total_peliculas_ps_count / $resultados_por_pagina_ps);

$query_poco_stock = "SELECT id, titulo, director, stock FROM peliculas WHERE stock < 5 ORDER BY stock ASC LIMIT ? OFFSET ?";
$stmt_poco_stock = $conexion->prepare($query_poco_stock);
$stmt_poco_stock->bind_param('ii', $resultados_por_pagina_ps, $offset_ps);
$stmt_poco_stock->execute();
$resultado_ps = $stmt_poco_stock->get_result();
$poco_stock = [];

if ($resultado_ps && $resultado_ps->num_rows > 0) {
    while ($pelicula = $resultado_ps->fetch_assoc()) {
        $poco_stock[] = $pelicula;
    }
}
?>

<div class="panel-header">
    <h2>Dashboard</h2>
    <div class="panel-actions">
        <span class="fecha-actual"><?php echo date('d M, Y'); ?></span>
    </div>
</div>

<div class="dashboard-welcome">
    <h3>Bienvenido, <?php echo $_SESSION['usuario_nombre']; ?></h3>
    <p>Aquí tienes un resumen del estado actual de tu tienda de películas.</p>
</div>

<div class="dashboard-cards">
    <div class="dashboard-card">
        <div class="card-icon peliculas">
            <i class="fas fa-film"></i>
        </div>
        <div class="card-info">
            <h3>Total Películas</h3>
            <p><?php echo $total_peliculas; ?></p>
        </div>
    </div>
    
    <div class="dashboard-card">
        <div class="card-icon usuarios">
            <i class="fas fa-users"></i>
        </div>
        <div class="card-info">
            <h3>Total Usuarios</h3>
            <p><?php echo $total_usuarios; ?></p>
        </div>
    </div>
    
    <div class="dashboard-card">
        <div class="card-icon pedidos">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="card-info">
            <h3>Total Pedidos</h3>
            <p><?php echo $total_pedidos; ?></p>
        </div>
    </div>
    
    <div class="dashboard-card">
        <div class="card-icon ventas">
            <i class="fas fa-euro-sign"></i>
        </div>
        <div class="card-info">
            <h3>Total Ventas</h3>
            <p><?php echo formatearPrecio($total_ventas); ?></p>
        </div>
    </div>
</div>

<div class="admin-sections">
    <div class="admin-section">
        <div class="section-header">
            <h3><i class="fas fa-shopping-cart"></i> Pedidos Recientes</h3>
            <a href="admin.php?accion=pedidos" class="ver-todos">Ver todos</a>
        </div>
        
        <?php if (!empty($pedidos_recientes)): ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Cliente</th>
                            <th>Fecha</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos_recientes as $pedido): ?>
                            <tr>
                                <td><strong>#<?php echo $pedido['id']; ?></strong></td>
                                <td><?php echo $pedido['usuario_nombre']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></td>
                                <td><strong><?php echo formatearPrecio($pedido['total']); ?></strong></td>
                                <td>
                                    <span class="estado-badge <?php echo $pedido['estado']; ?>">
                                        <?php echo ucfirst($pedido['estado']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php
                    $params_for_pr_nav = ['accion' => 'dashboard'];
                    if (isset($_GET['pagina_ps'])) {
                        $params_for_pr_nav['pagina_ps'] = $_GET['pagina_ps'];
                    }
                    echo generarPaginacion($pagina_actual_pr, $total_paginas_pr, $params_for_pr_nav, 'admin.php');
                ?>
            </div>
        <?php else: ?>
            <p class="no-items">No hay pedidos recientes.</p>
        <?php endif; ?>
    </div>

    <div class="admin-section">
        <div class="section-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Películas con Poco Stock</h3>
            <a href="catalogo.php" class="ver-todos">Ver catálogo</a>
        </div>
        
        <?php if (!empty($poco_stock)): ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Título</th>
                            <th>Director</th>
                            <th>Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($poco_stock as $pelicula): ?>
                            <tr>
                                <td><strong>#<?php echo $pelicula['id']; ?></strong></td>
                                <td><?php echo $pelicula['titulo']; ?></td>
                                <td><?php echo $pelicula['director']; ?></td>
                                <td>
                                    <span class="stock-badge <?php echo $pelicula['stock'] <= 0 ? 'agotado' : 'bajo'; ?>">
                                        <?php echo $pelicula['stock']; ?> unidades
                                    </span>
                                </td>
                                <td>
                                    <a href="admin.php?accion=editar_pelicula&id=<?php echo $pelicula['id']; ?>" class="btn btn-outline-sm">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php
                    $params_for_ps_nav = ['accion' => 'dashboard'];
                    if (isset($_GET['pagina_pr'])) {
                        $params_for_ps_nav['pagina_pr'] = $_GET['pagina_pr'];
                    }
                    echo generarPaginacion($pagina_actual_ps, $total_paginas_ps, $params_for_ps_nav, 'admin.php');
                ?>
            </div>
            <?php else: ?>
                <p class="no-items">No hay películas con poco stock.</p>
            <?php endif; ?>
    </div>
</div>

<style>
    .dashboard-welcome {
        margin-bottom: 3rem;
    }
    
    .dashboard-welcome h3 {
        font-size: 2.2rem;
        color: var(--negro);
        margin-bottom: 0.8rem;
    }
    
    .dashboard-welcome p {
        color: var(--gris-oscuro);
    }
    
    .panel-actions {
        display: flex;
        align-items: center;
    }
    
    .fecha-actual {
        font-size: 1.4rem;
        color: var(--gris-oscuro);
        font-weight: 500;
    }
    
    .admin-sections {
        display: grid;
        grid-template-columns: 1fr;
        gap: 3rem;
        margin-top: 4rem;
    }
    
    @media (min-width: 1024px) {
        .admin-sections {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    .admin-section {
        background-color: var(--blanco);
        border-radius: var(--border-radius);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        padding: 2.5rem;
        border: 1px solid var(--gris-claro);
    }
    
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid var(--gris-claro);
    }
    
    .section-header h3 {
        font-size: 1.8rem;
        color: var(--negro);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .section-header h3 i {
        color: var(--primario);
    }
    
    .ver-todos {
        font-size: 1.4rem;
        color: var(--primario);
        font-weight: 500;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--gris-oscuro);
    }
    
    .empty-state i {
        font-size: 5rem;
        color: var(--gris);
        margin-bottom: 1.5rem;
    }
    
    .empty-state p {
        font-size: 1.6rem;
    }
    
    .stock-badge {
        display: inline-block;
        padding: 0.6rem 1rem;
        border-radius: 1rem;
        font-size: 1.2rem;
        font-weight: 600;
    }
    
    .stock-badge.agotado {
        background-color: rgba(244, 67, 54, 0.1);
        color: #F44336;
    }
    
    .stock-badge.bajo {
        background-color: rgba(255, 179, 0, 0.1);
        color: #FFB300;
    }
</style> 