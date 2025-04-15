<?php
require_once 'includes/header.php';

// Inicializar variables
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$errores = [];
$comentario = '';
$puntuacion = 5;
$ya_valorado = false;
$valoracion_promedio = 0;
$num_valoraciones = 0;

// Validar el ID
if (!$id) {
    // Redirigir si no hay ID válido
    $_SESSION['mensaje'] = 'ID de película no válido';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('catalogo.php');
}

// Conexión a la base de datos
$conexion = conectarDB();

// Obtener datos de la película
$query = "SELECT * FROM peliculas WHERE id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $id);
$stmt->execute();
$resultado = $stmt->get_result();

// Verificar si existe la película
if ($resultado->num_rows === 0) {
    // Redirigir si no existe
    $_SESSION['mensaje'] = 'La película no existe';
    $_SESSION['mensaje_tipo'] = 'error';
    $conexion->close();
    redirigir('catalogo.php');
}

$pelicula = $resultado->fetch_assoc();

// Procesar el formulario de valoración si se ha enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && estaAutenticado()) {
    $comentario = limpiarDatos($_POST['comentario'] ?? '');
    $puntuacion = filter_var($_POST['puntuacion'] ?? 5, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 5]
    ]);
    
    // Validaciones
    if (empty($comentario)) {
        $errores[] = 'El comentario es obligatorio';
    }
    
    if (!$puntuacion) {
        $errores[] = 'La puntuación es obligatoria';
        $puntuacion = 5;
    }
    
    // Si no hay errores, guardar valoración
    if (empty($errores)) {
        $usuario_id = $_SESSION['usuario_id'];
        
        // Verificar si el usuario ya ha valorado esta película
        $query = "SELECT id FROM valoraciones WHERE usuario_id = ? AND pelicula_id = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param('ii', $usuario_id, $id);
        $stmt->execute();
        $valoracion_existente = $stmt->get_result();
        
        if ($valoracion_existente->num_rows > 0) {
            // Actualizar valoración existente
            $valoracion_id = $valoracion_existente->fetch_assoc()['id'];
            $query = "UPDATE valoraciones SET puntuacion = ?, comentario = ?, fecha = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('isi', $puntuacion, $comentario, $valoracion_id);
        } else {
            // Insertar nueva valoración
            $query = "INSERT INTO valoraciones (usuario_id, pelicula_id, puntuacion, comentario) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($query);
            $stmt->bind_param('iiis', $usuario_id, $id, $puntuacion, $comentario);
        }
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = 'Valoración guardada correctamente';
            $_SESSION['mensaje_tipo'] = 'exito';
            
            // Limpiar variables de formulario
            $comentario = '';
            $puntuacion = 5;
            
            // Recargar la página para mostrar la nueva valoración
            redirigir("pelicula.php?id=$id");
        } else {
            $errores[] = 'Error al guardar la valoración: ' . $conexion->error;
        }
    }
}

// Obtener valoraciones de la película
$query = "SELECT v.*, u.nombre as nombre 
          FROM valoraciones v 
          JOIN usuarios u ON v.usuario_id = u.id 
          WHERE v.pelicula_id = ? 
          ORDER BY v.fecha DESC";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $id);
$stmt->execute();
$resultado_valoraciones = $stmt->get_result();
$valoraciones = [];

if ($resultado_valoraciones && $resultado_valoraciones->num_rows > 0) {
    while ($valoracion = $resultado_valoraciones->fetch_assoc()) {
        $valoraciones[] = $valoracion;
    }
}

// Verificar si el usuario ya ha valorado esta película
if (estaAutenticado()) {
    $usuario_id = $_SESSION['usuario_id'];
    $query = "SELECT id FROM valoraciones WHERE usuario_id = ? AND pelicula_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $usuario_id, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $ya_valorado = ($result && $result->num_rows > 0);
}

// Calcular valoración promedio y número de valoraciones
$query = "SELECT AVG(puntuacion) as promedio, COUNT(*) as total FROM valoraciones WHERE pelicula_id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado && $resultado->num_rows > 0) {
    $row = $resultado->fetch_assoc();
    $valoracion_promedio = $row['promedio'] ?? 0;
    $num_valoraciones = $row['total'] ?? 0;
}

// Cerrar conexión
$conexion->close();
?>

