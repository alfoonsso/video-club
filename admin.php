<?php
// Verificar si el usuario es administrador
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

// Procesar el formulario para añadir o editar películas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guardar_pelicula'])) {
        // Obtener y limpiar datos
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
        $titulo = limpiarDatos($_POST['titulo'] ?? '');
        $director = limpiarDatos($_POST['director'] ?? '');
        $ano = filter_var($_POST['ano'] ?? 0, FILTER_VALIDATE_INT);
        $genero = limpiarDatos($_POST['genero'] ?? '');
        $precio = filter_var($_POST['precio'] ?? 0, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($_POST['stock'] ?? 0, FILTER_VALIDATE_INT);
        $descripcion = limpiarDatos($_POST['descripcion'] ?? '');
        
        // Validar datos
        $errores = [];
        
        if (empty($titulo)) {
            $errores[] = 'El título es obligatorio';
        }
        
        if (empty($director)) {
            $errores[] = 'El director es obligatorio';
        }
        
        if (!$ano || $ano < 1900 || $ano > date('Y')) {
            $errores[] = 'El año no es válido';
        }
        
        if (empty($genero)) {
            $errores[] = 'El género es obligatorio';
        }
        
        if (!$precio || $precio <= 0) {
            $errores[] = 'El precio debe ser mayor que 0';
        }
        
        if ($stock < 0) {
            $errores[] = 'El stock no puede ser negativo';
        }
        
        // Si no hay errores, guardar en la base de datos
        if (empty($errores)) {
            // Procesar imagen si se ha subido
            $imagen = 'default.jpg';
            
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
                $nombre_imagen = md5(uniqid(rand(), true)) . '.' . $extension;
                $directorio_imagen = 'assets/img/peliculas/';
                
                if (!file_exists($directorio_imagen)) {
                    mkdir($directorio_imagen, 0777, true);
                }
                
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $directorio_imagen . $nombre_imagen)) {
                    $imagen = $nombre_imagen;
                }
            } elseif ($id) {
                // Si estamos editando y no se sube imagen, mantener la actual
                $query = "SELECT imagen FROM peliculas WHERE id = ?";
                $stmt = $conexion->prepare($query);
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($resultado->num_rows > 0) {
                    $imagen = $resultado->fetch_assoc()['imagen'];
                }
            }
            
            // Insertar o actualizar película
            if ($id) {
                $query = "UPDATE peliculas SET titulo = ?, director = ?, año = ?, genero = ?, precio = ?, stock = ?, imagen = ? WHERE id = ?";
                $stmt = $conexion->prepare($query);
                $stmt->bind_param('ssissssi', $titulo, $director, $ano, $genero, $precio, $stock, $imagen, $id);
                $mensaje = 'Película actualizada correctamente';
            } else {
                $query = "INSERT INTO peliculas (titulo, director, año, genero, precio, stock, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conexion->prepare($query);
                $stmt->bind_param('ssissss', $titulo, $director, $ano, $genero, $precio, $stock, $imagen);
                $mensaje = 'Película añadida correctamente';
            }
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = $mensaje;
                $_SESSION['mensaje_tipo'] = 'exito';
                redirigir('admin.php?accion=peliculas');
            } else {
                $errores[] = 'Error al guardar la película: ' . $conexion->error;
            }
        }
    } elseif (isset($_POST['guardar_usuario'])) {
        // Procesar formulario de usuario
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
        $nombre = limpiarDatos($_POST['nombre'] ?? '');
        $email = limpiarDatos($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol = $_POST['rol'] ?? 'cliente';
        
        // Validar datos
        $errores = [];
        
        if (empty($nombre)) {
            $errores[] = 'El nombre es obligatorio';
        }
        
        if (empty($email)) {
            $errores[] = 'El email es obligatorio';
        } elseif (!validarEmail($email)) {
            $errores[] = 'El email no es válido';
        }
        
        if (!$id && empty($password)) {
            $errores[] = 'La contraseña es obligatoria para nuevos usuarios';
        }
        
        // Verificar si el email ya existe (excepto para el usuario actual)
        if (!empty($email)) {
            $query = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
            $stmt = $conexion->prepare($query);
            $id_validacion = $id ?? 0;
            $stmt->bind_param('si', $email, $id_validacion);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                $errores[] = 'El email ya está registrado';
            }
        }
        
        // Si no hay errores, guardar en la base de datos
        if (empty($errores)) {
            if ($id) {
                // Actualizar usuario
                if (!empty($password)) {
                    // Si hay nueva contraseña
                    $password_hash = encriptarPassword($password);
                    $query = "UPDATE usuarios SET nombre = ?, email = ?, contraseña = ?, rol = ? WHERE id = ?";
                    $stmt = $conexion->prepare($query);
                    $stmt->bind_param('ssssi', $nombre, $email, $password_hash, $rol, $id);
                } else {
                    // Si no hay nueva contraseña
                    $query = "UPDATE usuarios SET nombre = ?, email = ?, rol = ? WHERE id = ?";
                    $stmt = $conexion->prepare($query);
                    $stmt->bind_param('sssi', $nombre, $email, $rol, $id);
                }
                $mensaje = 'Usuario actualizado correctamente';
            } else {
                // Insertar nuevo usuario
                $password_hash = encriptarPassword($password);
                $query = "INSERT INTO usuarios (nombre, email, contraseña, rol) VALUES (?, ?, ?, ?)";
                $stmt = $conexion->prepare($query);
                $stmt->bind_param('ssss', $nombre, $email, $password_hash, $rol);
                $mensaje = 'Usuario añadido correctamente';
            }
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = $mensaje;
                $_SESSION['mensaje_tipo'] = 'exito';
                redirigir('admin.php?accion=usuarios');
            } else {
                $errores[] = 'Error al guardar el usuario: ' . $conexion->error;
            }
        }
    }
}

