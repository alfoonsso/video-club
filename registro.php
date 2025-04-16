<?php
require_once 'includes/header.php';

// Inicializar variables
$errores = [];
$nombre = '';
$email = '';

// Procesar el formulario si se ha enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener y limpiar datos del formulario
    $nombre = limpiarDatos($_POST['nombre'] ?? '');
    $email = limpiarDatos($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';
    
    // Validaciones
    if (empty($nombre)) {
        $errores[] = 'El nombre es obligatorio';
    }
    
    if (empty($email)) {
        $errores[] = 'El email es obligatorio';
    } elseif (!validarEmail($email)) {
        $errores[] = 'El email no es válido';
    }
    
    if (empty($password)) {
        $errores[] = 'La contraseña es obligatoria';
    }
    
    if ($password !== $confirmar_password) {
        $errores[] = 'Las contraseñas no coinciden';
    }
    
    // Si no hay errores, intentar registro
    if (empty($errores)) {
        $conexion = conectarDB();
        
        // Verificar si el email ya existe
        $query = "SELECT id FROM usuarios WHERE email = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $errores[] = 'El email ya está registrado';
        } else {
            // Encriptar contraseña
            $password_hash = encriptarPassword($password);
            
            // Insertar usuario
            $query = "INSERT INTO usuarios (nombre, email, contraseña) VALUES (?, ?, ?)";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('sss', $nombre, $email, $password_hash);
            
            if ($stmt->execute()) {
                // Iniciar sesión automáticamente
                $id_usuario = $conexion->insert_id;
                $_SESSION['usuario_id'] = $id_usuario;
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['usuario_email'] = $email;
                $_SESSION['rol'] = 'cliente'; // Por defecto es cliente
                
                // Redirige al índice
                redirigir('index.php');
            } else {
                $errores[] = 'Error al registrar usuario: ' . $conexion->error;
            }
        }
        // Cerrar conexión
        $conexion->close();
    }
}
?>

<section class="registro">
    <div class="contenedor">
        <h1 class="titulo-pagina">Crear Cuenta</h1>
        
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
                <legend>Información Personal</legend>
                
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Tu nombre completo" value="<?php echo htmlspecialchars($nombre); ?>" required>
                </div>
                
                <div class="campo">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Tu email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="Tu contraseña" required>
                </div>
                
                <div class="campo">
                    <label for="confirmar_password">Confirmar Contraseña</label>
                    <input type="password" id="confirmar_password" name="confirmar_password" placeholder="Repite tu contraseña" required>
                </div>
            </fieldset>
            
            <input type="submit" value="Crear Cuenta" class="btn btn-primario">
        </form>
        
        <div class="acciones">
            <p>¿Ya tienes cuenta? <a href="login.php">Iniciar Sesión</a></p>
        </div>
    </div>
</section>

<style>
    .registro {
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