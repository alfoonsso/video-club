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

// Procesar el formulario para usuarios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
} elseif (isset($_POST['modificar_valoracion'])) {
        // Procesar formulario de modificación de valoración
        $valoracion_id = filter_var($_POST['valoracion_id'] ?? 0, FILTER_VALIDATE_INT);
        $puntuacion = filter_var($_POST['puntuacion'] ?? 0, FILTER_VALIDATE_INT);
        $comentario = limpiarDatos($_POST['comentario'] ?? '');
        $usuario_id = $_SESSION['usuario_id'];
        
        // Validar datos
        $errores = [];
        
        if (!$valoracion_id) {
            $errores[] = 'ID de valoración no válido';
        }
        
        if ($puntuacion < 1 || $puntuacion > 5) {
            $errores[] = 'La puntuación debe estar entre 1 y 5';
        }
        
        // Verificar que la valoración pertenece al usuario
        if (empty($errores)) {
            $query = "SELECT id FROM valoraciones WHERE id = ? AND usuario_id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('ii', $valoracion_id, $usuario_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows === 0) {
                $errores[] = 'No tienes permiso para modificar esta valoración';
            }
        }
        
        // Si no hay errores, actualizar la valoración
        if (empty($errores)) {
            $query = "UPDATE valoraciones SET puntuacion = ?, comentario = ? WHERE id = ? AND usuario_id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('isii', $puntuacion, $comentario, $valoracion_id, $usuario_id);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = 'Valoración actualizada correctamente';
                $_SESSION['mensaje_tipo'] = 'exito';
                redirigir('perfil.php');
            } else {
                $errores[] = 'Error al actualizar la valoración: ' . $conexion->error;
            }
        }
    }
}

// Procesar eliminación de usuarios o valoraciones
if (isset($_GET['eliminar'])) {
    $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
    $tipo = $_GET['eliminar'];
    
    if ($id) {
        if ($tipo === 'usuario') {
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
        } elseif ($tipo === 'valoracion') {
            // Verificar que la valoración pertenece al usuario
            $usuario_id = $_SESSION['usuario_id'];
            $query = "SELECT id FROM valoraciones WHERE id = ? AND usuario_id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('ii', $id, $usuario_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows === 0) {
                $_SESSION['mensaje'] = 'No tienes permiso para eliminar esta valoración';
                $_SESSION['mensaje_tipo'] = 'error';
                redirigir('perfil.php');
            }
            
            // Eliminar valoración
            $query = "DELETE FROM valoraciones WHERE id = ? AND usuario_id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('ii', $id, $usuario_id);
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = 'Valoración eliminada correctamente';
                $_SESSION['mensaje_tipo'] = 'exito';
            } else {
                $_SESSION['mensaje'] = 'Error al eliminar la valoración';
                $_SESSION['mensaje_tipo'] = 'error';
            }
            
            redirigir('perfil.php');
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