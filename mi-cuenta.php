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
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$resultados_por_pagina = 5;
$offset = ($pagina_actual - 1) * $resultados_por_pagina;

// Contar total de pedidos para la paginación
$query_total = "SELECT COUNT(*) as total FROM pedidos WHERE usuario_id = ?";
$stmt_total = $conexion->prepare($query_total);
$stmt_total->bind_param('i', $usuario_id);
$stmt_total->execute();
$total_pedidos = $stmt_total->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_pedidos / $resultados_por_pagina);

// Obtener pedidos con paginación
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

// Obtener películas valoradas por el usuario
$query = "SELECT v.*, p.titulo, p.imagen 
          FROM valoraciones v 
          JOIN peliculas p ON v.pelicula_id = p.id 
          WHERE v.usuario_id = ? 
          ORDER BY v.fecha DESC 
          LIMIT 5";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$resultado = $stmt->get_result();
$valoraciones = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($valoracion = $resultado->fetch_assoc()) {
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
                    <li><a href="#pedidos"><i class="fas fa-shopping-bag"></i> Mis Pedidos</a></li>
                    <li><a href="#valoraciones"><i class="fas fa-star"></i> Mis Valoraciones</a></li>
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
                        <?php if ($total_paginas > 1): ?>
                            <div class="paginacion">
                                <?php if ($pagina_actual > 1): ?>
                                    <a href="mi_cuenta.php?pagina=1#pedidos" class="btn-pagina"><i class="fas fa-angle-double-left"></i></a>
                                    <a href="mi_cuenta.php?pagina=<?php echo $pagina_actual - 1; ?>#pedidos" class="btn-pagina"><i class="fas fa-angle-left"></i></a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $pagina_actual - 2); $i <= min($total_paginas, $pagina_actual + 2); $i++): ?>
                                    <a href="mi_cuenta.php?pagina=<?php echo $i; ?>#pedidos" class="btn-pagina <?php echo $i === $pagina_actual ? 'activa' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($pagina_actual < $total_paginas): ?>
                                    <a href="mi_cuenta.php?pagina=<?php echo $pagina_actual + 1; ?>#pedidos" class="btn-pagina"><i class="fas fa-angle-right"></i></a>
                                    <a href="mi_cuenta.php?pagina=<?php echo $total_paginas; ?>#pedidos" class="btn-pagina"><i class="fas fa-angle-double-right"></i></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="mensaje-vacio">
                            <i class="fas fa-box-open"></i>
                            <p>No tienes pedidos recientes</p>
                            <a href="catalogo.php" class="btn btn-primario">Ir a Comprar</a>
                        </div>
                    <?php endif; ?>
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