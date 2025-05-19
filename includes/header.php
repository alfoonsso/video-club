<?php
// Este archivo no debe tener salida antes de iniciar la sesión
require_once 'config/database.php';
require_once 'includes/funciones.php';

// Iniciar sesión
iniciarSesion();    

// Obtener la vista
$vista_actual = obtenerVistaActual();

// Actualizar contador del carrito solo cuando sea necesario
if (estaAutenticado()) {
    // Verificar si necesitamos actualizar el contador del carrito
    $actualizar_carrito = false;
    
    // Actualizar contador si no existe en sesión o si venimos de una acción que modifica el carrito
    if (!isset($_SESSION['total_carrito']) || 
        isset($_GET['carrito_actualizado']) || 
        strpos($_SERVER['PHP_SELF'], 'carrito.php') !== false ||
        strpos($_SERVER['PHP_SELF'], 'checkout.php') !== false) {
        
        $actualizar_carrito = true;
    }
    
    if ($actualizar_carrito) {
        $conexion_header = conectarDB();
        $usuario_id = $_SESSION['usuario_id'];
        $query = "SELECT SUM(cantidad) as total FROM carrito WHERE usuario_id = ?";
        $stmt = $conexion_header->prepare($query);
        $stmt->bind_param('i', $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado && $resultado->num_rows > 0) {
            $row = $resultado->fetch_assoc();
            $_SESSION['total_carrito'] = (int) $row['total'];
        } else {
            $_SESSION['total_carrito'] = 0;
        }
        
        $conexion_header->close();
    }
}
// A partir de aquí puede haber salida HTML
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VideoClub Online</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/cookies.css">
    <link rel="stylesheet" href="assets/css/views/<?php echo $vista_actual; ?>.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/scripts.js" defer></script>
    <?php if (in_array($vista_actual, ['carrito', 'checkout'])): ?>
    <script src="assets/js/modules/carrito.js" defer></script>
    <?php endif; ?>
    <?php if ($vista_actual === 'pelicula'): ?>
    <script src="assets/js/modules/valoraciones.js" defer></script>
    <?php endif; ?>
    <script src="assets/js/modules/cookies.js" defer></script>

    <!-- Token CSRF para formularios -->
    <?php if (!isset($_SESSION['csrf_token'])): ?>
        <?php $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); ?>
    <?php endif; ?>

</head>
<body>
    <header class="site-header">
        <div class="contenedor">
            <div class="barra">
                <a href="index.php" class="logo">
                    <h1>Video<span>Club</span></h1>
                </a>

                <nav class="navegacion-principal">
                    <div class="nav-enlaces">
                        <a href="index.php">Inicio</a>
                        <a href="catalogo.php">Catálogo</a>
                        <?php if(estaAutenticado()): ?>
                            <a href="mis-pedidos.php">Mis Pedidos</a>
                        <?php endif; ?>
                        <a href="contacto.php">Contacto</a>
                    </div>
                    
                    <div class="nav-acciones">
                        <?php if(estaAutenticado()): ?>
                            <a href="carrito.php" class="btn-carrito">
                                <i class="fas fa-shopping-cart"></i>
                                <?php
                                // Obtener total de items en el carrito
                                $conexion_header_for_icon = conectarDB();
                                $usuario_id_for_icon = $_SESSION['usuario_id'];
                                $query_icon = "SELECT SUM(cantidad) as total FROM carrito WHERE usuario_id = ?";
                                $stmt_icon = $conexion_header_for_icon->prepare($query_icon);
                                $stmt_icon->bind_param('i', $usuario_id_for_icon);
                                $stmt_icon->execute();
                                $resultado_icon = $stmt_icon->get_result();
                                $total_items_for_icon = 0;
                                
                                if ($resultado_icon && $resultado_icon->num_rows > 0) {
                                    $row_icon = $resultado_icon->fetch_assoc();
                                    $total_items_for_icon = (int) $row_icon['total'];
                                }
                                
                                if ($stmt_icon) {
                                    $stmt_icon->close();
                                }
                                if ($conexion_header_for_icon) {
                                    $conexion_header_for_icon->close();
                                }

                                // Mostrar contador solo si hay items en el carrito
                                if ($total_items_for_icon > 0):
                                ?>
                                    <span class="contador-carrito"><?php echo $total_items_for_icon;?></span>
                                <?php endif; ?>
                            </a>
                            <div class="usuario-menu">
                                <button class="btn-usuario"><i class="fas fa-user"></i></button>
                                <div class="dropdown-menu">
                                    <span class="usuario-nombre"><?php echo $_SESSION['usuario_nombre']; ?></span>
                                    <a href="mi-cuenta.php"><i class="fas fa-user-circle"></i> Mi Cuenta</a>
                                    <a href="mis-pedidos.php"><i class="fas fa-shopping-bag"></i> Mis Pedidos</a>
                                    <?php if(esAdmin()): ?>
                                        <a href="admin.php"><i class="fas fa-tools"></i> Administración</a>
                                    <?php endif; ?>
                                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-login">Iniciar Sesión</a>
                            <a href="registro.php" class="btn btn-registro">Registrarse</a>
                        <?php endif; ?>
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <div class="contenido-principal">
    <?php if(isset($_SESSION['notificacion'])): ?>
        <div class="contenedor">
            <div class="notificacion <?php echo $_SESSION['notificacion_tipo'] ?? 'exito'; ?>">
                <?php echo $_SESSION['notificacion']; ?>
            </div>
        </div>
        <?php 
        unset($_SESSION['notificacion']);
        unset($_SESSION['notificacion_tipo']);
        ?>
    <?php endif; ?>
<?php
if(isset($_SESSION['mensaje'])) {
    echo '<div class="contenedor alerta-container">';
    echo mostrarMensaje($_SESSION['mensaje'], $_SESSION['mensaje_tipo'] ?? 'error');
    echo '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>
