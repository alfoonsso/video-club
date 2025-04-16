<?php
/**
 * Controlador para gestionar el carrito de compras
 */

require_once '../config/database.php';
require_once '../includes/funciones.php';

// Iniciar sesión
iniciarSesion();

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    echo json_encode([
        'exito' => false, 
        'mensaje' => 'Debe iniciar sesión para gestionar el carrito'
    ]);
    exit;
}

// Obtener la acción a realizar
$accion = $_GET['accion'] ?? '';

// Conexión a la base de datos
$conexion = conectarDB();
$usuario_id = $_SESSION['usuario_id'];

// Procesar la acción solicitada
switch ($accion) {
    case 'agregar':
        agregarAlCarrito($conexion, $usuario_id);
        break;
    case 'actualizar':
        actualizarCarrito($conexion, $usuario_id);
        break;
    case 'eliminar':
        eliminarDelCarrito($conexion, $usuario_id);
        break;
    default:
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Acción no válida'
        ]);
        break;
}

// Cerrar conexión
$conexion->close();

/**
 * Agregar un producto al carrito
 */
function agregarAlCarrito($conexion, $usuario_id) {
    // Obtener datos del formulario
    $pelicula_id = filter_var($_POST['pelicula_id'] ?? 0, FILTER_VALIDATE_INT);
    $cantidad = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);
    
    // Validar datos
    if (!$pelicula_id || $cantidad < 1) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Datos no válidos'
        ]);
        return;
    }
    
    // Verificar si la película existe y tiene stock
    $query = "SELECT id, stock FROM peliculas WHERE id = ? AND stock >= ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $pelicula_id, $cantidad);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'La película no existe o no hay suficiente stock'
        ]);
        return;
    }
    
    // Verificar si la película ya está en el carrito
    $query = "SELECT id, cantidad FROM carrito WHERE usuario_id = ? AND pelicula_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $usuario_id, $pelicula_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        // Si ya está en el carrito, solo actualizamos con la cantidad especificada
        // No sumamos a la cantidad existente
        $item = $resultado->fetch_assoc();
        
        $query = "UPDATE carrito SET cantidad = ? WHERE id = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('ii', $cantidad, $item['id']);
    } else {
        // Insertar en el carrito
        $query = "INSERT INTO carrito (usuario_id, pelicula_id, cantidad) VALUES (?, ?, ?)";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('iii', $usuario_id, $pelicula_id, $cantidad);
    }
    
    // Ejecutar la consulta
    if ($stmt->execute()) {
        // Obtener total de items en el carrito
        $total_items = obtenerTotalItems($conexion, $usuario_id);
        
        echo json_encode([
            'exito' => true, 
            'mensaje' => 'Producto añadido al carrito',
            'total_items' => $total_items
        ]);
    } else {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Error al añadir el producto al carrito: ' . $conexion->error
        ]);
    }
}

/**
 * Actualizar la cantidad de un producto en el carrito
 */
function actualizarCarrito($conexion, $usuario_id) {
    // Obtener datos del formulario
    $pelicula_id = filter_var($_POST['pelicula_id'] ?? 0, FILTER_VALIDATE_INT);
    $cantidad = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);
    
    // Validar datos
    if (!$pelicula_id || $cantidad < 1) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Datos no válidos'
        ]);
        return;
    }
    
    // Verificar si la película existe y tiene stock
    $query = "SELECT id, stock, precio FROM peliculas WHERE id = ? AND stock >= ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $pelicula_id, $cantidad);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'La película no existe o no hay suficiente stock'
        ]);
        return;
    }
    
    $pelicula = $resultado->fetch_assoc();
    
    // Actualizar cantidad en el carrito
    $query = "UPDATE carrito SET cantidad = ? WHERE usuario_id = ? AND pelicula_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('iii', $cantidad, $usuario_id, $pelicula_id);
    
    // Ejecutar la consulta
    if ($stmt->execute()) {
        // Calcular subtotal
        $subtotal = formatearPrecio($pelicula['precio'] * $cantidad);
        
        // Calcular nuevo total
        $total = obtenerTotal($conexion, $usuario_id);
        
        echo json_encode([
            'exito' => true, 
            'mensaje' => 'Carrito actualizado',
            'subtotal' => $subtotal,
            'total' => formatearPrecio($total)
        ]);
    } else {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Error al actualizar el carrito: ' . $conexion->error
        ]);
    }
}

/**
 * Eliminar un producto del carrito
 */
function eliminarDelCarrito($conexion, $usuario_id) {
    // Obtener datos del formulario
    $pelicula_id = filter_var($_POST['pelicula_id'] ?? 0, FILTER_VALIDATE_INT);
    
    // Validar datos
    if (!$pelicula_id) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'ID de película no válido'
        ]);
        return;
    }
    
    // Eliminar del carrito
    $query = "DELETE FROM carrito WHERE usuario_id = ? AND pelicula_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $usuario_id, $pelicula_id);
    
    // Ejecutar la consulta
    if ($stmt->execute()) {
        // Obtener total de items y monto total
        $total_items = obtenerTotalItems($conexion, $usuario_id);
        $total = obtenerTotal($conexion, $usuario_id);
        
        echo json_encode([
            'exito' => true, 
            'mensaje' => 'Producto eliminado del carrito',
            'total_items' => $total_items,
            'total' => formatearPrecio($total)
        ]);
    } else {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Error al eliminar el producto del carrito: ' . $conexion->error
        ]);
    }
}

/**
 * Obtener el total de items en el carrito
 */
function obtenerTotalItems($conexion, $usuario_id) {
    $query = "SELECT SUM(cantidad) as total FROM carrito WHERE usuario_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado && $resultado->num_rows > 0) {
        $row = $resultado->fetch_assoc();
        return (int) $row['total'];
    }
    
    return 0;
}

/**
 * Obtener el total del carrito
 */
function obtenerTotal($conexion, $usuario_id) {
    $query = "SELECT SUM(c.cantidad * p.precio) as total 
              FROM carrito c 
              JOIN peliculas p ON c.pelicula_id = p.id 
              WHERE c.usuario_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado && $resultado->num_rows > 0) {
        $row = $resultado->fetch_assoc();
        return (float) $row['total'];
    }
    
    return 0;
} 