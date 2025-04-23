<?php
require_once 'includes/header.php';
?>

<section class="contacto-pagina">
    <div class="contenedor">
        <h1 class="titulo-pagina">Contacto</h1>
        
        <div class="contacto-contenido">
            <div class="contacto-info">
                <h2>Información de Contacto</h2>
                
                <div class="info-bloque">
                    <i class="fa-solid fa-location-dot"></i>
                    <div>
                        <h3>Dirección</h3>
                        <p>Calle Principal 123<br>28001 Madrid, España</p>
                    </div>
                </div>
                
                <div class="info-bloque">
                    <i class="fa-solid fa-phone"></i>
                    <div>
                        <h3>Teléfono</h3>
                        <p>900 123 456</p>
                        <p class="texto-small">Lunes a Viernes, 9:00-18:00</p>
                    </div>
                </div>
                
                <div class="info-bloque">
                    <i class="fa-solid fa-envelope"></i>
                    <div>
                        <h3>Email</h3>
                        <p><a href="mailto:info@videocluboclub.com">info@videocluboclub.com</a></p>
                    </div>
                </div>
                
                <div class="redes-sociales">
                    <h3>Síguenos en Redes Sociales</h3>
                    <div class="redes-iconos">
                        <a href="#" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-facebook"></i>
                        </a>
                        <a href="#" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <a href="#" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-twitter"></i>
                        </a>
                        <a href="#" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="contacto-formulario">
                <h2>Envíanos un Mensaje</h2>
                
                <form id="formulario-contacto">
                    <div id="respuesta-contacto" class="alerta"></div>
                    
                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="campo">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="campo">
                        <label for="asunto">Asunto</label>
                        <input type="text" id="asunto" name="asunto" required>
                    </div>
                    
                    <div class="campo">
                        <label for="mensaje">Mensaje</label>
                        <textarea id="mensaje" name="mensaje" rows="5" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primario">Enviar Mensaje</button>
                </form>
            </div>
        </div>
    </div>
</section>

<div class="mapa-contacto">
    <h2>Nuestra Ubicación</h2>
    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d12144.482770155595!2d-3.703790955721105!3d40.41685467936275!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xd422997800a3c81%3A0xc436dec1618c2269!2sPuerta%20del%20Sol%2C%20Madrid!5e0!3m2!1ses!2ses!4v1620120000000!5m2!1ses!2ses" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
</div>

<style>
    .contacto-pagina {
        padding: 5rem 0;
    }
    
    .titulo-pagina {
        text-align: center;
        margin-bottom: 3rem;
    }
    
    .contacto-contenido {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(32rem, 1fr));
        gap: 4rem;
        max-width: 120rem;
        margin: 0 auto;
    }
    
    .contacto-info,
    .contacto-formulario {
        padding: 3rem;
        border-radius: 0.5rem;
        box-shadow: 0 0 1.5rem rgba(0, 0, 0, 0.1);
    }
    
    .dark-mode .contacto-info,
    .dark-mode .contacto-formulario {
        background: var(--gris-oscuro);
        box-shadow: 0 0 1.5rem rgba(0, 0, 0, 0.4);
    }
    
    .contacto-info h2,
    .contacto-formulario h2 {
        margin-bottom: 2.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--primario);
    }
    
    .info-bloque {
        display: flex;
        align-items: flex-start;
        margin-bottom: 2.5rem;
    }
    
    .info-bloque i {
        font-size: 2.2rem;
        color: var(--primario);
        margin-right: 1.5rem;
        margin-top: 0.5rem;
    }
    
    .info-bloque h3 {
        margin: 0 0 0.5rem 0;
        font-size: 1.8rem;
    }
    
    .texto-small {
        font-size: 1.4rem;
        color: var(--gris);
    }
    
    .redes-sociales h3 {
        margin-bottom: 1.5rem;
        font-size: 1.8rem;
    }
    
    .redes-iconos {
        display: flex;
        gap: 1.5rem;
    }
    
    .redes-iconos a {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 4rem;
        height: 4rem;
        border-radius: 50%;
        background-color: var(--primario);
        color: white;
        font-size: 2rem;
        transition: all 0.3s ease;
    }
    
    .redes-iconos a:hover {
        background-color: var(--secundario);
        transform: translateY(-3px);
    }
    
    .contacto-formulario form {
        display: grid;
        gap: 2rem;
    }
    
    .campo {
        display: flex;
        flex-direction: column;
    }
    
    .campo label {
        margin-bottom: 0.8rem;
        font-weight: 600;
    }
    
    .campo input,
    .campo textarea {
        padding: 1.2rem;
        border: 1px solid var(--gris-claro);
        border-radius: 0.5rem;
        font-size: 1.6rem;
    }
    
    .dark-mode .campo input,
    .dark-mode .campo textarea {
        background-color: var(--gris-muy-oscuro);
        border-color: var(--gris-oscuro);
        color: white;
    }
    
    .campo textarea {
        resize: vertical;
    }
    
    .mapa-contacto {
        padding: 5rem 0;
        text-align: center;
    }
    
    .mapa-contacto h2 {
        margin-bottom: 2rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const formularioContacto = document.getElementById('formulario-contacto');
        const respuestaContacto = document.getElementById('respuesta-contacto');
        
        formularioContacto.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const datos = {
                nombre: formData.get('nombre'),
                email: formData.get('email'),
                asunto: formData.get('asunto'),
                mensaje: formData.get('mensaje')
            };
            
            // Simulación de envío (en un caso real, se enviaría a un controlador PHP)
            setTimeout(() => {
                // Simulamos una respuesta exitosa
                respuestaContacto.classList.add('alerta-exito');
                respuestaContacto.textContent = 'Mensaje enviado correctamente. Nos pondremos en contacto contigo pronto.';
                
                // Limpiar formulario
                formularioContacto.reset();
                
                // Ocultar mensaje después de 5 segundos
                setTimeout(() => {
                    respuestaContacto.textContent = '';
                    respuestaContacto.classList.remove('alerta-exito');
                }, 5000);
            }, 1000);
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?> 