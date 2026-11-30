// Funciones centralizadas para todas las paginas

// ----- CREAR AVATAR -----
// Inicial del nombre
function inicialDe(nombre) {
    const texto = String(nombre || '').trim();
    return texto === '' ? 'U' : Array.from(texto)[0].toUpperCase();
}

// Circulo con inicial o foto de perfil
function crearAvatar(url, nombre) {
    if (url) {
        const img = document.createElement('img');
        img.className = 'avatar';
        img.src = url;
        img.alt = 'Foto de ' + (nombre || 'usuario');
        img.dataset.nombre = nombre || '';
        return img;
    }
    const span = document.createElement('span');
    span.className = 'avatar avatar-inicial';
    span.textContent = inicialDe(nombre);
    return span;
}

// Cargar inicial sino encuentra la foto
(function () {
    const SELECTOR = 'img.avatar, .perfil-foto img, .notif-enlace-item img';

    function reemplazar(img) {
        if (!img.parentNode) return;

        const nombre = img.dataset.nombre || (img.alt || '').replace(/^Foto de\s*/i, '');
        const span = document.createElement('span');
        span.textContent = inicialDe(nombre);

        if (img.classList.contains('avatar')) {
            span.className = 'avatar avatar-inicial';
        } else if (img.closest('.notif-enlace-item')) {
            span.className = 'notif-inicial';
        }
        img.replaceWith(span);
    }

    // Capturar errores de imagen
    document.addEventListener('error', (e) => {
        if (e.target instanceof HTMLImageElement && e.target.matches(SELECTOR)) {
            reemplazar(e.target);
        }
    }, true);

    // Validar imagenes que fallan antes del script
    document.querySelectorAll(SELECTOR).forEach((img) => {
        if (img.complete && img.naturalWidth === 0) reemplazar(img);
    });
})();

// Minimizar sidebar
(function () {
    const boton = document.getElementById('sidebar-toggle');
    if (!boton) return;

    const raiz = document.documentElement;

    function pintar() {
        const minimizada = raiz.classList.contains('sidebar-min');
        const texto = minimizada ? 'Expandir barra lateral' : 'Minimizar barra lateral';
        boton.setAttribute('aria-expanded', String(!minimizada));
        boton.setAttribute('aria-label', texto);
        boton.title = texto;
    }

    boton.addEventListener('click', () => {
        const minimizada = raiz.classList.toggle('sidebar-min');
        try {
            localStorage.setItem('sidebar-minimizada', minimizada ? '1' : '0');
        } catch (e) {}
        pintar();
    });

    pintar();
})();

// Cierre de sesión
(function () {
    const botonSalir = document.getElementById('btn-cerrar-sesion');

    if (!botonSalir) return;

    botonSalir.addEventListener('click', async () => {
        try {
            await fetch(botonSalir.dataset.api + '/auth/logout', { method: 'POST' });
        } catch (e) {
            console.error('No se pudo cerrar la sesión:', e.message);
        }
        window.location.href = 'index.php?page=inicio';
    });
})();