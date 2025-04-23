<?php
require_once 'includes/header.php';

// Conexión a la base de datos
$conexion = conectarDB();

// Obtener películas más recientes
$query = "SELECT * FROM peliculas ORDER BY id DESC LIMIT 8";
$resultado = $conexion->query($query);
$peliculas_recientes = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($pelicula = $resultado->fetch_assoc()) {
        $peliculas_recientes[] = $pelicula;
    }
}

// Obtener películas mejor valoradas
$query = "SELECT p.*, AVG(v.puntuacion) as valoracion_promedio 
          FROM peliculas p 
          LEFT JOIN valoraciones v ON p.id = v.pelicula_id 
          GROUP BY p.id 
          ORDER BY valoracion_promedio DESC 
          LIMIT 4";
$resultado = $conexion->query($query);
$peliculas_valoradas = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($pelicula = $resultado->fetch_assoc()) {
        $peliculas_valoradas[] = $pelicula;
    }
}

// Obtener películas por géneros populares
$query = "SELECT DISTINCT genero FROM peliculas LIMIT 5";
$resultado = $conexion->query($query);
$generos = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $generos[] = $row['genero'];
    }
}

// Cerrar conexión
$conexion->close();
?>

<section class="hero">
    <div class="contenedor">
        <div class="hero-contenido">
            <h1 class="hero-titulo">Descubre el cine<br>a un solo click</h1>
            <p class="hero-texto">Explora nuestra colección de películas en formato físico</p>
            <div class="hero-botones">
                <a href="catalogo.php" class="btn btn-primario">Ver todo el catálogo</a>
            </div>
        </div>
    </div>
</section>

<section class="seccion peliculas-recientes">
    <div class="contenedor">
        <header class="seccion-header">
            <h2>Novedades</h2>
            <a href="catalogo.php" class="ver-mas">Ver todo</a>
        </header>
        
        <div class="carrusel-horizontal">
            <?php if (!empty($peliculas_recientes)): ?>
                <?php foreach ($peliculas_recientes as $pelicula): ?>
                    <div class="pelicula-card">
                        <a href="pelicula.php?id=<?php echo $pelicula['id']; ?>" class="pelicula-enlace">
                            <div class="pelicula-imagen">
                                <img src="assets/img/peliculas/<?php echo $pelicula['imagen']; ?>" alt="<?php echo $pelicula['titulo']; ?>">
                                <?php if(estaAutenticado()): ?>
                                    <button class="btn-agregar" data-id="<?php echo $pelicula['id']; ?>">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <h3 class="pelicula-titulo"><?php echo $pelicula['titulo']; ?></h3>
                            <div class="pelicula-meta">
                                <span class="pelicula-anio"><?php echo $pelicula['año']; ?></span>
                                <span class="pelicula-precio"><?php echo formatearPrecio($pelicula['precio']); ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="mensaje-vacio">No hay películas disponibles actualmente.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="seccion categorias">
    <div class="contenedor">
        <header class="seccion-header">
            <h2>Explora por géneros</h2>
        </header>
        
        <div class="generos-grid">
            <?php foreach ($generos as $genero): ?>
                <a href="catalogo.php?genero=<?php echo urlencode($genero); ?>" class="genero-card">
                    <h3><?php echo $genero; ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="seccion peliculas-valoradas">
    <div class="contenedor">
        <header class="seccion-header">
            <h2>Mejor valoradas</h2>
        </header>
        
        <div class="peliculas-grid">
            <?php if (!empty($peliculas_valoradas)): ?>
                <?php foreach ($peliculas_valoradas as $pelicula): ?>
                    <div class="pelicula-card destacada">
                        <a href="pelicula.php?id=<?php echo $pelicula['id']; ?>" class="pelicula-enlace">
                            <div class="pelicula-imagen">
                                <img src="assets/img/peliculas/<?php echo $pelicula['imagen']; ?>" alt="<?php echo $pelicula['titulo']; ?>">
                                <div class="pelicula-valoracion">
                                    <i class="fas fa-star"></i>
                                    <span><?php echo number_format($pelicula['valoracion_promedio'], 1); ?></span>
                                </div>
                                <?php if(estaAutenticado()): ?>
                                    <button class="btn-agregar" data-id="<?php echo $pelicula['id']; ?>">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <h3 class="pelicula-titulo"><?php echo $pelicula['titulo']; ?></h3>
                            <p class="pelicula-director"><?php echo $pelicula['director']; ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="mensaje-vacio">No hay películas valoradas disponibles.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if(!estaAutenticado()): ?>
<section class="cta">
    <div class="contenedor">
        <div class="cta-contenido">
            <h2>¿Listo para comenzar tu colección?</h2>
            <p>Regístrate ahora y disfruta de ofertas exclusivas.</p>
            <a href="registro.php" class="btn btn-cta">Crear cuenta</a>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Añadir películas al carrito
        const botonesAgregar = document.querySelectorAll('.btn-agregar');
        
        botonesAgregar.forEach(boton => {
            boton.addEventListener('click', function(e) {
                e.preventDefault();
                const peliculaId = this.getAttribute('data-id');
                
                // Aquí puedes implementar la lógica para añadir al carrito usando fetch
                console.log('Añadir película ID: ' + peliculaId);
                
                // Ejemplo de petición fetch
                fetch('controllers/carrito.php?accion=agregar', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'pelicula_id=' + peliculaId + '&cantidad=1'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.exito) {
                        const contadorCarrito = document.querySelector('.contador-carrito');
                        if (contadorCarrito) {
                            contadorCarrito.textContent = data.total_items;
                        }

                        // Recargar la página para mostrar la notificación
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    location.reload();
                });
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?> 