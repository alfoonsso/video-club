<?php
// Funciones comunes para la aplicación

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

// Obtener la vista actual
function obtenerVistaActual() {
    $ruta = basename($_SERVER['PHP_SELF']);
    return str_replace('.php', '', $ruta);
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

// Añadir función para la paginación
function generarPaginacion($pagina_actual, $total_paginas, array $additional_params = [], $script_name = null, $page_param_name = 'pagina', $rango = 2) {
    if ($total_paginas <= 1) {
        return '';
    }

    $html = '<div class="paginacion">';

    // Determinar el script base si no se proporciona
    if ($script_name === null) {
        $script_name = basename($_SERVER['PHP_SELF']);
    }

    // Asegurarse de que el page_param_name no esté en additional_params para evitar duplicados
    unset($additional_params[$page_param_name]); 
    $query_string = http_build_query($additional_params);
    $base_url = $script_name . '?' . (!empty($query_string) ? $query_string . '&' : '');

    // Botón Primera y Anterior
    if ($pagina_actual > 1) {
        $html .= '<a href="' . htmlspecialchars($base_url . $page_param_name . '=1') . '" class="btn-pagina"><i class="fas fa-angle-double-left"></i></a>';
        $html .= '<a href="' . htmlspecialchars($base_url . $page_param_name . '=' . ($pagina_actual - 1)) . '" class="btn-pagina"><i class="fas fa-angle-left"></i></a>';
    }

    // Números de página
    for ($i = max(1, $pagina_actual - $rango); $i <= min($total_paginas, $pagina_actual + $rango); $i++) {
        if ($i == $pagina_actual) {
            $html .= '<a href="#" class="btn-pagina activa" onclick="event.preventDefault();">' . $i . '</a>';
        } else {
            $html .= '<a href="' . htmlspecialchars($base_url . $page_param_name . '=' . $i) . '" class="btn-pagina">' . $i . '</a>';
        }
    }

    // Botón Siguiente y Última
    if ($pagina_actual < $total_paginas) {
        $html .= '<a href="' . htmlspecialchars($base_url . $page_param_name . '=' . ($pagina_actual + 1)) . '" class="btn-pagina"><i class="fas fa-angle-right"></i></a>';
        $html .= '<a href="' . htmlspecialchars($base_url . $page_param_name . '=' . $total_paginas) . '" class="btn-pagina"><i class="fas fa-angle-double-right"></i></a>';
    }

    $html .= '</div>';
    return $html;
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

// Formatea una fecha en formato legible en español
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

// Genera un token CSRF si no existe
function generarTokenCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verifica si el token CSRF es válido
function verificarTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] === $token;
}