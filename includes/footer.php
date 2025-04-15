    </div><!-- fin .contenido-principal -->

    <footer class="site-footer">
        <div class="contenedor">
            <div class="footer-content">
                <div class="footer-item footer-logo">
                    <h2>Video<span>Club</span></h2>
                    <p>Tu tienda online de películas clásicas y modernas.</p>
                </div>
                
                <div class="footer-item footer-links">
                    <h3>Enlaces Rápidos</h3>
                    <ul>
                        <li><a href="index.php">Inicio</a></li>
                        <li><a href="catalogo.php">Catálogo</a></li>
                        <li><a href="contacto.php">Contacto</a></li>
                        <?php if(estaAutenticado()): ?>
                            <li><a href="mis-pedidos.php">Mis Pedidos</a></li>
                        <?php else: ?>
                            <li><a href="login.php">Iniciar Sesión</a></li>
                            <li><a href="registro.php">Registrarse</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="footer-item footer-contact">
                    <h3>Contacto</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Calle Película 123, Ciudad</p>
                    <p><i class="fas fa-phone"></i> +34 600 000 000</p>
                    <p><i class="fas fa-envelope"></i> info@videoclub.com</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> VideoClub. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
    
    <style>
        .site-footer {
            background-color: var(--primario);
            color: var(--gris-claro);
            padding: 2rem 0 1rem;
            width: 100%;
        }
        
        .footer-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }
        
        .footer-item {
            flex: 1;
            min-width: 200px;
        }
        
        .footer-item h3 {
            color: var(--blanco);
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.7rem;
        }
        
        .footer-item p {
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }
        
        .footer-links ul {
            list-style: none;
            padding: 0;
            
            gap: 0.8rem;
        }
        
        .footer-links ul li {
            margin-right: 1rem;
        }
        
        .footer-item a {
            color: var(--gris-claro);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-item a:hover {
            color: var(--acento);
        }
        
        .footer-item i {
            margin-right: 0.5rem;
            color: var(--acento);
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1rem;
            text-align: center;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .footer-links ul {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .footer-links ul li {
                margin-right: 0;
            }
        }
    </style>
</body>
</html> 