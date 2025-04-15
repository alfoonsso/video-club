<?php
/**
 * Configuración de la base de datos
 */

// Parámetros de conexión a la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'komunio');
define('DB_NAME', 'videoclub_online');
define('DB_CHARSET', 'utf8mb4');

// Conexión a la base de datos usando mysqli
function conectarDB() {
    $conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Verificar la conexión
    if ($conexion->connect_error) {
        die("Error de conexión: " . $conexion->connect_error);
    }
    
    // Establecer el conjunto de caracteres
    $conexion->set_charset(DB_CHARSET);
    
    return $conexion;
}

// Función para limpiar datos de entrada
function limpiarDatos($datos) {
    $datos = trim($datos);
    $datos = stripslashes($datos);
    $datos = htmlspecialchars($datos);
    return $datos;
}

// Función para escapar datos para SQL
function escaparSQL($conexion, $datos) {
    if (is_array($datos)) {
        foreach ($datos as $key => $value) {
            $datos[$key] = $conexion->real_escape_string($value);
        }
    } else {
        $datos = $conexion->real_escape_string($datos);
    }
    return $datos;
} 