<?php
require_once 'config/database.php';
require_once 'includes/funciones.php';

// Iniciar sesión
iniciarSesion();

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    redirigir('login.php');
}

// Obtener información del usuario
$conexion = conectarDB();
$usuario_id = $_SESSION['usuario_id'];

// Obtener datos del usuario
$query = "SELECT id, nombre, email FROM usuarios WHERE id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

// Obtener pedidos del usuario
$pagina_actual_pedidos = isset($_GET['pagina_pedidos']) ? (int)$_GET['pagina_pedidos'] : 1;
$resultados_por_pagina_pedidos = 2;
$offset_pedidos = ($pagina_actual_pedidos - 1) * $resultados_por_pagina_pedidos;

// Contar total de pedidos para la paginación
$query_total_pedidos = "SELECT COUNT(*) as total FROM pedidos WHERE usuario_id = ?";
$stmt_total_pedidos = $conexion->prepare($query_total_pedidos);
$stmt_total_pedidos->bind_param('i', $usuario_id);
$stmt_total_pedidos->execute();
$total_pedidos_count = $stmt_total_pedidos->get_result()->fetch_assoc()['total'];
$total_paginas_pedidos = ceil($total_pedidos_count / $resultados_por_pagina_pedidos);

// Obtener pedidos con paginación
$query_pedidos = "SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY fecha DESC LIMIT ? OFFSET ?";
$stmt_pedidos = $conexion->prepare($query_pedidos);
$stmt_pedidos->bind_param('iii', $usuario_id, $resultados_por_pagina_pedidos, $offset_pedidos);
$stmt_pedidos->execute();
$resultado_pedidos = $stmt_pedidos->get_result();
$pedidos = [];

if ($resultado_pedidos && $resultado_pedidos->num_rows > 0) {
    while ($pedido = $resultado_pedidos->fetch_assoc()) {
        $pedidos[] = $pedido;
    }
}

// Obtener películas valoradas por el usuario
$pagina_actual_valoraciones = isset($_GET['pagina_valoraciones']) ? (int)$_GET['pagina_valoraciones'] : 1;
$resultados_por_pagina_valoraciones = 2; // Puedes ajustar este número
$offset_valoraciones = ($pagina_actual_valoraciones - 1) * $resultados_por_pagina_valoraciones;

// Contar total de valoraciones para la paginación
$query_total_valoraciones = "SELECT COUNT(*) as total FROM valoraciones WHERE usuario_id = ?";
$stmt_total_valoraciones = $conexion->prepare($query_total_valoraciones);
$stmt_total_valoraciones->bind_param('i', $usuario_id);
$stmt_total_valoraciones->execute();
$total_valoraciones_count = $stmt_total_valoraciones->get_result()->fetch_assoc()['total'];
$total_paginas_valoraciones = ceil($total_valoraciones_count / $resultados_por_pagina_valoraciones);

// Obtener valoraciones con paginación
$query_valoraciones = "SELECT v.*, p.titulo, p.imagen 
                       FROM valoraciones v 
                       JOIN peliculas p ON v.pelicula_id = p.id 
                       WHERE v.usuario_id = ? 
                       ORDER BY v.fecha DESC 
                       LIMIT ? OFFSET ?";
$stmt_valoraciones = $conexion->prepare($query_valoraciones);
$stmt_valoraciones->bind_param('iii', $usuario_id, $resultados_por_pagina_valoraciones, $offset_valoraciones);
$stmt_valoraciones->execute();
$resultado_valoraciones = $stmt_valoraciones->get_result();
$valoraciones = [];

if ($resultado_valoraciones && $resultado_valoraciones->num_rows > 0) {
    while ($valoracion = $resultado_valoraciones->fetch_assoc()) {
        $valoraciones[] = $valoracion;
    }
}

// Título de la página
$titulo = 'Mi Cuenta';

// Incluir el header
require_once 'includes/header.php';
?>

