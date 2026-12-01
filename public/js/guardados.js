const listaGuardados = document.getElementById('lista-guardados');

if (listaGuardados) {
    iniciarGuardados(listaGuardados);
}

function iniciarGuardados(contenedor) {
    const api = contenedor.dataset.api;
    const vacio = document.getElementById('guardados-vacio');
    const error = document.getElementById('guardados-error');
    const ICONO_CLIP = '<svg class="icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>';
    const ICONO_GUARDAR = '<svg class="icono" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>';

    function crear(etiqueta, clase, texto) {
        const elemento = document.createElement(etiqueta);

        if (clase) elemento.className = clase;
        if (texto !== undefined && texto !== null) {
            elemento.textContent = texto;
        }

        return elemento;
    }

    function crearTarjeta(publicacion) {
        const articulo = crear('article', 'publicacion');
        articulo.dataset.id = publicacion.id_publicacion;

        const cabecera = crear('header', 'publicacion-autor');

        cabecera.appendChild(crearAvatar(publicacion.url_foto, publicacion.autor));

        const info = crear('div', 'publicacion-info');

        info.appendChild(
            crear('strong', '', publicacion.autor || 'Usuario')
        );

        info.appendChild(
            crear('small', '', publicacion.nivel || '')
        );

        cabecera.appendChild(info);

        if (publicacion.materia) {
            cabecera.appendChild(
                crear('span', 'publicacion-materia', publicacion.materia)
            );
        }

        articulo.appendChild(cabecera);

        const urlDetalle = 'index.php?page=publicacion&id=' + encodeURIComponent(publicacion.id_publicacion) + '&volver=guardados';

        if (publicacion.titulo) {
            const titulo = crear('p', 'publicacion-titulo');
            const enlaceTitulo = crear('a', 'publicacion-enlace', publicacion.titulo);
            enlaceTitulo.href = urlDetalle;
            titulo.appendChild(enlaceTitulo);
            articulo.appendChild(titulo);
        }

        articulo.appendChild(
            crear('p', '', publicacion.mensaje)
        );

        // Indicador de archivos adjuntos
        const totalArchivos = [publicacion.archivo_1, publicacion.archivo_2, publicacion.archivo_3].filter(Boolean).length;
        if (totalArchivos > 0) {
            const adjuntos = crear('a', 'publicacion-adjuntos-indicador');
            adjuntos.href = urlDetalle;
            adjuntos.innerHTML = ICONO_CLIP; // constante propia, sin datos del servidor
            adjuntos.appendChild(crear('span', '', totalArchivos === 1 ? '1 archivo adjunto' : totalArchivos + ' archivos adjuntos'));
            articulo.appendChild(adjuntos);
        }

        const acciones = crear('footer', 'publicacion-acciones');

        const total = Number(publicacion.total_comentarios) || 0;
        const contador = crear('a', 'publicacion-comentarios', total === 1 ? '1 comentario' : total + ' comentarios');
        contador.href = urlDetalle;

        const responder = crear('button', 'btn-responder', 'Responder');
        responder.type = 'button';
        responder.addEventListener('click', () => {
            window.location.href = urlDetalle;
        });

        const quitar = crear('button', 'btn-guardar guardada');
        quitar.type = 'button';
        quitar.title = 'Quitar de guardados';
        quitar.setAttribute('aria-label', 'Quitar de guardados');
        quitar.setAttribute('aria-pressed', 'true');
        quitar.innerHTML = ICONO_GUARDAR;
        quitar.addEventListener('click', () => {
            quitarGuardado(publicacion.id_publicacion, articulo, quitar);
        });

        acciones.appendChild(contador);
        acciones.appendChild(responder);
        acciones.appendChild(quitar);
        articulo.appendChild(acciones);

        return articulo;
    }

    async function quitarGuardado(idPublicacion, tarjeta, boton) {
        boton.disabled = true;

        try {
            const respuesta = await fetch(
                `${api}/publicaciones/${idPublicacion}/guardar`,
                { method: 'DELETE' }
            );

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.success) {
                throw new Error(datos.mensaje || 'No se pudo quitar la publicación');
            }

            tarjeta.remove();

            if (!contenedor.querySelector('.publicacion')) {
                vacio.hidden = false;
            }

        } catch (e) {
            alert(e.message);
            boton.disabled = false;
        }
    }

    async function cargarGuardados() {
        error.hidden = true;
        vacio.hidden = true;

        contenedor.querySelectorAll('.publicacion').forEach(p => p.remove());

        try {
            const respuesta = await fetch(`${api}/publicaciones/guardadas`);

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.success) {
                throw new Error(datos.mensaje || 'No se pudieron cargar las publicaciones');
            }

            if (!Array.isArray(datos.publicaciones) || datos.publicaciones.length === 0) {
                vacio.hidden = false;
                return;
            }

            datos.publicaciones.forEach(publicacion => {
                contenedor.appendChild(crearTarjeta(publicacion));
            });

        } catch (e) {
            error.querySelector('p').textContent = e.message;
            error.hidden = false;
        }
    }

    error.querySelector('button').addEventListener('click', cargarGuardados);

    cargarGuardados();
}