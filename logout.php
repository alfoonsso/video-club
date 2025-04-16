<?php
require_once 'includes/funciones.php';

iniciarSesion();

// Cerrar sesión
session_unset();
session_destroy();

// Redirigir a la página principal
redirigir('index.php');
?> 