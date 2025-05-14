<?php
/**
 * Controlador para gestionar las valoraciones de películas
 */

require_once '../config/database.php';
require_once '../includes/funciones.php';

// Iniciar sesión
iniciarSesion();

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    echo json_encode([
        'exito' => false, 
        'mensaje' => 'Debe iniciar sesión para gestionar valoraciones'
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
        agregarValoracion($conexion, $usuario_id);
        break;
    case 'eliminar':
        eliminarValoracion($conexion);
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
 * Validar datos de valoración
 */
function validarDatosValoracion($datos) {
    $pelicula_id = filter_var($datos['pelicula_id'] ?? 0, FILTER_VALIDATE_INT);
    $puntuacion = filter_var($datos['puntuacion'] ?? 5, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 5]
    ]);
    $comentario = limpiarDatos($datos['comentario'] ?? '');
    
    if (!$pelicula_id || !$puntuacion || empty($comentario)) {
        throw new Exception('Todos los campos son obligatorios');
    }
    
    return [
        'pelicula_id' => $pelicula_id,
        'puntuacion' => $puntuacion,
        'comentario' => $comentario
    ];
}

/**
 * Verificar si la película existe
 */
function verificarPeliculaExiste($conexion, $pelicula_id) {
    $query = "SELECT id FROM peliculas WHERE id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $pelicula_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        throw new Exception('La película no existe');
    }
}

/**
 * Obtener datos del usuario
 */
function obtenerDatosUsuario($conexion, $usuario_id) {
    $query = "SELECT nombre FROM usuarios WHERE id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Guardar o actualizar una valoración
 */
function guardarValoracion($conexion, $usuario_id, $pelicula_id, $puntuacion, $comentario) {
    $query = "INSERT INTO valoraciones (usuario_id, pelicula_id, puntuacion, comentario) 
              VALUES (?, ?, ?, ?) 
              ON DUPLICATE KEY UPDATE 
              puntuacion = VALUES(puntuacion), 
              comentario = VALUES(comentario), 
              fecha = CURRENT_TIMESTAMP";
              
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('iiis', $usuario_id, $pelicula_id, $puntuacion, $comentario);
    return $stmt->execute();
}

/**
 * Agregar una valoración a una película
 */
function agregarValoracion($conexion, $usuario_id) {
    try {
        $datos = validarDatosValoracion($_POST);
        verificarPeliculaExiste($conexion, $datos['pelicula_id']);
        
        if (guardarValoracion($conexion, $usuario_id, $datos['pelicula_id'], 
                            $datos['puntuacion'], $datos['comentario'])) {
            
            $usuario = obtenerDatosUsuario($conexion, $usuario_id);
            
            echo json_encode([
                'exito' => true,
                'mensaje' => 'Valoración guardada correctamente',
                'valoracion' => [
                    'id' => $conexion->insert_id,
                    'usuario_nombre' => $usuario['nombre'],
                    'puntuacion' => $datos['puntuacion'],
                    'comentario' => $datos['comentario'],
                    'fecha' => date('Y-m-d H:i:s'),
                    'puede_eliminar' => esAdmin()
                ]
            ]);
        } else {
            throw new Exception('Error al guardar la valoración: ' . $conexion->error);
        }
    } catch (Exception $e) {
        echo json_encode([
            'exito' => false,
            'mensaje' => $e->getMessage()
        ]);
    }
}

/**
 * Eliminar una valoración
 */
function eliminarValoracion($conexion) {
    // Verificar si el usuario es administrador
    if (!esAdmin()) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'No tiene permisos para realizar esta acción'
        ]);
        return;
    }
    
    // Obtener ID de la valoración
    $valoracion_id = filter_var($_POST['valoracion_id'] ?? 0, FILTER_VALIDATE_INT);
    
    // Validar datos
    if (!$valoracion_id) {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'ID de valoración no válido'
        ]);
        return;
    }
    
    // Eliminar valoración
    $query = "DELETE FROM valoraciones WHERE id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('i', $valoracion_id);
    
    // Ejecutar la consulta
    if ($stmt->execute()) {
        echo json_encode([
            'exito' => true, 
            'mensaje' => 'Valoración eliminada correctamente'
        ]);
    } else {
        echo json_encode([
            'exito' => false, 
            'mensaje' => 'Error al eliminar la valoración: ' . $conexion->error
        ]);
    }
}
?>