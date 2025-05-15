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