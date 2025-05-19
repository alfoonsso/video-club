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
                        <?php if(estaAutenticado()): ?>
                            <li><a href="mis-pedidos.php">Mis Pedidos</a></li>
                        <?php else: ?>
                            <li><a href="login.php">Iniciar Sesión</a></li>
                            <li><a href="registro.php">Registrarse</a></li>
                        <?php endif; ?>
                        <li><a href="contacto.php">Contacto</a></li>
                        <li><a href="politica-privacidad.php">Política de Privacidad</a></li>
                        <li><a href="politica-cookies.php">Política de Cookies</a></li>
                    </ul>
                </div>
                
                <div class="footer-item footer-contact">
                    <h3>Contacto</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Calle Resurrección 23, Cáceres</p>
                    <p><i class="fas fa-phone"></i> +34 600 000 000</p>
                    <p><i class="fas fa-envelope"></i> info@videoclub.com</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> VideoClub. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
</body>
</html> 