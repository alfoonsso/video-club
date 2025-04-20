<?php
/**
 * Controlador para gestionar pagos con Stripe
 */

require_once '../config/database.php';
require_once '../includes/funciones.php';
require_once '../config/stripe.php';

// Iniciar sesión
iniciarSesion();

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    echo json_encode([
        'exito' => false, 
        'mensaje' => 'Debe iniciar sesión para realizar pagos'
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
    case 'procesar':
        procesarPago($conexion, $usuario_id);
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
 * Procesar el pago con Stripe
 */
function procesarPago($conexion, $usuario_id) {
    try {
        $datos_envio = validarDatosEnvio($_POST);
        $usuario = obtenerDatosUsuario($conexion, $usuario_id);
        $items = obtenerItemsCarrito($conexion, $usuario_id);
        $total = calcularTotal($items);
        
        $stripe_token = validarStripeToken($_POST);
        $charge = realizarCargoStripe([
            'amount' => (int)($total * 100),
            'currency' => STRIPE_CURRENCY,
            'source' => $stripe_token,
            'receipt_email' => $usuario['email'],
            'description' => "Pedido VideoClub Online - " . count($items) . " películas",
            'metadata' => generarMetadataStripe($usuario_id, $usuario, $items, $datos_envio)
        ]);
        
        $pedido_id = crearPedido($conexion, $usuario_id, $items, $total, array_merge(
            $datos_envio,
            ['stripe_id' => $charge->id]
        ));
        
        finalizarPagoExitoso($pedido_id);
        
    } catch (Exception $e) {
        manejarErrorPago($e->getMessage());
    }
}

function validarDatosEnvio($post_data) {
    $campos = ['direccion', 'codigo_postal', 'ciudad', 'pais'];
    $datos = array_map(fn($campo) => limpiarDatos($post_data[$campo] ?? ''), $campos);
    
    if (in_array('', $datos)) {
        throw new Exception('Todos los campos de dirección son obligatorios');
    }
    
    return array_combine($campos, $datos);
}

function validarStripeToken($post_data) {
    if (!isset($post_data['stripeToken'])) {
        throw new Exception('No se recibió el token de pago');
    }
    return $post_data['stripeToken'];
}

function realizarCargoStripe($datos_cargo) {
    require_once '../vendor/autoload.php';
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
    return \Stripe\Charge::create($datos_cargo);
}

function generarMetadataStripe($usuario_id, $usuario, $items, $datos_envio) {
    return [
        'usuario_id' => $usuario_id,
        'usuario_nombre' => $usuario['nombre'],
        'items' => count($items),
        'direccion' => "{$datos_envio['direccion']}, {$datos_envio['codigo_postal']}, {$datos_envio['ciudad']}, {$datos_envio['pais']}"
    ];
}

function finalizarPagoExitoso($pedido_id) {
    $_SESSION['mensaje'] = 'Pago procesado correctamente. Su pedido ha sido creado.';
    $_SESSION['mensaje_tipo'] = 'exito';
    $_SESSION['pedido_id'] = $pedido_id;
    redirigir('../confirmacion.php');
}

function manejarErrorPago($mensaje) {
    $_SESSION['mensaje'] = 'Error al procesar el pago: ' . $mensaje;
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('../checkout.php');
}

/**
 * Crear un pedido
 */
function crearPedido($conexion, $usuario_id, $items, $total, $datos) {
    $conexion->begin_transaction();
    
    try {
        // Crear pedido
        $query = "INSERT INTO pedidos (usuario_id, total, estado, direccion, codigo_postal, ciudad, pais) 
                  VALUES (?, ?, 'pendiente', ?, ?, ?, ?)";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('idssss', $usuario_id, $total, $datos['direccion'], 
                         $datos['codigo_postal'], $datos['ciudad'], $datos['pais']);
        $stmt->execute();
        
        $pedido_id = $conexion->insert_id;
        
        foreach ($items as $item) {
            insertarDetallePedido($conexion, $pedido_id, $item);
            actualizarStock($conexion, $item);
        }
        
        if (isset($datos['stripe_id'])) {
            registrarPago($conexion, $pedido_id, $datos['stripe_id'], $total);
        }
        
        vaciarCarrito($conexion, $usuario_id);
        
        $conexion->commit();
        return $pedido_id;
        
    } catch (Exception $e) {
        $conexion->rollback();
        throw $e;
    }
}

/**
 * Insertar detalles del pedido
 */
function insertarDetallePedido($conexion, $pedido_id, $item) {
    $query = "INSERT INTO detalle_pedido (pedido_id, pelicula_id, cantidad, precio_unitario) 
              VALUES (?, ?, ?, ?)";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('iiid', $pedido_id, $item['pelicula_id'], 
                      $item['cantidad'], $item['precio']);
    $stmt->execute();
}

/**
 * Actualizar el stock de las películas
 */
function actualizarStock($conexion, $item) {
    $query = "UPDATE peliculas SET stock = stock - ? WHERE id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $item['cantidad'], $item['pelicula_id']);
    $stmt->execute();
}

/**
 * Registrar el pago
 */
function registrarPago($conexion, $pedido_id, $stripe_id, $total) {
    $query = "INSERT INTO pagos (pedido_id, stripe_id, total_pago, estado) 
              VALUES (?, ?, ?, 'completado')";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('isd', $pedido_id, $stripe_id, $total);
    $stmt->execute();
}

/**
 * Vaciar el carrito del usuario
 */
function vaciarCarrito($conexion, $usuario_id) {
    $query = "DELETE FROM carrito WHERE usuario_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
}

/**
 * Obtener datos del usuario
 */
function obtenerDatosUsuario($conexion, $usuario_id) {
    $query = "SELECT nombre, email FROM usuarios WHERE id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Obtener los items del carrito
 */
function obtenerItemsCarrito($conexion, $usuario_id) {
    $query = "SELECT c.*, p.precio, p.titulo 
              FROM carrito c 
              JOIN peliculas p ON c.pelicula_id = p.id 
              WHERE c.usuario_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('No hay productos en el carrito');
    }
    
    $items = [];
    while ($item = $resultado->fetch_assoc()) {
        $subtotal = $item['precio'] * $item['cantidad'];
        $items[] = [
            'pelicula_id' => $item['pelicula_id'],
            'titulo' => $item['titulo'],
            'cantidad' => $item['cantidad'],
            'precio' => $item['precio'],
            'subtotal' => $subtotal
        ];
    }
    
    return $items;
}

/**
 * Calcular el total del carrito
 */
function calcularTotal($items) {
    return array_reduce($items, fn($total, $item) => $total + $item['subtotal'], 0);
}