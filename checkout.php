<?php
require_once 'includes/header.php';

// Verificar si el usuario está autenticado
if (!estaAutenticado()) {
    $_SESSION['mensaje'] = 'Debe iniciar sesión para finalizar la compra';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('login.php');
}

// Obtener el carrito del usuario
$conexion = conectarDB();
$usuario_id = $_SESSION['usuario_id'];

$query = "SELECT c.*, p.titulo, p.precio, p.imagen, p.stock 
          FROM carrito c 
          JOIN peliculas p ON c.pelicula_id = p.id 
          WHERE c.usuario_id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$resultado = $stmt->get_result();
$items_carrito = [];
$total = 0;

if ($resultado && $resultado->num_rows > 0) {
    while ($item = $resultado->fetch_assoc()) {
        $items_carrito[] = $item;
        $total += $item['precio'] * $item['cantidad'];
    }
} else {
    // Redirigir si no hay items en el carrito
    $_SESSION['mensaje'] = 'No hay productos en el carrito';
    $_SESSION['mensaje_tipo'] = 'error';
    redirigir('carrito.php');
}

// Obtener datos del usuario
$query = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

// Cerrar conexión
$conexion->close();
?>

<section class="checkout-pagina">
    <div class="contenedor">
        <h1 class="titulo-pagina">Finalizar Compra</h1>
        
        <div class="checkout-contenido">
            <div class="checkout-formulario">
                <h2>Datos de Envío</h2>
                
                <form id="checkout-form" class="formulario" style="margin-left: 0;">
                    <fieldset>
                        <legend>Información Personal</legend>
                        
                        <div class="campo">
                            <label for="nombre">Nombre Completo</label>
                            <input 
                                type="text" 
                                id="nombre" 
                                name="nombre" 
                                value="<?php echo htmlspecialchars($usuario['nombre']); ?>" 
                                readonly
                            >
                        </div>
                        
                        <div class="campo">
                            <label for="email">Email</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo htmlspecialchars($usuario['email']); ?>" 
                                readonly
                            >
                        </div>
                    </fieldset>
                    
                    <fieldset>
                        <legend>Dirección de Envío</legend>
                        
                        <div class="campo">
                            <label for="direccion">Dirección</label>
                            <input 
                                type="text" 
                                id="direccion" 
                                name="direccion" 
                                placeholder="Calle, número" 
                                required
                            >
                        </div>
                        
                        <div class="campo">
                            <label for="codigo_postal">Código Postal</label>
                            <input 
                                type="text" 
                                id="codigo_postal" 
                                name="codigo_postal" 
                                placeholder="Código Postal" 
                                required
                            >
                        </div>
                        
                        <div class="campo">
                            <label for="ciudad">Ciudad</label>
                            <input 
                                type="text" 
                                id="ciudad" 
                                name="ciudad" 
                                placeholder="Ciudad" 
                                required
                            >
                        </div>
                        
                        <div class="campo">
                            <label for="pais">País</label>
                            <input 
                                type="text" 
                                id="pais" 
                                name="pais" 
                                placeholder="País" 
                                required
                            >
                        </div>
                    </fieldset>
                </form>
            </div>
            
            <div class="checkout-resumen">
                <h2>Resumen del Pedido</h2>
                
                <div class="resumen-productos">
                    <?php foreach ($items_carrito as $item): ?>
                        <div class="resumen-producto">
                            <div class="resumen-producto-imagen">
                                <img src="assets/img/peliculas/<?php echo $item['imagen']; ?>" alt="<?php echo $item['titulo']; ?>">
                            </div>
                            
                            <div class="resumen-producto-info">
                                <h3><?php echo $item['titulo']; ?></h3>
                                <p>Cantidad: <?php echo $item['cantidad']; ?></p>
                                <p>Precio: <?php echo formatearPrecio($item['precio']); ?></p>
                                <p>Subtotal: <?php echo formatearPrecio($item['precio'] * $item['cantidad']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="resumen-total">
                    <div class="total-fila">
                        <span>Subtotal:</span>
                        <span class="subtotal-valor"><?php echo formatearPrecio($total); ?></span>
                    </div>
                    <div class="total-fila">
                        <span>Envío:</span>
                        <span class="envio-valor">Gratis</span>
                    </div>
                    <div class="total-fila total-final">
                        <span>Total:</span>
                        <span class="total-valor"><?php echo formatearPrecio($total); ?></span>
                    </div>
                </div>
                
                <!-- Método de Pago -->
                <div class="resumen-pago">
                    <h3>Método de Pago</h3>
                    
                    <div class="pago-stripe">
                        <div class="stripe-icon">
                            <i class="fab fa-stripe fa-3x"></i>
                        </div>
                        <p class="stripe-info">Pago seguro con Stripe</p>
                        
                        <div class="stripe-instrucciones">
                            <p>Ingresa los datos de tu tarjeta</p>
                            <div class="tarjetas-aceptadas">
                                <i class="fab fa-cc-visa"></i>
                                <i class="fab fa-cc-mastercard"></i>
                                <i class="fab fa-cc-amex"></i>
                                <i class="fab fa-cc-discover"></i>
                            </div>
                        </div>
                        
                        <!-- Contenedor para elementos de Stripe -->
                        <div id="card-element" class="stripe-element"></div>
                        
                        <!-- Usado para mostrar errores del formulario -->
                        <div id="card-errors" class="stripe-errors" role="alert"></div>
                        
                        <p style="font-weight: 50;"><i>4242 4242 4242 4242 Nº de prueba. Fecha y código cualesquiera.</i></p>

                        <div class="tarjeta-info">
                            <div class="tarjeta-seguridad">
                                <i class="fas fa-lock"></i> Tus datos están protegidos con encriptación SSL
                            </div>
                            <!-- Para pruebas, usa el número: 4242 4242 4242 4242 -->
                        </div>
                    </div>
                </div>
                
                <div class="resumen-acciones">
                    <button id="btn-procesar-pago" type="button" class="btn btn-primario">Realizar Pago</button>
                    <a href="carrito.php" class="btn btn-secundario">Volver al Carrito</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Incluir Stripe.js -->
<script src="https://js.stripe.com/v3/"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Configurar Stripe
        var stripe = Stripe('pk_test_51R6sgzG3TRP92FT5a5iDqiTONOjU4uu44GG0tQaiAlijercMZrgaZdLVDp3GXaegx2f93exq5fyY8r6PnFpz8mhW00EAalRUd8');
        var elements = stripe.elements();
        
        // Crear un elemento de tarjeta y montarlo en el DOM
        var card = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#32325d',
                    fontFamily: 'Arial, sans-serif',
                    '::placeholder': {
                        color: '#aab7c4'
                    }
                },
                invalid: {
                    color: '#fa755a',
                    iconColor: '#fa755a'
                }
            },
            hidePostalCode: true
        });
        
        card.mount('#card-element');
        
        // Manejar errores de validación en tiempo real
        card.addEventListener('change', function(event) {
            var displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });
        
        // Obtener referencias a los elementos del formulario
        const formDireccion = document.getElementById('checkout-form');
        const btnProcesarPago = document.getElementById('btn-procesar-pago');
        
        // Manejar el clic en el botón de pago
        btnProcesarPago.addEventListener('click', function(event) {
            event.preventDefault();
            
            // Validar el formulario de dirección primero
            const direccion = document.getElementById('direccion').value;
            const codigoPostal = document.getElementById('codigo_postal').value;
            const ciudad = document.getElementById('ciudad').value;
            const pais = document.getElementById('pais').value;
            
            if (!direccion || !codigoPostal || !ciudad || !pais) {
                alert('Por favor, complete todos los campos de dirección');
                return;
            }
            
            // Deshabilitar el botón para evitar múltiples envíos
            btnProcesarPago.disabled = true;
            btnProcesarPago.textContent = 'Procesando...';
            
            // Crear el token de tarjeta
            stripe.createToken(card).then(function(result) {
                if (result.error) {
                    // Informar al usuario si hay errores
                    const errorElement = document.getElementById('card-errors');
                    errorElement.textContent = result.error.message;
                    btnProcesarPago.disabled = false;
                    btnProcesarPago.textContent = 'Realizar Pago';
                } else {
                    // Enviar el token y los datos de envío al servidor
                    stripeTokenHandler(result.token);
                }
            });
        });
        
        // Enviar el token al servidor
        function stripeTokenHandler(token) {
            // Crear un form oculto
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'controllers/pagos.php?accion=procesar';
            
            // Añadir el token
            const hiddenInput = document.createElement('input');
            hiddenInput.setAttribute('type', 'hidden');
            hiddenInput.setAttribute('name', 'stripeToken');
            hiddenInput.setAttribute('value', token.id);
            form.appendChild(hiddenInput);
            
            // Añadir los datos de envío del formulario original
            const campos = ['direccion', 'codigo_postal', 'ciudad', 'pais'];
            campos.forEach(campo => {
                const input = document.createElement('input');
                input.setAttribute('type', 'hidden');
                input.setAttribute('name', campo);
                input.setAttribute('value', document.getElementById(campo).value);
                form.appendChild(input);
            });
            
            // Añadir el form al body y enviarlo
            document.body.appendChild(form);
            form.submit();
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>