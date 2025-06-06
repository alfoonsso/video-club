document.addEventListener('DOMContentLoaded', function() {
    // Comprobar si el usuario ya ha aceptado las cookies
    if (!getCookie('cookies-aceptadas')) {
        mostrarAvisoCookies();
    }
});

function mostrarAvisoCookies() {
    // Crear el elemento del aviso
    const avisoCookies = document.createElement('div');
    avisoCookies.className = 'aviso-cookies';
    avisoCookies.innerHTML = `
        <div class="aviso-cookies-contenido">
            <p>Utilizamos cookies propias y de terceros para mejorar tu experiencia. 
            Al continuar navegando aceptas su uso.</p>
            <div class="aviso-cookies-botones">
                <button id="aceptar-cookies" class="btn btn-primario">Aceptar</button>
                <a href="politica-cookies.php" class="btn btn-secundario">Más información</a>
            </div>
        </div>
    `;
    
    // Añadir al DOM
    document.body.appendChild(avisoCookies);
    
    // Mostrar con animación
    setTimeout(() => {
        avisoCookies.classList.add('mostrar');
    }, 100);
    
    // Evento para el botón de aceptar cookies
    document.getElementById('aceptar-cookies').addEventListener('click', function() {
        aceptarCookies();
    });
}

function aceptarCookies() {
    // Guardar la preferencia en una cookie
    setCookie('cookies-aceptadas', 'true', 365); // 365 es el número de días que la cookie estará activa
    
    // Ocultar el aviso
    const avisoCookies = document.querySelector('.aviso-cookies');
    if (avisoCookies) {
        avisoCookies.classList.remove('mostrar');
        setTimeout(() => {
            avisoCookies.remove();
        }, 300);
    }
}

function setCookie(nombre, valor, dias) {
    const fecha = new Date();
    fecha.setTime(fecha.getTime() + (dias * 24 * 60 * 60 * 1000));
    const expira = "expires=" + fecha.toUTCString();
    document.cookie = nombre + "=" + valor + ";" + expira + ";path=/";
}

function getCookie(nombre) {
    const nombreCookie = nombre + "=";
    const cookies = document.cookie.split(';');
    
    for (let i = 0; i < cookies.length; i++) {
        let cookie = cookies[i];
        while (cookie.charAt(0) === ' ') {
            cookie = cookie.substring(1);
        }
        if (cookie.indexOf(nombreCookie) === 0) {
            return cookie.substring(nombreCookie.length, cookie.length);
        }
    }
    
    return "";
}