// Procesar eliminación de películas o usuarios
if (isset($_GET['eliminar'])) {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
    $tipo = $_GET['eliminar'];
    
    if ($id) {
        if ($tipo === 'pelicula') {
            // Obtener imagen antes de eliminar
            $query = "SELECT imagen FROM peliculas WHERE id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $imagen = $stmt->get_result()->fetch_assoc()['imagen'] ?? '';
            
            // Eliminar película
            $query = "DELETE FROM peliculas WHERE id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('i', $id);
            
            if ($stmt->execute()) {
                // Eliminar imagen si no es la default
                if ($imagen && $imagen !== 'default.jpg') {
                    $ruta_imagen = 'assets/img/peliculas/' . $imagen;
                    if (file_exists($ruta_imagen)) {
                        unlink($ruta_imagen);
                    }
                }
                
                $_SESSION['mensaje'] = 'Película eliminada correctamente';
                $_SESSION['mensaje_tipo'] = 'exito';
            } else {
                $_SESSION['mensaje'] = 'Error al eliminar la película';
                $_SESSION['mensaje_tipo'] = 'error';
            }
            
            redirigir('admin.php?accion=peliculas');
        } elseif ($tipo === 'usuario') {
            // No permitir eliminar el propio usuario administrador
            if ($id == $_SESSION['usuario_id']) {
                $_SESSION['mensaje'] = 'No puedes eliminar tu propio usuario';
                $_SESSION['mensaje_tipo'] = 'error';
                redirigir('admin.php?accion=usuarios');
            }
            
            // Eliminar usuario
            $query = "DELETE FROM usuarios WHERE id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('i', $id);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = 'Usuario eliminado correctamente';
                $_SESSION['mensaje_tipo'] = 'exito';
            } else {
                $_SESSION['mensaje'] = 'Error al eliminar el usuario';
                $_SESSION['mensaje_tipo'] = 'error';
            }
            
            redirigir('admin.php?accion=usuarios');
        }
    }
}

// Incluir el header 
require_once 'includes/header.php';

