(function () {
    const raiz = document.getElementById('mi-actividad');
    if (!raiz) return;

    const api = raiz.dataset.api;
    const LIMITE = 15;
    const URL_LOGIN = 'index.php?page=login&volver=mi-actividad';

    const ICONO_CLIP = '<svg class="icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>';

    // Crea un elemento con texto seguro
    function crear(etiqueta, clase, texto) {
        const nodo = document.createElement(etiqueta);
        if (clase) nodo.className = clase;
        if (texto !== undefined && texto !== null) nodo.textContent = texto;
        return nodo;
    }

    // Petición a la API: siempre devuelve { ok, status, datos }
    async function pedir(url) {
        let respuesta;
        try {
            respuesta = await fetch(url);
        } catch (e) {
            return { ok: false, status: 0, datos: { mensaje: 'No se pudo conectar con el servidor' } };
        }
        try {
            const datos = await respuesta.json();
            return { ok: respuesta.ok && datos.success === true, status: respuesta.status, datos };
        } catch (e) {
            return { ok: false, status: respuesta.status, datos: { mensaje: 'Respuesta inválida del servidor' } };
        }
    }

    function formatearFecha(texto) {
        if (!texto) return '';
        const fecha = new Date(String(texto).replace(' ', 'T'));
        if (isNaN(fecha.getTime())) return texto;
        return fecha.toLocaleString('es', { dateStyle: 'medium', timeStyle: 'short' });
    }

    function urlDetalle(idPublicacion) {
        return 'index.php?page=publicacion&id=' + encodeURIComponent(idPublicacion) + '&volver=mi-actividad';
    }

    // ---------- Tarjeta de publicación ----------

    function crearTarjetaPublicacion(p) {
        const articulo = crear('article', 'publicacion');
        articulo.dataset.id = p.id_publicacion;
        const url = urlDetalle(p.id_publicacion);

        const cabecera = crear('header', 'publicacion-autor');
        cabecera.appendChild(crearAvatar(p.url_foto, p.autor));

        const info = crear('div', 'publicacion-info');
        info.appendChild(crear('strong', '', p.autor || 'Usuario'));
        info.appendChild(crear('small', '', p.nivel || ''));
        cabecera.appendChild(info);

        if (p.materia) {
            cabecera.appendChild(crear('span', 'publicacion-materia', p.materia));
        }
        articulo.appendChild(cabecera);

        const titulo = crear('p', 'publicacion-titulo');
        const enlaceTitulo = crear('a', 'publicacion-enlace', p.titulo);
        enlaceTitulo.href = url;
        titulo.appendChild(enlaceTitulo);
        articulo.appendChild(titulo);
        articulo.appendChild(crear('p', '', p.mensaje));

        // Indicador de archivos adjuntos
        const totalArchivos = [p.archivo_1, p.archivo_2, p.archivo_3].filter(Boolean).length;
        if (totalArchivos > 0) {
            const adjuntos = crear('a', 'publicacion-adjuntos-indicador');
            adjuntos.href = url;
            adjuntos.innerHTML = ICONO_CLIP; // constante propia, sin datos del servidor
            adjuntos.appendChild(crear('span', '', totalArchivos === 1 ? '1 archivo adjunto' : totalArchivos + ' archivos adjuntos'));
            articulo.appendChild(adjuntos);
        }

        const acciones = crear('footer', 'publicacion-acciones');

        const total = Number(p.total_comentarios) || 0;
        const contador = crear('a', 'publicacion-comentarios', total === 1 ? '1 comentario' : total + ' comentarios');
        contador.href = url;
        acciones.appendChild(contador);

        const resuelta = p.estado === 'RESUELTA';
        acciones.appendChild(crear(
            'span',
            'publicacion-estado' + (resuelta ? ' resuelta' : ''),
            resuelta ? 'Resuelta' : 'Sin resolver'
        ));

        articulo.appendChild(acciones);
        return articulo;
    }

    // ---------- Tarjeta de comentario ----------

    function crearTarjetaComentario(c) {
        const articulo = crear('article', 'publicacion comentario-actividad');
        articulo.dataset.id = c.id_comentario;
        const url = urlDetalle(c.id_publicacion);

        // Publicación donde se comentó: título con enlace, autor y materia
        const contexto = crear('header', 'actividad-contexto');
        const infoContexto = crear('div', 'actividad-contexto-info');
        infoContexto.appendChild(crear('small', '', 'Comentaste en la publicación de ' + (c.autor_publicacion || 'Usuario')));

        const enlace = crear('a', 'publicacion-enlace actividad-contexto-titulo', c.titulo_publicacion);
        enlace.href = url;
        infoContexto.appendChild(enlace);
        contexto.appendChild(infoContexto);

        if (c.materia) {
            contexto.appendChild(crear('span', 'publicacion-materia', c.materia));
        }
        articulo.appendChild(contexto);

        // El comentario
        const cuerpo = crear('div', 'actividad-comentario');

        if (c.id_comentario_padre != null) {
            cuerpo.appendChild(crear('p', 'actividad-respuesta-a', '↪ En respuesta a ' + (c.respuesta_a || 'un comentario')));
        }
        if (c.titulo) {
            cuerpo.appendChild(crear('p', 'actividad-comentario-titulo', c.titulo));
        }
        cuerpo.appendChild(crear('p', '', c.mensaje));
        cuerpo.appendChild(crear('small', 'actividad-fecha', formatearFecha(c.fecha)));
        articulo.appendChild(cuerpo);

        const acciones = crear('footer', 'publicacion-acciones');
        const ver = crear('a', 'enlace-detalle', 'Ver publicación');
        ver.href = url;
        acciones.appendChild(ver);
        articulo.appendChild(acciones);

        return articulo;
    }

    // ---------- Lista con scroll infinito (una por pestaña) ----------

    function crearLista(config) {
        const contenedor = document.getElementById(config.contenedor);
        const vacio = document.getElementById(config.vacio);
        const error = document.getElementById(config.error);
        const centinela = document.getElementById(config.centinela);

        let cursor = null;
        let hayMas = true;
        let cargando = false;
        let iniciada = false;

        const observador = new IntersectionObserver(entradas => {
            if (entradas[0].isIntersecting) cargarMas();
        }, { rootMargin: '200px' });

        async function cargarMas() {
            if (cargando || !hayMas) return;
            cargando = true;
            error.hidden = true;

            const params = new URLSearchParams({ limite: LIMITE });
            if (cursor !== null) params.set('antes_de', cursor);

            const r = await pedir(`${api}/publicaciones/${config.ruta}?${params}`);
            cargando = false;

            // Sesión vencida: volver a iniciar sesión
            if (r.status === 401) {
                window.location.href = URL_LOGIN;
                return;
            }

            if (!r.ok) {
                error.querySelector('p').textContent = r.datos.mensaje || 'Ocurrió un error inesperado';
                error.hidden = false;
                return;
            }

            (r.datos[config.clave] || []).forEach(item => {
                contenedor.insertBefore(config.tarjeta(item), centinela);
            });

            hayMas = r.datos.hay_mas === true;
            cursor = r.datos.siguiente_cursor ?? cursor;
            vacio.hidden = contenedor.querySelector('.publicacion') !== null;

            // Revisar si hay mas para paginar
            if (hayMas) {
                observador.unobserve(centinela);
                observador.observe(centinela);
            }
        }

        error.querySelector('button').addEventListener('click', cargarMas);

        function iniciar() {
            if (iniciada) return;
            iniciada = true;
            cargarMas();
            observador.observe(centinela);
        }

        return { iniciar };
    }

    const listas = {
        publicaciones: crearLista({
            ruta: 'me',
            clave: 'publicaciones',
            tarjeta: crearTarjetaPublicacion,
            contenedor: 'lista-publicaciones',
            vacio: 'publicaciones-vacio',
            error: 'publicaciones-error',
            centinela: 'publicaciones-centinela'
        }),
        comentarios: crearLista({
            ruta: 'mis-comentarios',
            clave: 'comentarios',
            tarjeta: crearTarjetaComentario,
            contenedor: 'lista-comentarios',
            vacio: 'comentarios-vacio',
            error: 'comentarios-error',
            centinela: 'comentarios-centinela'
        })
    };

    // ---------- Pestañas ----------

    const pestanas = document.getElementById('actividad-pestanas');

    pestanas.addEventListener('click', evento => {
        const boton = evento.target.closest('button[data-pestana]');
        if (!boton) return;

        const nombre = boton.dataset.pestana;

        pestanas.querySelectorAll('button[data-pestana]').forEach(b => {
            const activa = b === boton;
            b.classList.toggle('active', activa);
            b.setAttribute('aria-selected', String(activa));
        });

        Object.keys(listas).forEach(clave => {
            document.getElementById('panel-' + clave).hidden = clave !== nombre;
        });

        listas[nombre].iniciar();
    });

    // Pestaña inicial
    listas.publicaciones.iniciar();
})();