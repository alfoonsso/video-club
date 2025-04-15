<?php
/**
 * Funciones comunes para la aplicación
 */

// Iniciar sesión si no está iniciada
function iniciarSesion() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// Verificar si el usuario está autenticado
function estaAutenticado() {
    iniciarSesion();
    return isset($_SESSION['usuario_id']);
}

// Verificar si el usuario es administrador
function esAdmin() {
    iniciarSesion();
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

// Redirigir a una página
function redirigir($pagina) {
    if (headers_sent()) {
        // Si ya se han enviado los headers, redireccionar con JavaScript
        echo "<script>window.location.href='$pagina';</script>";
        echo '<noscript>';
        echo '<meta http-equiv="refresh" content="0;url='.$pagina.'">';
        echo '</noscript>';
        exit;
    } else {
        header("Location: $pagina");
        exit;
    }
}

// Mostrar mensajes de error o éxito
function mostrarMensaje($mensaje, $tipo = 'error') {
    return '<div class="mensaje ' . $tipo . '">' . $mensaje . '</div>';
}

// Generar una cadena aleatoria para tokens
function generarToken($longitud = 32) {
    return bin2hex(random_bytes($longitud / 2));
}

// Encriptar contraseña
function encriptarPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

// Verificar contraseña
function verificarPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Simplificar formatearPrecio para usar locale
function formatearPrecio($precio) {
    return number_format($precio, 2, ',', '.') . ' €';
}

// Añadir función para validación genérica
function validarDatos($datos, $campos_requeridos) {
    $errores = [];
    foreach ($campos_requeridos as $campo) {
        if (empty($datos[$campo])) {
            $errores[] = "El campo $campo es requerido";
        }
    }
    return $errores;
}

// Añadir función para respuesta JSON estándar
function responderJSON($exito, $mensaje, $datos = []) {
    echo json_encode([
        'exito' => $exito,
        'mensaje' => $mensaje,
        'datos' => $datos
    ]);
    exit;
}

// Obtener la URL actual
function obtenerURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $uri = $_SERVER['REQUEST_URI'];
    return "$protocol://$host$uri";
}

// Validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Formatea una fecha en formato legible en español
 * @param string $fecha Fecha en formato database
 * @return string Fecha formateada
 */
function formatearFecha($fecha) {
    $timestamp = strtotime($fecha);
    $meses = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ];
    
    $dia = date('j', $timestamp);
    $mes = $meses[date('n', $timestamp) - 1];
    $anio = date('Y', $timestamp);
    
    return "$dia de $mes de $anio";
}