<section class="mi-cuenta">
    <div class="contenedor">
        <h1 class="titulo-pagina">Mi Cuenta</h1>
        
        <div class="dashboard-usuario">
            <!-- Panel lateral -->
            <div class="panel-lateral">
                <div class="usuario-info">
                    <div class="avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h3><?php echo $usuario['nombre']; ?></h3>
                    <p><?php echo $usuario['email']; ?></p>
                </div>
                
                <ul class="menu-usuario">
                    <li class="activo"><a href="#perfil"><i class="fas fa-user"></i> Mi Perfil</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </div>
            
            <!-- Contenido principal -->
            <div class="panel-contenido">
                <!-- Perfil -->
                <div id="perfil" class="seccion-cuenta">
                    <div class="seccion-header">
                        <h2><i class="fas fa-user"></i> Mi Perfil</h2>
                        <a href="editar-perfil.php" class="btn btn-secundario"><i class="fas fa-edit"></i> Editar Perfil</a>
                    </div>
                    
                    <div class="perfil-datos">
                        <div class="dato-perfil">
                            <span class="etiqueta">Nombre:</span>
                            <span class="valor"><?php echo $usuario['nombre']; ?></span>
                        </div>
                        <div class="dato-perfil">
                            <span class="etiqueta">Email:</span>
                            <span class="valor"><?php echo $usuario['email']; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Pedidos recientes -->
                <div id="pedidos" class="seccion-cuenta">
                    <div class="seccion-header">
                        <h2><i class="fas fa-shopping-bag"></i> Mis Pedidos Recientes</h2>
                        <a href="mis-pedidos.php" class="btn btn-outline">Ver Todos</a>
                    </div>
                    
                    <?php if (!empty($pedidos)): ?>
                        <div class="tabla-responsive">
                            <table class="tabla-pedidos">
                                <thead>
                                    <tr>
                                        <th>#ID</th>
                                        <th>Fecha</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pedidos as $pedido): ?>
                                        <tr>
                                            <td><strong>#<?php echo $pedido['id']; ?></strong></td>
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
                        </div>
                        
                        <!-- Paginación -->
                        <?php if ($total_paginas_pedidos > 1): ?>
                            <div class="paginacion">
                                <?php if ($pagina_actual_pedidos > 1): ?>
                                    <a href="mi-cuenta.php?pagina_pedidos=1" class="btn-pagina"><i class="fas fa-angle-double-left"></i></a>
                                    <a href="mi-cuenta.php?pagina_pedidos=<?php echo $pagina_actual_pedidos - 1; ?>" class="btn-pagina"><i class="fas fa-angle-left"></i></a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $pagina_actual_pedidos - 2); $i <= min($total_paginas_pedidos, $pagina_actual_pedidos + 2); $i++): ?>
                                    <a href="mi-cuenta.php?pagina_pedidos=<?php echo $i; ?>" class="btn-pagina <?php echo $i === $pagina_actual_pedidos ? 'activa' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($pagina_actual_pedidos < $total_paginas_pedidos): ?>
                                    <a href="mi-cuenta.php?pagina_pedidos=<?php echo $pagina_actual_pedidos + 1; ?>" class="btn-pagina"><i class="fas fa-angle-right"></i></a>
                                    <a href="mi-cuenta.php?pagina_pedidos=<?php echo $total_paginas_pedidos; ?>" class="btn-pagina"><i class="fas fa-angle-double-right"></i></a>
                                <?php endif; ?>
                            </div>
                        <?php endif;?>
                    <?php endif;?>
                </div>
                
                <!-- Valoraciones recientes -->
                <div id="valoraciones" class="seccion-cuenta">
                    <div class="seccion-header">
                        <h2><i class="fas fa-star"></i> Mis Valoraciones Recientes</h2>
                    </div>
                    
                    <?php if (!empty($valoraciones)): ?>
                        <div class="valoraciones-grid">
                            <?php foreach ($valoraciones as $valoracion): ?>
                                <div class="valoracion-item">
                                    <div class="valoracion-pelicula">
                                        <img src="assets/img/peliculas/<?php echo $valoracion['imagen']; ?>" alt="<?php echo $valoracion['titulo']; ?>">
                                        <div class="valoracion-info">
                                            <h4><?php echo $valoracion['titulo']; ?></h4>
                                            <div class="valoracion-estrellas">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $valoracion['puntuacion'] ? 'activa' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <p class="valoracion-fecha"><?php echo date('d/m/Y', strtotime($valoracion['fecha'])); ?></p>
                                        </div>
                                    </div>
                                    <p class="valoracion-comentario">
                                        <?php echo $valoracion['comentario']; ?>
                                    </p>
                                    <a href="pelicula.php?id=<?php echo $valoracion['pelicula_id']; ?>" class="btn btn-outline-sm">Ver Película</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <!-- Paginación para valoraciones -->
                        <?php if ($total_paginas_valoraciones > 1): ?>
                            <div class="paginacion">
                                <?php if ($pagina_actual_valoraciones > 1): ?>
                                    <a href="mi-cuenta.php?pagina_valoraciones=1" class="btn-pagina"><i class="fas fa-angle-double-left"></i></a>
                                    <a href="mi-cuenta.php?pagina_valoraciones=<?php echo $pagina_actual_valoraciones - 1; ?>" class="btn-pagina"><i class="fas fa-angle-left"></i></a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $pagina_actual_valoraciones - 2); $i <= min($total_paginas_valoraciones, $pagina_actual_valoraciones + 2); $i++): ?>
                                    <a href="mi-cuenta.php?pagina_valoraciones=<?php echo $i; ?>" class="btn-pagina <?php echo $i === $pagina_actual_valoraciones ? 'activa' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($pagina_actual_valoraciones < $total_paginas_valoraciones): ?>
                                    <a href="mi-cuenta.php?pagina_valoraciones=<?php echo $pagina_actual_valoraciones + 1; ?>" class="btn-pagina"><i class="fas fa-angle-right"></i></a>
                                    <a href="mi-cuenta.php?pagina_valoraciones=<?php echo $total_paginas_valoraciones; ?>" class="btn-pagina"><i class="fas fa-angle-double-right"></i></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="mensaje-vacio">
                            <i class="fas fa-star"></i>
                            <p>No has valorado ninguna película aún</p>
                            <a href="catalogo.php" class="btn btn-primario">Explorar Películas</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?> 
<script src="assets/js/modules/mi-cuenta.js"></script>