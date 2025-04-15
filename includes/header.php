<?php
// Este archivo no debe tener salida antes de iniciar la sesión
require_once 'config/database.php';
require_once 'includes/funciones.php';

// Iniciar sesión
iniciarSesion();

// A partir de aquí puede haber salida HTML
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VideoClub Online</title>
    <link rel="stylesheet" href="assets/css/normalize.css">
    <link rel="stylesheet" href="assets/css/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/scripts.js" defer></script>
    <style>
        :root {
            --primario: #2D3142;
            --secundario: #4F5D75;
            --acento: #EF8354;
            --fondo: #F7F9FB;
            --texto: #333333;
            --blanco: #FFFFFF;
            --gris-claro: #E5E5E5;
            --sombra: rgba(0,0,0,0.05);
            --border-radius: 4px;
            --header-height: 80px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--fondo);
            color: var(--texto);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding-top: var(--header-height); /* Espacio para el header fijo */
        }

        .contenido-principal {
            flex: 1;
            width: 100%;
        }

        .site-header {
            background-color: var(--blanco);
            box-shadow: 0 1px 3px var(--sombra);
            height: var(--header-height);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            width: 100%;
        }

        .contenedor {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            height: 100%;
        }

        .barra {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 100%;
        }

        .logo {
            width: 180px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
        }

        .logo h1 {
            font-size: 2.4rem;
            margin: 0;
            font-weight: 700;
            color: var(--primario);
            white-space: nowrap;
            line-height: 1;
        }

        .logo span {
            color: var(--acento);
        }

        .navegacion-principal {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: calc(100% - 200px);
            height: 100%;
        }
        
        .nav-enlaces {
            display: flex;
            align-items: center;
            gap: 2.5rem;
            height: 100%;
        }

        .navegacion-principal a {
            color: var(--secundario);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
            white-space: nowrap;
            display: inline-block;
            padding: 0.5rem 0;
            position: relative;
            min-width: 100px;
            text-align: center;
        }

        .navegacion-principal a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: var(--acento);
            transition: width 0.3s ease;
        }

        .navegacion-principal a:hover {
            color: var(--acento);
        }

        .navegacion-principal a:hover::after {
            width: 100%;
        }

        .nav-acciones {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            height: 100%;
        }

        .btn-carrito {
            color: var(--secundario);
            font-size: 1.6rem;
            position: relative;
        }

        .btn-carrito:hover {
            color: var(--acento);
        }
        
        .contador-carrito {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--acento);
            color: white;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            line-height: 1;
        }

        .usuario-menu {
            position: relative;
            height: 100%;
            display: flex;
            align-items: center;
        }

        .btn-usuario {
            background: none;
            border: none;
            color: var(--secundario);
            font-size: 1.6rem;
            padding: 0;
            cursor: pointer;
        }

        .btn-usuario:hover {
            color: var(--acento);
        }

        .dropdown-menu {
            position: absolute;
            right: 0;
            top: calc(100% - 10px);
            background: var(--blanco);
            box-shadow: 0 2px 8px var(--sombra);
            border-radius: var(--border-radius);
            min-width: 180px;
            display: none;
            z-index: 10;
        }

        .usuario-menu:hover .dropdown-menu {
            display: block;
        }

        .usuario-nombre {
            display: block;
            padding: 0.8rem;
            background-color: var(--gris-claro);
            text-align: center;
            font-weight: 500;
        }

        .dropdown-menu a {
            display: block;
            padding: 0.8rem;
            color: var(--texto);
            border-bottom: 1px solid var(--gris-claro);
        }

        .dropdown-menu a:last-child {
            border-bottom: none;
        }

        .dropdown-menu a:hover {
            background-color: var(--fondo);
        }

        .dropdown-menu a::after {
            display: none;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            transition: all 0.3s ease;
            white-space: nowrap;
            height: 40px;
        }

        .btn-login {
            color: var(--secundario);
            border: 1px solid var(--gris-claro);
        }

        .btn-login:hover {
            background-color: var(--gris-claro);
        }

        .btn-registro {
            background-color: var(--acento);
            color: var(--blanco);
        }

        .btn-registro:hover {
            background-color: #e67345;
            color: var(--blanco);
        }
        
        .alerta-container {
            margin-top: 1rem;
        }
        
        @media (max-width: 768px) {
            :root {
                --header-height: auto;
            }
            
            body {
                padding-top: 160px;
            }
            
            .site-header {
                height: auto;
                padding: 1rem 0;
            }
            
            .barra {
                flex-direction: column;
                height: auto;
            }
            
            .logo {
                margin-bottom: 1rem;
                justify-content: center;
                width: 100%;
            }
            
            .navegacion-principal {
                width: 100%;
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-enlaces {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .nav-acciones {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="contenedor">
            <div class="barra">
                <a href="index.php" class="logo">
                    <h1>Video<span>Club</span></h1>
                </a>

                <nav class="navegacion-principal">
                    <div class="nav-enlaces">
                        <a href="index.php">Inicio</a>
                        <a href="catalogo.php">Catálogo</a>
                        <?php if(estaAutenticado()): ?>
                            <a href="mis-pedidos.php">Mis Pedidos</a>
                        <?php endif; ?>
                        <a href="contacto.php">Contacto</a>
                    </div>
                    
                    <div class="nav-acciones">
                        <?php if(estaAutenticado()): ?>
                            <a href="carrito.php" class="btn-carrito">
                                <i class="fas fa-shopping-cart"></i>
                                <?php
                                // Obtener total de items en el carrito
                                $conexion_header = conectarDB();
                                $usuario_id = $_SESSION['usuario_id'];
                                $query = "SELECT SUM(cantidad) as total FROM carrito WHERE usuario_id = ?";
                                $stmt = $conexion_header->prepare($query);
                                $stmt->bind_param('i', $usuario_id);
                                $stmt->execute();
                                $resultado = $stmt->get_result();
                                $total_items = 0;
                                
                                if ($resultado && $resultado->num_rows > 0) {
                                    $row = $resultado->fetch_assoc();
                                    $total_items = (int) $row['total'];
                                }
                                
                                if ($total_items > 0):
                                ?>
                                    <span class="contador-carrito"><?php echo $total_items; ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="usuario-menu">
                                <button class="btn-usuario"><i class="fas fa-user"></i></button>
                                <div class="dropdown-menu">
                                    <span class="usuario-nombre"><?php echo $_SESSION['usuario_nombre']; ?></span>
                                    <a href="mi_cuenta.php"><i class="fas fa-user-circle"></i> Mi Cuenta</a>
                                    <a href="mis-pedidos.php"><i class="fas fa-shopping-bag"></i> Mis Pedidos</a>
                                    <?php if(esAdmin()): ?>
                                        <a href="admin.php"><i class="fas fa-tools"></i> Administración</a>
                                    <?php endif; ?>
                                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-login">Iniciar Sesión</a>
                            <a href="registro.php" class="btn btn-registro">Registrarse</a>
                        <?php endif; ?>
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <div class="contenido-principal">
<?php
if(isset($_SESSION['mensaje'])) {
    echo '<div class="contenedor alerta-container">';
    echo mostrarMensaje($_SESSION['mensaje'], $_SESSION['mensaje_tipo'] ?? 'error');
    echo '</div>';
    unset($_SESSION['mensaje']);
    unset($_SESSION['mensaje_tipo']);
}
?>
</div> 