// La conexión podría haberse cerrado en header.php, asegurémonos de que esté abierta
if (!$conexion || $conexion->connect_errno) {
    $conexion = conectarDB();
}

?>

<style>
    .admin-pagina {
        padding: 5rem 0;
        background-color: #F5F7FA;
    }
    
    .admin-contenido {
        display: grid;
        grid-template-columns: 1fr;
        gap: 3rem;
    }
    
    @media (min-width: 768px) {
        .admin-contenido {
            grid-template-columns: 28rem 1fr;
        }
    }
    
    .admin-sidebar {
        background-color: var(--blanco);
        border-radius: var(--border-radius);
        padding: 0;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .admin-sidebar-header {
        background-color: var(--primario);
        color: var(--blanco);
        padding: 2rem;
        text-align: center;
    }
    
    .admin-sidebar-header h3 {
        margin: 0;
        font-size: 2rem;
        color: var(--blanco);
    }
    
    .admin-menu {
        list-style: none;
        padding: 2rem 0;
        margin: 0;
    }
    
    .admin-menu li {
        margin-bottom: 0.5rem;
    }
    
    .admin-menu li a {
        display: flex;
        align-items: center;
        padding: 1.2rem 2.5rem;
        color: var(--gris-oscuro);
        transition: all 0.3s ease;
        font-weight: 500;
        border-left: 3px solid transparent;
    }
    
    .admin-menu li a:hover {
        background-color: rgba(94, 53, 177, 0.05);
        color: var(--primario);
        border-left-color: var(--primario);
    }
    
    .admin-menu li.activo a {
        background-color: rgba(94, 53, 177, 0.08);
        color: var(--primario);
        border-left-color: var(--primario);
        font-weight: 600;
    }
    
    .admin-menu li a i {
        margin-right: 1.5rem;
        width: 2rem;
        text-align: center;
        font-size: 1.8rem;
    }
    
    .admin-panel {
        background-color: var(--blanco);
        border-radius: var(--border-radius);
        padding: 3rem;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
    }
    
    .panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 3rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid var(--gris-claro);
    }
    
    .panel-header h2 {
        font-size: 2.2rem;
        margin: 0;
        color: var(--negro);
        font-weight: 600;
    }
    
    .admin-table {
        width: 100%;
        border-collapse: collapse;
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: 0 0 0 1px var(--gris-claro);
    }
    
    .admin-table th,
    .admin-table td {
        padding: 1.5rem;
        text-align: left;
    }
    
    .admin-table th {
        background-color: rgba(94, 53, 177, 0.05);
        font-weight: 600;
        color: var(--negro);
        text-transform: uppercase;
        font-size: 1.3rem;
        letter-spacing: 0.5px;
    }
    
    .admin-table tr {
        border-bottom: 1px solid var(--gris-claro);
        transition: all 0.3s ease;
    }
    
    .admin-table tr:last-child {
        border-bottom: none;
    }
    
    .admin-table tr:hover td {
        background-color: rgba(0, 0, 0, 0.01);
    }
    
    .acciones {
        display: flex;
        gap: 1rem;
    }
    
    .btn-sm {
        padding: 0.8rem 1.2rem;
        font-size: 1.3rem;
        border-radius: 6px;
    }
    
    .btn-outline-sm {
        background-color: transparent;
        border: 1px solid var(--primario);
        color: var(--primario);
    }
    
    .btn-outline-sm:hover {
        background-color: var(--primario);
        color: var(--blanco);
    }
    
    .btn-verde {
        background-color: var(--exito);
        color: var(--blanco);
    }
    
    .btn-verde:hover {
        background-color: #43A047;
    }
    
    .btn-rojo {
        background-color: var(--error);
        color: var(--blanco);
    }
    
    .btn-rojo:hover {
        background-color: #E53935;
    }
    
    .dashboard-cards {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(24rem, 1fr));
        gap: 2.5rem;
        margin-bottom: 4rem;
    }
    
    .dashboard-card {
        background-color: var(--blanco);
        border-radius: var(--border-radius);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        padding: 2.5rem;
        transition: all 0.3s ease;
        border: 1px solid var(--gris-claro);
    }
    
    .dashboard-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    
    .card-icon {
        width: 6.5rem;
        height: 6.5rem;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.4rem;
        margin-bottom: 2rem;
    }
    
    .card-icon.peliculas {
        background-color: rgba(33, 150, 243, 0.1);
        color: #2196F3;
    }
    
    .card-icon.usuarios {
        background-color: rgba(76, 175, 80, 0.1);
        color: #4CAF50;
    }
    
    .card-icon.pedidos {
        background-color: rgba(156, 39, 176, 0.1);
        color: #9C27B0;
    }
    
    .card-icon.ventas {
        background-color: rgba(244, 67, 54, 0.1);
        color: #F44336;
    }
    
    .card-info h3 {
        font-size: 1.6rem;
        color: var(--gris-oscuro);
        margin-bottom: 1rem;
        font-weight: 500;
    }
    
    .card-info p {
        font-size: 3.2rem;
        font-weight: 700;
        margin: 0;
        color: var(--negro);
    }
    
    .card-info .tendencia {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 1rem;
        font-size: 1.4rem;
    }
    
    .card-info .tendencia.positiva {
        color: var(--exito);
    }
    
    .card-info .tendencia.negativa {
        color: var(--error);
    }
    
    .recientes {
        margin-top: 4rem;
    }
    
    .recientes h3 {
        margin-bottom: 2rem;
        font-size: 1.8rem;
        color: var(--negro);
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 2.5rem;
    }
    
    @media (min-width: 768px) {
        .form-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    .form-grid .campo {
        margin-bottom: 0;
    }
    
    .form-imagen {
        grid-column: 1 / -1;
        border: 2px dashed var(--gris);
        padding: 3rem;
        border-radius: 12px;
        text-align: center;
        background-color: rgba(94, 53, 177, 0.02);
    }
    
    .form-imagen img {
        max-width: 20rem;
        margin: 0 auto 2rem;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
    }
    
    .form-imagen label {
        display: inline-block;
        padding: 1.2rem 2.5rem;
        background-color: var(--primario);
        color: var(--blanco);
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 500;
    }
    
    .form-imagen label:hover {
        background-color: var(--primario-hover);
    }
    
    .form-imagen input[type="file"] {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
    
    .form-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
        gap: 1.5rem;
        margin-top: 3rem;
    }
    
    .estado-badge {
        display: inline-block;
        padding: 0.6rem 1.2rem;
        border-radius: 2rem;
        font-size: 1.2rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .estado-badge.pendiente {
        background-color: rgba(255, 179, 0, 0.1);
        color: #FFB300;
    }
    
    .estado-badge.enviado {
        background-color: rgba(33, 150, 243, 0.1);
        color: #2196F3;
    }
    
    .estado-badge.entregado {
        background-color: rgba(76, 175, 80, 0.1);
        color: #4CAF50;
    }
    
    .estado-badge.cancelado {
        background-color: rgba(244, 67, 54, 0.1);
        color: #F44336;
    }
</style>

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
                <?php if (isset($errores) && !empty($errores)): ?>
                    <div class="mensaje error">
                        <ul>
                            <?php foreach ($errores as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php
                // Cargar el contenido según la acción solicitada
                switch ($accion) {
                    case 'peliculas':
                        include 'includes/admin/peliculas.php';
                        break;
                    case 'nueva_pelicula':
                        include 'includes/admin/form_pelicula.php';
                        break;
                    case 'editar_pelicula':
                        include 'includes/admin/form_pelicula.php';
                        break;
                    case 'usuarios':
                        include 'includes/admin/usuarios.php';
                        break;
                    case 'nuevo_usuario':
                        include 'includes/admin/form_usuario.php';
                        break;
                    case 'editar_usuario':
                        include 'includes/admin/form_usuario.php';
                        break;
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