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

                echo generarPaginacion($pagina_actual, $total_paginas, $params);
                ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($peliculas)): ?>
            <div class="catalogo">
                <?php foreach ($peliculas as $pelicula): ?>
                    <div class="pelicula">
                        <a href="pelicula.php?id=<?php echo $pelicula['id']; ?>" class="pelicula-imagen-link">
                            <div class="pelicula-imagen" style="background-image: url('assets/img/peliculas/<?php echo $pelicula['imagen']; ?>')"></div>
                        </a>
                        <div class="pelicula-contenido">
                            <a href="pelicula.php?id=<?php echo $pelicula['id']; ?>" class="pelicula-titulo-link">
                                <h3 class="pelicula-titulo"><?php echo $pelicula['titulo']; ?></h3>
                            </a>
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

                    echo generarPaginacion($pagina_actual, $total_paginas, $params);
                    ?>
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

        function limpiarFiltros() {
            // Limpiar inputs
            document.getElementById('titulo').value = '';
            document.getElementById('genero').selectedIndex = 0;
            document.getElementById('director').value = '';
            
            // Eliminar parámetros de la URL actual
            const url = new URL(window.location.href);
            url.searchParams.delete('titulo');
            url.searchParams.delete('genero');
            url.searchParams.delete('director');
            url.searchParams.delete('pagina');
            
            // Recargar la página con la URL limpia
            window.location.href = url.pathname;
        }

        // Asignar el evento al botón
        document.getElementById('limpiar-filtros').addEventListener('click', limpiarFiltros);
                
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