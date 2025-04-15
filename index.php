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
$query = "SELECT DISTINCT genero FROM peliculas LIMIT 4";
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

<style>
    /* Estilos generales */
    :root {
        --espacio-seccion: 4rem;
    }
    
    .seccion {
        padding: var(--espacio-seccion) 0;
    }
    
    .seccion-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .seccion-header h2 {
        font-size: 2.2rem;
        font-weight: 600;
        color: var(--primario);
        margin: 0;
    }
    
    .ver-mas {
        color: var(--acento);
        font-weight: 500;
        text-decoration: none;
    }
    
    /* Hero */
    .hero {
        background: linear-gradient(to right, rgba(45, 49, 66, 0.9), rgba(45, 49, 66, 0.6)), url('assets/img/hero-bg.jpg');
        background-size: cover;
        background-position: center;
        padding: 6rem 0;
        color: var(--blanco);
    }
    
    .hero-contenido {
        max-width: 60rem;
    }
    
    .hero-titulo {
        font-size: 3.6rem;
        font-weight: 700;
        margin-bottom: 1.5rem;
        line-height: 1.2;
    }
    
    .hero-texto {
        font-size: 1.8rem;
        margin-bottom: 2.5rem;
        opacity: 0.9;
    }
    
    .hero-botones {
        display: flex;
        gap: 1rem;
    }
    
    .btn-primario {
        background-color: var(--acento);
        color: var(--blanco);
        padding: 1rem 2rem;
        border-radius: var(--border-radius);
        text-decoration: none;
        font-weight: 500;
        transition: background-color 0.3s ease;
    }
    
    .btn-primario:hover {
        background-color: #e67345;
    }
    
    /* Carrusel horizontal */
    .carrusel-horizontal {
        display: flex;
        overflow-x: auto;
        gap: 2rem;
        padding: 1rem 0;
        scrollbar-width: thin;
        scrollbar-color: var(--secundario) var(--fondo);
    }
    
    .carrusel-horizontal::-webkit-scrollbar {
        height: 6px;
    }
    
    .carrusel-horizontal::-webkit-scrollbar-track {
        background: var(--gris-claro);
        border-radius: 10px;
    }
    
    .carrusel-horizontal::-webkit-scrollbar-thumb {
        background-color: var(--secundario);
        border-radius: 10px;
    }
    
    /* Tarjetas de películas */
    .pelicula-card {
        flex: 0 0 auto;
        width: 180px;
        transition: transform 0.3s ease;
    }
    
    .pelicula-card:hover {
        transform: translateY(-5px);
    }
    
    .pelicula-enlace {
        text-decoration: none;
        color: var(--texto);
    }
    
    .pelicula-imagen {
        position: relative;
        height: 270px;
        border-radius: var(--border-radius);
        overflow: hidden;
        margin-bottom: 1rem;
    }
    
    .pelicula-imagen img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }
    
    .pelicula-card:hover .pelicula-imagen img {
        transform: scale(1.05);
    }
    
    .btn-agregar {
        position: absolute;
        bottom: 1rem;
        right: 1rem;
        background-color: var(--acento);
        color: var(--blanco);
        border: none;
        width: 3rem;
        height: 3rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .pelicula-card:hover .btn-agregar {
        opacity: 1;
    }
    
    .pelicula-valoracion {
        position: absolute;
        top: 1rem;
        left: 1rem;
        background-color: rgba(0, 0, 0, 0.7);
        color: #FFD700;
        padding: 0.4rem 0.8rem;
        border-radius: 2rem;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    
    .pelicula-titulo {
        font-size: 1.5rem;
        font-weight: 500;
        margin: 0 0 0.5rem 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .pelicula-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 1.3rem;
        color: var(--secundario);
    }
    
    .pelicula-precio {
        color: var(--acento);
        font-weight: 600;
    }
    
    .pelicula-director {
        font-size: 1.3rem;
        color: var(--secundario);
        margin: 0;
    }
    
    /* Grid de géneros */
    .generos-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 2rem;
    }
    
    .genero-card {
        background-color: var(--fondo);
        border: 1px solid var(--gris-claro);
        border-radius: var(--border-radius);
        padding: 2rem;
        text-align: center;
        text-decoration: none;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px var(--sombra);
    }
    
    .genero-card h3 {
        margin: 0;
        color: var(--secundario);
        font-size: 1.6rem;
        font-weight: 500;
        transition: color 0.3s ease;
    }
    
    .genero-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        background-color: var(--primario);
    }
    
    .genero-card:hover h3 {
        color: var(--acento);
    }
    
    /* Grid de películas */
    .peliculas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 2rem;
    }
    
    /* CTA */
    .cta {
        background-color: var(--primario);
        color: var(--blanco);
        padding: 5rem 0;
        margin-top: var(--espacio-seccion);
    }
    
    .cta-contenido {
        text-align: center;
        max-width: 60rem;
        margin: 0 auto;
    }
    
    .cta-contenido h2 {
        font-size: 2.8rem;
        margin-bottom: 1rem;
        color: var(--blanco);
    }
    
    .cta-contenido p {
        font-size: 1.6rem;
        margin-bottom: 2.5rem;
        opacity: 0.9;
    }
    
    .btn-cta {
        background-color: var(--acento);
        color: var(--blanco);
        padding: 1rem 2.5rem;
        border-radius: var(--border-radius);
        text-decoration: none;
        font-weight: 500;
        transition: background-color 0.3s ease;
        display: inline-block;
    }
    
    .btn-cta:hover {
        background-color: #e67345;
    }
    
    /* Mensaje vacío */
    .mensaje-vacio {
        text-align: center;
        padding: 3rem;
        color: var(--secundario);
        font-style: italic;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .hero-titulo {
            font-size: 2.8rem;
        }
        
        .hero-texto {
            font-size: 1.6rem;
        }
        
        .pelicula-card {
            width: 150px;
        }
        
        .pelicula-imagen {
            height: 225px;
        }
    }
</style>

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
                        // Mostrar notificación de éxito
                        alert('Película añadida al carrito');
                    } else {
                        // Mostrar error
                        alert('Error: ' + data.mensaje);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?> 