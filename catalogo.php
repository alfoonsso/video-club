<?php
require_once 'includes/header.php';

// Inicializar variables de filtrado
$titulo = '';
$genero = '';
$director = '';

// Configuración de paginación
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$resultados_por_pagina = 12;
$offset = ($pagina_actual - 1) * $resultados_por_pagina;

// Obtener filtros
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $titulo = $_GET['titulo'] ?? '';
    $genero = $_GET['genero'] ?? '';
    $director = $_GET['director'] ?? '';
}

// Conexión a la base de datos
$conexion = conectarDB();

// Construir condiciones SQL para filtros
$condiciones = [];
$parametros = [];
$tipos = '';

if (!empty($titulo)) {
    $condiciones[] = "titulo LIKE ?";
    $parametros[] = "%$titulo%";
    $tipos .= 's';
}

if (!empty($genero)) {
    $condiciones[] = "genero = ?";
    $parametros[] = $genero;
    $tipos .= 's';
}

if (!empty($director)) {
    $condiciones[] = "director LIKE ?";
    $parametros[] = "%$director%";
    $tipos .= 's';
}

// Condicionales como string para la consulta
$where = '';
if (!empty($condiciones)) {
    $where = " WHERE " . implode(' AND ', $condiciones);
}

// Contar total de resultados para paginación
$query_total = "SELECT COUNT(*) as total FROM peliculas $where";
$stmt_total = $conexion->prepare($query_total);

if (!empty($parametros)) {
    $stmt_total->bind_param($tipos, ...$parametros);
}

$stmt_total->execute();
$resultado_total = $stmt_total->get_result();
$total_peliculas = $resultado_total->fetch_assoc()['total'];
$total_paginas = ceil($total_peliculas / $resultados_por_pagina);

// Obtener las películas con paginación
$query = "SELECT * FROM peliculas $where ORDER BY titulo ASC LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($query);

// Combinar parámetros de filtro con los de paginación
$tipos_paginacion = $tipos . 'ii';
$parametros_paginacion = array_merge($parametros, [$resultados_por_pagina, $offset]);
$stmt->bind_param($tipos_paginacion, ...$parametros_paginacion);

$stmt->execute();
$resultado = $stmt->get_result();
$peliculas = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($pelicula = $resultado->fetch_assoc()) {
        $peliculas[] = $pelicula;
    }
}

// Obtener géneros únicos para el filtro
$query_generos = "SELECT DISTINCT genero FROM peliculas ORDER BY genero ASC";
$resultado_generos = $conexion->query($query_generos);
$generos = [];

if ($resultado_generos && $resultado_generos->num_rows > 0) {
    while ($row = $resultado_generos->fetch_assoc()) {
        $generos[] = $row['genero'];
    }
}

$conexion->close();
?>