<section class="pelicula-detalle seccion">
    <div class="contenedor">
        <a href="catalogo.php" class="volver"><i class="fas fa-arrow-left"></i> Volver al Catálogo</a>
        
        <div class="pelicula-contenedor">
            <div class="pelicula-imagen">
                <img src="assets/img/peliculas/<?php echo $pelicula['imagen']; ?>" alt="<?php echo $pelicula['titulo']; ?>">
            </div>
            
            <div class="pelicula-info">
                <h1 class="pelicula-titulo"><?php echo $pelicula['titulo']; ?></h1>
                
                <div class="pelicula-meta">
                    <p><span>Director:</span> <?php echo $pelicula['director']; ?></p>
                    <p><span>Año:</span> <?php echo $pelicula['año']; ?></p>
                    <p><span>Género:</span> <?php echo $pelicula['genero']; ?></p>
                </div>
                
                <div class="pelicula-precio-contenedor">
                    <p class="pelicula-precio"><?php echo formatearPrecio($pelicula['precio']); ?></p>
                    
                    <?php if($pelicula['stock'] > 0): ?>
                        <p class="disponibilidad en-stock">Disponible</p>
                    <?php else: ?>
                        <p class="disponibilidad sin-stock">Agotado</p>
                    <?php endif; ?>
                </div>
                
                <div class="pelicula-descripcion">
                    <h3>Sinopsis</h3>
                    <p><?php echo $pelicula['descripcion']; ?></p>
                </div>
                
                <?php if($pelicula['stock'] > 0 && estaAutenticado()): ?>
                    <button class="btn btn-primario añadir-carrito" data-id="<?php echo $pelicula['id']; ?>">
                        Añadir al Carrito
                    </button>
                <?php elseif($pelicula['stock'] > 0): ?>
                    <a href="login.php" class="btn btn-primario">Iniciar sesión para comprar</a>
                <?php endif; ?>
                
                <?php if(!empty($valoracion_promedio)): ?>
                    <div class="pelicula-valoracion">
                        <div class="valoracion-promedio">
                            <span class="valor"><?php echo number_format($valoracion_promedio, 1); ?></span>
                            <div class="estrellas">
                                <?php for($i = 0; $i < 5; $i++): ?>
                                    <?php if($i < floor($valoracion_promedio)): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif($i < $valoracion_promedio): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <span class="num-valoraciones">(<?php echo $num_valoraciones; ?> valoraciones)</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if(estaAutenticado()): ?>
            <div class="valoracion-form-container">
                <h2>Deja tu valoración</h2>
                
                <?php if(!$ya_valorado): ?>
                    <form class="valoracion-form" method="POST" action="pelicula.php?id=<?php echo $pelicula['id']; ?>">
                        <div class="campo">
                            <label for="puntuacion">Puntuación:</label>
                            <div class="rating-select">
                                <?php for($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" id="star<?php echo $i; ?>" name="puntuacion" value="<?php echo $i; ?>" <?php echo $puntuacion == $i ? 'checked' : ''; ?>>
                                    <label for="star<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="campo">
                            <label for="comentario">Comentario:</label>
                            <textarea id="comentario" name="comentario" placeholder="Escribe tu opinión..."><?php echo $comentario; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primario">Enviar valoración</button>
                    </form>
                <?php else: ?>
                    <p class="ya-valorado">Ya has valorado esta película. Gracias por tu opinión.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($valoraciones)): ?>
            <div class="valoraciones">
                <h2>Opiniones de clientes</h2>
                
                <?php foreach($valoraciones as $v): ?>
                    <div class="valoracion">
                        <div class="valoracion-usuario">
                            <h4><?php echo $v['nombre']; ?></h4>
                            <div class="valoracion-estrellas">
                                <?php for($i = 0; $i < 5; $i++): ?>
                                    <?php if($i < $v['puntuacion']): ?>
                                        <i class="fas fa-star"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="valoracion-fecha"><?php echo formatearFecha($v['fecha']); ?></p>
                        <p class="valoracion-comentario"><?php echo $v['comentario']; ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
    .volver {
        display: inline-flex;
        align-items: center;
        margin-bottom: 2rem;
        color: var(--secundario);
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .volver i {
        margin-right: 0.5rem;
    }
    
    .volver:hover {
        color: var(--acento);
    }
    
    .pelicula-contenedor {
        display: grid;
        grid-template-columns: 1fr;
        gap: 3rem;
        margin-bottom: 4rem;
    }
    
    @media (min-width: 768px) {
        .pelicula-contenedor {
            grid-template-columns: 35% 1fr;
        }
    }
    
    .pelicula-imagen {
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: 0 2px 8px var(--sombra);
        aspect-ratio: 2/3; /* Proporción estándar de un póster de película */
    }
    
    .pelicula-imagen img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .pelicula-titulo {
        font-size: 3rem;
        margin-bottom: 1.5rem;
    }
    
    .pelicula-meta {
        margin-bottom: 2rem;
    }
    
    .pelicula-meta p {
        margin-bottom: 0.8rem;
        font-size: 1.6rem;
    }
    
    .pelicula-meta span {
        font-weight: 600;
        color: var(--secundario);
    }
    
    .pelicula-precio-contenedor {
        display: flex;
        align-items: center;
        gap: 2rem;
        margin-bottom: 2rem;
    }
    
    .pelicula-precio {
        font-size: 2.4rem;
        font-weight: 700;
        color: var(--acento);
    }
    
    .disponibilidad {
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: var(--border-radius);
    }
    
    .en-stock {
        background-color: rgba(46, 204, 113, 0.1);
        color: var(--exito);
    }
    
    .sin-stock {
        background-color: rgba(231, 76, 60, 0.1);
        color: var(--error);
    }
    
    .pelicula-descripcion {
        margin-bottom: 2.5rem;
    }
    
    .pelicula-descripcion h3 {
        margin-bottom: 1rem;
        font-size: 1.8rem;
    }
    
    .pelicula-valoracion {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-top: 2.5rem;
    }
    
    .valoracion-promedio {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .valoracion-promedio .valor {
        font-size: 2.2rem;
        font-weight: 700;
    }
    
    .valoracion-promedio .estrellas {
        color: #FFB900;
    }
    
    .num-valoraciones {
        color: var(--gris);
        font-size: 1.4rem;
    }
    
    .valoracion-form-container {
        margin: 4rem 0;
    }
    
    .valoracion-form-container h2 {
        margin-bottom: 2rem;
    }
    
    .valoracion-form {
        background-color: var(--fondo);
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: 0 2px 8px var(--sombra);
    }
    
    .ya-valorado {
        background-color: var(--fondo);
        padding: 2rem;
        border-radius: var(--border-radius);
        font-style: italic;
        color: var(--gris);
    }
    
    .rating-select {
        display: flex;
        flex-direction: row-reverse;
        justify-content: flex-end;
    }
    
    .rating-select input {
        display: none;
    }
    
    .rating-select label {
        cursor: pointer;
        font-size: 2rem;
        color: #ddd;
        padding: 0 0.2rem;
    }
    
    .rating-select label:hover,
    .rating-select label:hover ~ label,
    .rating-select input:checked ~ label {
        color: #FFB900;
    }
    
    .valoraciones h2 {
        margin-bottom: 2rem;
    }
    
    .valoracion-comentario {
        margin-top: 1rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Añadir al carrito con cantidad seleccionada
        const botonAñadir = document.querySelector('.añadir-carrito');
        
        if (botonAñadir) {
            botonAñadir.addEventListener('click', function() {
                const peliculaId = this.getAttribute('data-id');
                const cantidad = document.getElementById('cantidad').value;
                
                // Realizar petición AJAX para añadir la película al carrito
                const formData = new FormData();
                formData.append('pelicula_id', peliculaId);
                formData.append('cantidad', cantidad);
                
                fetch('controllers/carrito.php?accion=agregar', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.exito) {
                        mostrarNotificacion(`${cantidad} película(s) añadida(s) al carrito`, 'exito');
                        
                        // Actualizar contador del carrito si existe
                        const contadorCarrito = document.querySelector('.contador-carrito');
                        if (contadorCarrito) {
                            contadorCarrito.textContent = data.total_items;
                        }
                    } else {
                        mostrarNotificacion(data.mensaje, 'error');
                    }
                })
                .catch(error => {
                    mostrarNotificacion('Error al añadir la película al carrito', 'error');
                    console.error('Error:', error);
                });
            });
        }
        
        // Eliminar valoración (admin)
        const botonesEliminar = document.querySelectorAll('.btn-eliminar-valoracion');
        
        if (botonesEliminar.length > 0) {
            botonesEliminar.forEach(boton => {
                boton.addEventListener('click', function() {
                    if (confirm('¿Estás seguro de que deseas eliminar esta valoración?')) {
                        const valoracionId = this.getAttribute('data-id');
                        
                        // Realizar petición AJAX para eliminar la valoración
                        const formData = new FormData();
                        formData.append('valoracion_id', valoracionId);
                        
                        fetch('controllers/valoraciones.php?accion=eliminar', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.exito) {
                                // Eliminar elemento del DOM
                                this.closest('.valoracion').remove();
                                mostrarNotificacion('Valoración eliminada correctamente', 'exito');
                                
                                // Si no hay más valoraciones, mostrar mensaje
                                const valoraciones = document.querySelectorAll('.valoracion');
                                if (valoraciones.length === 0) {
                                    const contenedor = document.querySelector('.valoraciones-contenedor');
                                    contenedor.innerHTML = '<p class="no-valoraciones">No hay valoraciones todavía. ¡Sé el primero en opinar!</p>';
                                }
                            } else {
                                mostrarNotificacion(data.mensaje, 'error');
                            }
                        })
                        .catch(error => {
                            mostrarNotificacion('Error al eliminar la valoración', 'error');
                            console.error('Error:', error);
                        });
                    }
                });
            });
        }
        
        // Función para mostrar notificaciones
        function mostrarNotificacion(mensaje, tipo = 'info') {
            // Crear elemento de notificación
            const notificacion = document.createElement('div');
            notificacion.className = `notificacion ${tipo}`;
            notificacion.textContent = mensaje;
            
            // Añadir al DOM
            document.body.appendChild(notificacion);
            
            // Mostrar con animación
            setTimeout(() => {
                notificacion.classList.add('mostrar');
            }, 10);
            
            // Ocultar después de 3 segundos
            setTimeout(() => {
                notificacion.classList.remove('mostrar');
                setTimeout(() => {
                    notificacion.remove();
                }, 300);
            }, 3000);
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?> 