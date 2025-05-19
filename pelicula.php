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
    $query = "SELECT id, puntuacion, comentario FROM valoraciones WHERE usuario_id = ? AND pelicula_id = ?";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param('ii', $usuario_id, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $ya_valorado = ($result && $result->num_rows > 0);
    
    // Si ya ha valorado, obtener los datos de la valoración
    if ($ya_valorado) {
        $valoracion_usuario = $result->fetch_assoc();
        $valoracion_id = $valoracion_usuario['id'];
        $puntuacion = $valoracion_usuario['puntuacion'];
        $comentario = $valoracion_usuario['comentario'];
    }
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
                <h1 class="pelicula-titulo"><b><?php echo $pelicula['titulo']; ?></b></h1>
                
                <div class="pelicula-meta-columns">
                    <div class="pelicula-meta-col">
                        <p><span><b>Director:</b></span> <?php echo $pelicula['director']; ?></p>
                        <p><span><b>Año:</b></span> <?php echo $pelicula['año']; ?></p>
                        <p><span><b>Género:</b></span> <?php echo $pelicula['genero']; ?></p>
                        <?php if(!empty($pelicula['duracion'])): ?>
                            <p><span><b>Duración:</b></span> <?php echo $pelicula['duracion']; ?> minutos</p>
                        <?php endif; ?> 
                        <?php if(!empty($pelicula['pais'])): ?>
                            <p><span><b>País:</b></span> <?php echo $pelicula['pais']; ?></p>
                        <?php endif; ?>
                        <br>
                    </div>
                    <div class="pelicula-meta-col">
                        <?php if(!empty($pelicula['formato'])): ?>
                            <p><span><b>Formato:</b></span> <?php echo $pelicula['formato']; ?></p>
                        <?php endif; ?>
                        <?php if(!empty($pelicula['clasificacion'])): ?>
                            <p><span><b>Clasificación:</b></span> <?php echo $pelicula['clasificacion']; ?></p>
                        <?php endif; ?>
                        <?php if(!empty($pelicula['reparto'])): ?>
                            <p><span><b>Reparto:</b></span> <?php echo $pelicula['reparto']; ?></p>
                        <?php endif; ?>
                    </div>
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
                    <h3><b>Sinopsis</b></h3>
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
                <?php if(!$ya_valorado): ?>
                    <h2>Deja tu valoración</h2>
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
                    <div id="valoracion-existente">
                        <h2>Tu valoración</h2>
                        <div class="mi-valoracion">
                            <div class="valoracion-estrellas">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $puntuacion ? 'activa' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="valoracion-comentario"><?php echo $comentario; ?></p>
                            <button id="btn-editar-valoracion" class="btn btn-secundario">
                                <i class="fas fa-edit"></i> Editar valoración
                            </button>
                        </div>
                    </div>
                    
                    <div id="form-editar-valoracion" style="display: none;">
                        <h2>Editar tu valoración</h2>
                        <form class="valoracion-form" method="POST" action="pelicula.php?id=<?php echo $pelicula['id']; ?>">
                            <div class="campo">
                                <label for="puntuacion-edit">Puntuación:</label>
                                <div class="rating-select">
                                    <?php for($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="star-edit<?php echo $i; ?>" name="puntuacion" value="<?php echo $i; ?>" <?php echo $puntuacion == $i ? 'checked' : ''; ?>>
                                        <label for="star-edit<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <div class="campo">
                                <label for="comentario-edit">Comentario:</label>
                                <textarea id="comentario-edit" name="comentario" placeholder="Escribe tu opinión..."><?php echo $comentario; ?></textarea>
                            </div>
                            
                            <div class="acciones-form">
                                <button type="submit" class="btn btn-primario">Actualizar valoración</button>
                                <button type="button" id="btn-cancelar-edicion" class="btn btn-secundario">Cancelar</button>
                            </div>
                        </form>
                    </div>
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

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Añadir al carrito con cantidad seleccionada
        const botonAñadir = document.querySelector('.añadir-carrito');
        
        if (botonAñadir) {
            botonAñadir.addEventListener('click', function() {
                const peliculaId = this.getAttribute('data-id');
                const cantidad = 1;
                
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

         // Elementos para editar valoración
        const btnEditarValoracion = document.getElementById('btn-editar-valoracion');
        const btnCancelarEdicion = document.getElementById('btn-cancelar-edicion');
        const valoracionExistente = document.getElementById('valoracion-existente');
        const formEditarValoracion = document.getElementById('form-editar-valoracion');
        
        // Mostrar formulario de edición al hacer clic en el botón editar
        if (btnEditarValoracion) {
            btnEditarValoracion.addEventListener('click', function() {
                valoracionExistente.style.display = 'none';
                formEditarValoracion.style.display = 'block';
            });
        }
        
        // Ocultar formulario de edición al hacer clic en cancelar
        if (btnCancelarEdicion) {
            btnCancelarEdicion.addEventListener('click', function() {
                formEditarValoracion.style.display = 'none';
                valoracionExistente.style.display = 'block';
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