<section class="catalogo-pagina seccion">
    <div class="contenedor">
        <h1 class="titulo-pagina">Catálogo de Películas</h1>
        
        <div class="filtros">
            <form id="filtro-form" class="formulario-filtro" method="GET" action="">
                <div class="filtro-grid">
                    <div class="campo">
                        <label for="titulo">Título</label>
                        <input 
                            type="text" 
                            id="titulo" 
                            name="titulo" 
                            placeholder="Buscar por título" 
                            value="<?php echo htmlspecialchars($titulo); ?>"
                        >
                    </div>
                    
                    <div class="campo">
                        <label for="genero">Género</label>
                        <select id="genero" name="genero">
                            <option value="">Todos los géneros</option>
                            <?php foreach ($generos as $gen): ?>
                                <option value="<?php echo $gen; ?>" <?php echo $genero === $gen ? 'selected' : ''; ?>>
                                    <?php echo $gen; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="campo">
                        <label for="director">Director</label>
                        <input 
                            type="text" 
                            id="director" 
                            name="director" 
                            placeholder="Buscar por director" 
                            value="<?php echo htmlspecialchars($director); ?>"
                        >
                    </div>
                    
                    <div class="campo">
                        <label>&nbsp;</label>
                        <div class="botones-filtro">
                            <button type="submit" class="btn btn-primario">Filtrar</button>
                            <button type="button" id="limpiar-filtros" class="btn btn-secundario">Limpiar</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Paginación Superior -->
        <?php if ($total_paginas > 1 && !empty($peliculas)): ?>
            <div class="paginacion paginacion-superior">
                <?php
                // Crear la URL base para la paginación manteniendo los filtros
                $params = [];
                if (!empty($titulo)) $params[] = "titulo=" . urlencode($titulo);
                if (!empty($genero)) $params[] = "genero=" . urlencode($genero);
                if (!empty($director)) $params[] = "director=" . urlencode($director);
                $url_params = !empty($params) ? '&' . implode('&', $params) : '';
                ?>
                
                <?php if ($pagina_actual > 1): ?>
                    <a href="catalogo.php?pagina=1<?php echo $url_params; ?>" class="btn-pagina">
                        <i class="fas fa-angle-double-left"></i>
                    </a>
                    <a href="catalogo.php?pagina=<?php echo $pagina_actual - 1; ?><?php echo $url_params; ?>" class="btn-pagina">
                        <i class="fas fa-angle-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $pagina_actual - 2); $i <= min($total_paginas, $pagina_actual + 2); $i++): ?>
                    <a href="catalogo.php?pagina=<?php echo $i; ?><?php echo $url_params; ?>" 
                       class="btn-pagina <?php echo $i === $pagina_actual ? 'activa' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($pagina_actual < $total_paginas): ?>
                    <a href="catalogo.php?pagina=<?php echo $pagina_actual + 1; ?><?php echo $url_params; ?>" class="btn-pagina">
                        <i class="fas fa-angle-right"></i>
                    </a>
                    <a href="catalogo.php?pagina=<?php echo $total_paginas; ?><?php echo $url_params; ?>" class="btn-pagina">
                        <i class="fas fa-angle-double-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($peliculas)): ?>
            <div class="catalogo">
                <?php foreach ($peliculas as $pelicula): ?>
                    <div class="pelicula">
                        <div class="pelicula-imagen" style="background-image: url('assets/img/peliculas/<?php echo $pelicula['imagen']; ?>')"></div>
                        <div class="pelicula-contenido">
                            <h3 class="pelicula-titulo"><?php echo $pelicula['titulo']; ?></h3>
                            <div class="pelicula-meta">
                                <span><?php echo $pelicula['director']; ?></span>
                                <span><?php echo $pelicula['año']; ?></span>
                            </div>
                            <p class="pelicula-genero"><?php echo $pelicula['genero']; ?></p>
                            <p class="pelicula-precio"><?php echo formatearPrecio($pelicula['precio']); ?></p>
                            
                            <?php if($pelicula['stock'] > 0): ?>
                                <div class="pelicula-acciones">
                                    <a href="pelicula.php?id=<?php echo $pelicula['id']; ?>" class="btn btn-secundario">Ver Detalles</a>
                                    <?php if(estaAutenticado()): ?>
                                        <button class="btn btn-primario añadir-carrito" data-id="<?php echo $pelicula['id']; ?>">Añadir</button>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-primario">Comprar</a>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <p class="stock-agotado">Agotado</p>
                                <div class="pelicula-acciones">
                                    <a href="pelicula.php?id=<?php echo $pelicula['id']; ?>" class="btn btn-secundario">Ver Detalles</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
                <div class="paginacion">
                    <?php
                    // Crear la URL base para la paginación manteniendo los filtros
                    $params = [];
                    if (!empty($titulo)) $params[] = "titulo=" . urlencode($titulo);
                    if (!empty($genero)) $params[] = "genero=" . urlencode($genero);
                    if (!empty($director)) $params[] = "director=" . urlencode($director);
                    $url_params = !empty($params) ? '&' . implode('&', $params) : '';
                    ?>
                    
                    <?php if ($pagina_actual > 1): ?>
                        <a href="catalogo.php?pagina=1<?php echo $url_params; ?>" class="btn-pagina">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                        <a href="catalogo.php?pagina=<?php echo $pagina_actual - 1; ?><?php echo $url_params; ?>" class="btn-pagina">
                            <i class="fas fa-angle-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $pagina_actual - 2); $i <= min($total_paginas, $pagina_actual + 2); $i++): ?>
                        <a href="catalogo.php?pagina=<?php echo $i; ?><?php echo $url_params; ?>" 
                           class="btn-pagina <?php echo $i === $pagina_actual ? 'activa' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($pagina_actual < $total_paginas): ?>
                        <a href="catalogo.php?pagina=<?php echo $pagina_actual + 1; ?><?php echo $url_params; ?>" class="btn-pagina">
                            <i class="fas fa-angle-right"></i>
                        </a>
                        <a href="catalogo.php?pagina=<?php echo $total_paginas; ?><?php echo $url_params; ?>" class="btn-pagina">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="mensaje-vacio">
                <p>No se encontraron películas que coincidan con los criterios de búsqueda.</p>
                <a href="catalogo.php" class="btn btn-primario">Ver todas las películas</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
    .catalogo-pagina {
        padding: 8rem 0;
    }
    
    .titulo-pagina {
        margin-bottom: 3rem;
    }
    
    .filtros {
        margin-bottom: 4rem;
    }
    
    .formulario-filtro {
        background-color: var(--gris-claro);
        padding: 2rem;
        border-radius: var(--border-radius);
    }
    
    .filtro-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
        align-items: start;
    }
    
    @media (min-width: 768px) {
        .filtro-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (min-width: 992px) {
        .filtro-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    .campo {
        display: flex;
        flex-direction: column;
    }
    
    .campo label {
        margin-bottom: 0.8rem;
        font-weight: 500;
    }
    
    .campo input,
    .campo select {
        padding: 1rem;
        border: 1px solid #ddd;
        border-radius: var(--border-radius);
        font-size: 1.6rem;
        height: 4.5rem;
    }
    
    .botones-filtro {
        display: flex;
        gap: 0.8rem;
    }
    
    .botones-filtro .btn {
        flex: 1;
        height: 4.5rem;
    }
    
    .catalogo {
        display: grid;
        grid-template-columns: 1fr;
        gap: 3rem;
        margin-bottom: 4rem;
    }
    
    @media (min-width: 480px) {
        .catalogo {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (min-width: 768px) {
        .catalogo {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    @media (min-width: 992px) {
        .catalogo {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    .pelicula {
        background-color: var(--blanco);
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .pelicula:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .pelicula-imagen {
        height: 250px;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }
    
    .pelicula-contenido {
        padding: 1.5rem;
    }
    
    .pelicula-titulo {
        font-size: 1.8rem;
        margin: 0 0 1rem 0;
        font-weight: 600;
        color: var(--negro);
    }
    
    .pelicula-meta {
        display: flex;
        justify-content: space-between;
        margin-bottom: 1rem;
        font-size: 1.4rem;
        color: var(--gris-oscuro);
    }
    
    .pelicula-genero {
        display: inline-block;
        background-color: var(--gris-claro);
        color: var(--texto);
        padding: 0.3rem 0.8rem;
        border-radius: 0.3rem;
        margin-bottom: 1rem;
        font-size: 1.3rem;
    }
    
    .pelicula-precio {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--primario);
        margin-bottom: 1.5rem;
    }
    
    .pelicula-acciones {
        display: flex;
        gap: 1rem;
    }
    
    .stock-agotado {
        color: var(--error);
        font-weight: 500;
        margin-bottom: 1.5rem;
    }
    
    .mensaje-vacio {
        text-align: center;
        padding: 3rem;
        background-color: var(--gris-claro);
        border-radius: var(--border-radius);
    }
    
    .mensaje-vacio p {
        margin-bottom: 1.5rem;
        font-size: 1.8rem;
    }
    
    .paginacion {
        display: flex;
        justify-content: center;
        margin-top: 2rem;
        gap: 0.5rem;
    }
    
    .btn-pagina {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 3rem;
        height: 3rem;
        background-color: var(--gris-claro);
        color: var(--texto);
        border-radius: var(--border-radius);
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .btn-pagina.activa {
        background-color: var(--primario);
        color: var(--blanco);
    }
    
    .btn-pagina:hover {
        background-color: var(--primario-claro);
        color: var(--blanco);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Añadir películas al carrito
        const botonesAgregar = document.querySelectorAll('.añadir-carrito');
        
        botonesAgregar.forEach(boton => {
            boton.addEventListener('click', function() {
                const peliculaId = this.getAttribute('data-id');
                
                // Realizar petición AJAX para añadir al carrito
                const formData = new FormData();
                formData.append('pelicula_id', peliculaId);
                formData.append('cantidad', 1);
                
                fetch('controllers/carrito.php?accion=agregar', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.exito) {
                        // Mostrar notificación
                        mostrarNotificacion('Película añadida al carrito', 'exito');
                        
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
                    mostrarNotificacion('Error al añadir al carrito', 'error');
                    console.error('Error:', error);
                });
            });
        });
        
        // Función para mostrar notificaciones
        function mostrarNotificacion(mensaje, tipo) {
            const notificacion = document.createElement('div');
            notificacion.className = `notificacion ${tipo}`;
            notificacion.innerHTML = mensaje;
            
            document.body.appendChild(notificacion);
            
            // Mostrar notificación
            setTimeout(() => {
                notificacion.classList.add('mostrar');
            }, 100);
            
            // Ocultar y eliminar notificación
            setTimeout(() => {
                notificacion.classList.remove('mostrar');
                setTimeout(() => {
                    document.body.removeChild(notificacion);
                }, 300);
            }, 3000);
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>