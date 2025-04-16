<?php
require_once 'includes/header.php';

// Inicializar variables
$errores = [];
$email = '';

// Procesar el formulario si se ha enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener y limpiar datos del formulario
    $email = limpiarDatos($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validaciones
    if (empty($email)) {
        $errores[] = 'El email es obligatorio';
    } elseif (!validarEmail($email)) {
        $errores[] = 'El email no es válido';
    }
    
    if (empty($password)) {
        $errores[] = 'La contraseña es obligatoria';
    }
    
    // Si no hay errores, intentar login
    if (empty($errores)) {
        $conexion = conectarDB();
        
        // Buscar usuario por email
        $query = "SELECT id, nombre, email, contraseña, rol FROM usuarios WHERE email = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();
            
            // Verificar contraseña
            if (verificarPassword($password, $usuario['contraseña'])) {
                // Login exitoso, guardar datos en sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['rol'] = $usuario['rol'];
                
                // Redirigir según rol
                if ($usuario['rol'] === 'admin') {
                    redirigir('admin.php');
                } else {
                    redirigir('index.php');
                }
            } else {
                $errores[] = 'La contraseña es incorrecta';
            }
        } else {
            $errores[] = 'El usuario no existe';
        }
        
        // Cerrar conexión
        $conexion->close();
    }
}
?>

<section class="login">
    <div class="contenedor">
        <h1 class="titulo-pagina">Iniciar Sesión</h1>
        
        <?php if (!empty($errores)): ?>
            <div class="mensaje error">
                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form class="formulario" method="POST" action="">
            <fieldset>
                <legend>Datos de Acceso</legend>
                
                <div class="campo">
                    <label for="email">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="Tu email" 
                        value="<?php echo htmlspecialchars($email); ?>" 
                        required
                    >
                </div>
                
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Tu contraseña" 
                        required
                    >
                </div>
            </fieldset>
            
            <input type="submit" value="Iniciar Sesión" class="btn btn-primario">
        </form>
        
        <div class="acciones">
            <p>¿No tienes cuenta? <a href="registro.php">Crear cuenta</a></p>
        </div>
    </div>
</section>

<style>
    .login {
        padding: 5rem 0;
    }
    
    .titulo-pagina {
        text-align: center;
        margin-bottom: 3rem;
    }
    
    .acciones {
        text-align: center;
        margin-top: 2rem;
    }
    
    .acciones a {
        color: var(--secundario);
        font-weight: 700;
    }
    
    .acciones a:hover {
        color: var(--primario);
    }
</style>

<?php require_once 'includes/footer.php'; ?> 