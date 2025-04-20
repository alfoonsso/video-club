<?php
/**
 * Controlador para gestionar los pedidos
 */

require_once '../config/database.php';
require_once '../includes/funciones.php';

// Iniciar sesión
iniciarSesion();

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    echo json_encode([
        'exito' => false, 
        'mensaje' => 'Debe iniciar sesión para gestionar pedidos'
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
    case 'crear':
        crearPedido($conexion, $usuario_id);
        break;
    case 'detalles':
        obtenerDetallesPedido($conexion, $usuario_id);
        break;
    case 'listar':
        listarPedidos($conexion, $usuario_id);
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
 * Crear un nuevo pedido
 */
function crearPedido($conexion, $usuario_id) {
        $conexion->begin_transaction();
    
    try {
        // Obtener los items del carrito
        $query = "SELECT c.*, p.precio, p.stock, p.titulo 
                  FROM carrito c 
                  JOIN peliculas p ON c.pelicula_id = p.id 
                  WHERE c.usuario_id = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('i', $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
// Verificar si hay items en el carrito
      if ($resultado->num_rows === 0) {
            throw new Exception('El carrito está vacío');
        }
        
        $items = $resultado->fetch_all(MYSQLI_ASSOC);
        $errores = array_filter(array_column($items, 'error'));
        
        if (!empty($errores)) {
                throw new Exception(implode(', ', $errores));
        }

        // Calcular total y crear pedido
        $total = array_sum(array_map(fn($item) => $item['precio'] * $item['cantidad'], $items));
        
        $stmt = $conexion->prepare("INSERT INTO pedidos (usuario_id, total, estado) VALUES (?, ?, 'pendiente')");
        $stmt->bind_param('id', $usuario_id, $total);
        $stmt->execute();
        $pedido_id = $conexion->insert_id;
        
        // Insertar y actualizar stock
        $stmt_detalle = $conexion->prepare("INSERT INTO detalle_pedido (pedido_id, pelicula_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
        $stmt_stock = $conexion->prepare("UPDATE peliculas SET stock = stock - ? WHERE id = ?");
        
        foreach ($items as $item) {
            $stmt_detalle->bind_param('iiid', $pedido_id, $item['pelicula_id'], $item['cantidad'], $item['precio']);
            $stmt_detalle->execute();
            
            $stmt_stock->bind_param('ii', $item['cantidad'], $item['pelicula_id']);
            $stmt_stock->execute();
        }
        
        // Vaciar carrito
        $conexion->query("DELETE FROM carrito WHERE usuario_id = " . $usuario_id);
        
        $conexion->commit();
echo json_encode(['exito' => true, 'pedido_id' => $pedido_id]);
        
            } catch (Exception $e) {
                $conexion->rollback();
                echo json_encode(['exito' => false, 'mensaje' => $e->getMessage()]);
    }
}

/**
 * Obtener detalles de un pedido
 */
function obtenerDetallesPedido($conexion, $usuario_id) {
    // Obtener ID del pedido
    $pedido_id = filter_var($_GET['pedido_id'] ?? 0, FILTER_VALIDATE_INT);
    
    // Validar datos
    if (!$pedido_id) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'ID de pedido no válido'
        ]);
        return;
    }
    
    // Verificar que el pedido pertenece al usuario (o es admin)
    if (!esAdmin()) {
        $query = "SELECT id FROM pedidos WHERE id = ? AND usuario_id = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('ii', $pedido_id, $usuario_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            echo json_encode([
                'exito' => false, 
                'mensaje' => 'No tiene permisos para ver este pedido'
            ]);
            return;
        }
    }
    
    // Obtener detalles del pedido
    $query = "SELECT dp.*, p.titulo 
              FROM detalle_pedido dp 
              JOIN peliculas p ON dp.pelicula_id = p.id 
              WHERE dp.pedido_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $pedido_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $detalles = [];
    
    if ($resultado && $resultado->num_rows > 0) {
        while ($detalle = $resultado->fetch_assoc()) {
            // Calcular subtotal antes de formatear
            $subtotal = $detalle['precio_unitario'] * $detalle['cantidad'];
            
            // Formatear precios
            $detalle['precio_unitario'] = formatearPrecio($detalle['precio_unitario']);
            $detalle['subtotal'] = formatearPrecio($subtotal);
            
            $detalles[] = $detalle;
        }
    }
    
    echo json_encode([
        'exito' => true, 
        'detalles' => $detalles
    ]);
}

/**
 * Listar todos los pedidos (solo admin)
 */
function listarPedidos($conexion, $usuario_id) {
    // Verificar si es admin
    if (!esAdmin()) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'No tiene permisos para realizar esta acción'
        ]);
        return;
    }
    
    // Obtener todos los pedidos
    $query = "SELECT p.*, u.nombre as usuario_nombre 
              FROM pedidos p 
              JOIN usuarios u ON p.usuario_id = u.id 
              ORDER BY p.fecha DESC";
    $resultado = $conexion->query($query);
    $pedidos = [];
    
    if ($resultado && $resultado->num_rows > 0) {
        while ($pedido = $resultado->fetch_assoc()) {
            // Formatear datos
            $pedido['fecha_formateada'] = date('d/m/Y H:i', strtotime($pedido['fecha']));
            $pedido['total_formateado'] = formatearPrecio($pedido['total']);
            
            $pedidos[] = $pedido;
        }
    }
    
    echo json_encode([
        'exito' => true, 
        'pedidos' => $pedidos
    ]);
}