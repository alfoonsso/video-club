<?php
// Verificar si el usuario es administrador - Controlador de administración
require_once 'includes/funciones.php';
require_once 'config/database.php';

iniciarSesion();

if (!esAdmin()) {
    $_SESSION['mensaje'] = 'No tienes permisos para acceder a esta sección';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('index.php');
}

// Obtener acción
$accion = $_GET['accion'] ?? 'dashboard';

// Conexión a la base de datos
$conexion = conectarDB();

// Incluir el header 
require_once 'includes/header.php';

if (!$conexion || $conexion->connect_errno) {
    $conexion = conectarDB();
}

?>

<section class="admin-pagina">
    <div class="contenedor">
        <h1 class="titulo-pagina">Panel de Administración</h1>
        
        <div class="admin-contenido">
            <div class="admin-sidebar">
                <div class="admin-sidebar-header">
                    <h3><i class="fas fa-user-shield"></i> Administración</h3>
                </div>
                <ul class="admin-menu">
                    <li class="<?php echo $accion === 'dashboard' ? 'activo' : ''; ?>">
                        <a href="admin.php?accion=dashboard">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="<?php echo $accion === 'pedidos' ? 'activo' : ''; ?>">
                        <a href="admin.php?accion=pedidos">
                            <i class="fas fa-boxes"></i> Pedidos
                        </a>
                    </li>
                    <li>
                        <a href="index.php">
                            <i class="fas fa-home"></i> Volver a la Tienda
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="admin-panel">
                <?php
                // Cargar el contenido según la acción solicitada
                switch ($accion) {
                    case 'pedidos':
                        include 'includes/admin/pedidos.php';
                        break;
                    default:
                        include 'includes/admin/dashboard.php';
                        break;
                }
                ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
