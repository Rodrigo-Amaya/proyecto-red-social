// Detalle de publicación: carga la publicación y su hilo de comentarios.
(function () {
    const detalle = document.getElementById('detalle');
    if (!detalle) return;

    const api = detalle.dataset.api;
    const idPublicacion = detalle.dataset.id;
    const haySesion = detalle.dataset.sesion === '1';
    const idUsuario = Number(detalle.dataset.usuario);
    const urlLogin = detalle.dataset.login;

    const cargando = document.getElementById('detalle-cargando');
    const error = document.getElementById('detalle-error');
    const articulo = document.getElementById('detalle-publicacion');
    const seccion = document.getElementById('comentarios');
    const titulo = document.getElementById('comentarios-titulo');
    const formPrincipal = document.getElementById('comentario-form');
    const errorForm = document.getElementById('comentario-form-error');
    const vacio = document.getElementById('comentarios-vacio');
    const lista = document.getElementById('comentarios-lista');

    const urlComentarios = `${api}/publicaciones/${idPublicacion}/comentario`;

    // Formulario inline abierto (responder o editar): solo uno a la vez
    let cierreActual = null;

    // Hilo de respuestas que se muestran
    const LOTE = 3;
    const visiblesPorHilo = new Map();

    // Comentario más útil de la publicación
    let idUtil = null;
    let puedeDecidir = false;

    // Crea un elemento con texto seguro
    function crear(etiqueta, clase, texto) {
        const nodo = document.createElement(etiqueta);
        if (clase) nodo.className = clase;
        if (texto !== undefined && texto !== null) nodo.textContent = texto;
        return nodo;
    }

    // Petición a la API: siempre devuelve { ok, status, datos }
    async function pedir(url, opciones) {
        let respuesta;
        try {
            respuesta = await fetch(url, opciones);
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

    function mensajeDe(resultado) {
        if (resultado.status === 401) return 'Tu sesión expiró. Inicia sesión de nuevo.';
        return resultado.datos.mensaje || 'Ocurrió un error inesperado';
    }

    function formatearFecha(texto) {
        if (!texto) return '';
        const fecha = new Date(texto.replace(' ', 'T'));
        if (isNaN(fecha.getTime())) return texto;
        return fecha.toLocaleString('es', { dateStyle: 'medium', timeStyle: 'short' });
    }

    // ---------- Estados de la página ----------

    function mostrarError(mensaje) {
        cargando.hidden = true;
        articulo.hidden = true;
        seccion.hidden = true;
        error.querySelector('p').textContent = mensaje;
        error.hidden = false;
    }

    // ---------- Publicación ----------

    function mostrarPublicacion(p) {
        articulo.replaceChildren();

        idUtil = p.id_comentario_util ? Number(p.id_comentario_util) : null;
        puedeDecidir = p.puede_cambiar_estado === true;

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
        articulo.appendChild(crear('h1', 'publicacion-titulo', p.titulo));
        articulo.appendChild(crear('p', 'publicacion-texto', p.mensaje));

        // Lista de archivos adjuntos
        const adjuntos = [1, 2, 3]
            .map(n => ({ url: p['archivo_' + n], nombre: p['archivo_' + n + '_nombre'] }))
            .filter(a => a.url);
        if (adjuntos.length > 0) {
            const caja = crear('div', 'publicacion-adjuntos');
            caja.appendChild(crear('p', 'publicacion-adjuntos-titulo', 'Archivos adjuntos'));

            const ul = crear('ul', 'publicacion-adjuntos-lista');
            adjuntos.forEach((a, i) => {
                const tecnico = !a.nombre || a.nombre.startsWith('documento_');
                const previsualizable = /\.(pdf|jpe?g|png|webp)$/i.test(a.url);
                const li = crear('li', 'publicacion-adjunto');

                const enlace = crear('a', 'publicacion-adjunto-nombre', tecnico ? 'Archivo adjunto ' + (i + 1) : a.nombre);
                enlace.href = a.url;

                if (previsualizable) {
                    // PDF e imágenes: se ven en una pestaña nueva
                    enlace.target = '_blank';
                    enlace.rel = 'noopener';
                } else if (!tecnico) {
                    // Word, Excel, PowerPoint: se descargan con su nombre original
                    enlace.download = a.nombre;
                }
                li.appendChild(enlace);

                // Descarga con nombre original para lo que se puede previsualizar
                if (previsualizable && !tecnico) {
                    const descargar = crear('a', 'publicacion-adjunto-descargar', 'Descargar');
                    descargar.href = a.url;
                    descargar.download = a.nombre;
                    li.appendChild(descargar);
                }

                ul.appendChild(li);
            });
            caja.appendChild(ul);
            articulo.appendChild(caja);
        }

        articulo.appendChild(crear('small', 'publicacion-fecha', formatearFecha(p.fecha)));
        document.title = p.titulo;

        // Editar y eliminar: la API decide quién ve cada botón
        const resuelta = p.estado === 'RESUELTA';
        {
            const acciones = crear('div', 'publicacion-detalle-acciones');

            if (p.puede_cambiar_estado) {
                const estado = crear('button', 'btn-secundario',
                    resuelta ? 'Reabrir' : 'Marcar como resuelta');
                estado.type = 'button';
                estado.addEventListener('click', () => cambiarEstado(p, estado));
                acciones.appendChild(estado);
            }

            if (p.puede_editar) {
                const editar = crear('button', 'btn-secundario', 'Editar');
                editar.type = 'button';
                editar.addEventListener('click', () => abrirEdicion(p, editar));
                acciones.appendChild(editar);
            }

            if (p.puede_eliminar) {
                const eliminar = crear('button', 'btn-secundario btn-eliminar', 'Eliminar');
                eliminar.type = 'button';
                eliminar.addEventListener('click', () => eliminarPublicacion(eliminar));
                acciones.appendChild(eliminar);
            }

            acciones.appendChild(crear(
                'span',
                'publicacion-estado' + (resuelta ? ' resuelta' : ''),
                resuelta ? 'Resuelta' : 'Sin resolver'
            ));

            articulo.appendChild(acciones);
        }
    }

    async function cambiarEstado(p, boton) {
        boton.disabled = true;
        const nuevo = p.estado === 'RESUELTA' ? 'SINRESOLVER' : 'RESUELTA';

        const resultado = await pedir(`${api}/publicaciones/${idPublicacion}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ estado: nuevo })
        });

        if (!resultado.ok) {
            window.alert(mensajeDe(resultado));
            boton.disabled = false;
            return;
        }

        const rNueva = await pedir(`${api}/publicaciones/${idPublicacion}`);
        if (rNueva.ok) {
            mostrarPublicacion(rNueva.datos.publicacion);
            await recargarComentarios(); // quita la copia destacada y la insignia al reabrir
        } else {
            window.location.reload();
        }
    }

    // ---------- Editar y eliminar la publicación ----------

    async function eliminarPublicacion(boton) {
        if (!window.confirm('¿Eliminar esta publicación?')) return;

        boton.disabled = true;
        const resultado = await pedir(`${api}/publicaciones/${idPublicacion}`, { method: 'DELETE' });

        if (!resultado.ok) {
            window.alert(mensajeDe(resultado));
            boton.disabled = false;
            return;
        }
        window.location.href = 'index.php?page=inicio';
    }

    async function abrirEdicion(p, botonEditar) {
        botonEditar.disabled = true;
        const rMaterias = await pedir(`${api}/materias`);
        botonEditar.disabled = false;

        if (!rMaterias.ok) {
            window.alert(mensajeDe(rMaterias));
            return;
        }

        const MAX_BYTES = 10 * 1024 * 1024;

        const form = crear('form', 'publicacion-edicion');
        form.noValidate = true;

        const inputTitulo = crear('input');
        inputTitulo.type = 'text';
        inputTitulo.maxLength = 200;
        inputTitulo.placeholder = 'Título';
        inputTitulo.value = p.titulo || '';
        form.appendChild(inputTitulo);

        const selector = crear('select');
        rMaterias.datos.materias.forEach(m => {
            const opcion = crear('option', '', m.nombre);
            opcion.value = m.id_materia;
            selector.appendChild(opcion);
        });
        selector.value = String(p.id_materia);
        form.appendChild(selector);

        const area = crear('textarea');
        area.maxLength = 5000;
        area.placeholder = 'Mensaje';
        area.value = p.mensaje || '';
        form.appendChild(area);

        // Tres espacios de adjuntos (posiciones 1, 2 y 3, como en la API)
        const slots = [1, 2, 3].map(n => ({
            existente: p['archivo_' + n]
                ? { nombre: p['archivo_' + n + '_nombre'] }
                : null,
            eliminar: false,
            nuevo: null
        }));

        form.appendChild(crear('p', 'publicacion-adjuntos-titulo', 'Archivos adjuntos'));

        const lista = crear('ul', 'edicion-adjuntos');
        form.appendChild(lista);

        const inputArchivo = crear('input');
        inputArchivo.type = 'file';
        inputArchivo.hidden = true;
        inputArchivo.accept = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp';
        form.appendChild(inputArchivo);

        const mensajeError = crear('p', 'comentario-form-error');
        mensajeError.hidden = true;
        form.appendChild(mensajeError);

        let slotElegido = null;

        inputArchivo.addEventListener('change', () => {
            const archivo = inputArchivo.files[0];
            inputArchivo.value = '';
            if (!archivo || slotElegido === null) return;

            // Solo ayuda: el servidor vuelve a validar tamaño y tipo
            if (archivo.size > MAX_BYTES) {
                mensajeError.textContent = '"' + archivo.name + '" supera los 10 MB.';
                mensajeError.hidden = false;
                return;
            }
            mensajeError.hidden = true;
            slots[slotElegido].nuevo = archivo;
            slots[slotElegido].eliminar = false;
            pintarSlots();
        });

        function pintarSlots() {
            lista.replaceChildren();

            slots.forEach((s, i) => {
                const item = crear('li', 'edicion-adjunto');

                let texto = 'Sin archivo';
                if (s.nuevo) {
                    texto = s.nuevo.name + ' (nuevo)';
                } else if (s.existente && s.eliminar) {
                    texto = 'Se quitará al guardar';
                } else if (s.existente) {
                    const tecnico = !s.existente.nombre || s.existente.nombre.startsWith('documento_');
                    texto = tecnico ? 'Archivo adjunto ' + (i + 1) : s.existente.nombre;
                }
                item.appendChild(crear('span', 'edicion-adjunto-nombre', texto));

                const botones = crear('div', 'edicion-adjunto-botones');

                const elegir = crear('button', 'btn-secundario',
                    (s.existente && !s.eliminar) || s.nuevo ? 'Reemplazar' : 'Elegir archivo');
                elegir.type = 'button';
                elegir.addEventListener('click', () => {
                    slotElegido = i;
                    inputArchivo.click();
                });
                botones.appendChild(elegir);

                if (s.nuevo) {
                    const quitarNuevo = crear('button', 'btn-secundario', 'Quitar nuevo');
                    quitarNuevo.type = 'button';
                    quitarNuevo.addEventListener('click', () => { s.nuevo = null; pintarSlots(); });
                    botones.appendChild(quitarNuevo);
                } else if (s.existente && !s.eliminar) {
                    const quitar = crear('button', 'btn-secundario', 'Quitar');
                    quitar.type = 'button';
                    quitar.addEventListener('click', () => { s.eliminar = true; pintarSlots(); });
                    botones.appendChild(quitar);
                } else if (s.existente && s.eliminar) {
                    const deshacer = crear('button', 'btn-secundario', 'Deshacer');
                    deshacer.type = 'button';
                    deshacer.addEventListener('click', () => { s.eliminar = false; pintarSlots(); });
                    botones.appendChild(deshacer);
                }

                item.appendChild(botones);
                lista.appendChild(item);
            });
        }

        const botonesForm = crear('div', 'comentario-form-botones');
        const guardar = crear('button', '', 'Guardar cambios');
        guardar.type = 'submit';
        const cancelar = crear('button', 'btn-secundario', 'Cancelar');
        cancelar.type = 'button';
        cancelar.addEventListener('click', () => mostrarPublicacion(p));
        botonesForm.appendChild(guardar);
        botonesForm.appendChild(cancelar);
        form.appendChild(botonesForm);

        form.addEventListener('submit', async evento => {
            evento.preventDefault();

            const titulo = inputTitulo.value.trim();
            const mensaje = area.value.trim();

            if (titulo === '' || mensaje === '') {
                mensajeError.textContent = 'El título y el mensaje son obligatorios';
                mensajeError.hidden = false;
                return;
            }

            const cuerpo = new FormData();
            cuerpo.append('titulo', titulo);
            cuerpo.append('id_materia', selector.value);
            cuerpo.append('mensaje', mensaje);
            slots.forEach((s, i) => {
                if (s.nuevo) {
                    cuerpo.append('archivo_' + (i + 1), s.nuevo);
                } else if (s.existente && s.eliminar) {
                    cuerpo.append('eliminar_' + (i + 1), '1');
                }
            });

            guardar.disabled = true;
            guardar.textContent = 'Guardando...';
            mensajeError.hidden = true;

            // PHP no lee multipart en un PUT real: se envía como POST con ?_method=PUT
            const resultado = await pedir(`${api}/publicaciones/${idPublicacion}?_method=PUT`, {
                method: 'POST',
                body: cuerpo
            });

            if (!resultado.ok) {
                mensajeError.textContent = mensajeDe(resultado);
                mensajeError.hidden = false;
                guardar.disabled = false;
                guardar.textContent = 'Guardar cambios';
                return;
            }

            const rNueva = await pedir(`${api}/publicaciones/${idPublicacion}`);
            if (rNueva.ok) {
                mostrarPublicacion(rNueva.datos.publicacion);
            } else {
                window.location.reload();
            }
        });

        pintarSlots();
        articulo.replaceChildren(form);
        inputTitulo.focus();
    }

    // ---------- Formularios (principal, responder y editar) ----------

    function crearFormulario(opc) {
        const form = crear('form', 'comentario-form comentario-form-inline');
        form.noValidate = true;

        let inputTitulo = null;
        if (opc.conTitulo) {
            inputTitulo = crear('input');
            inputTitulo.type = 'text';
            inputTitulo.maxLength = 150;
            inputTitulo.placeholder = 'Título (opcional)';
            inputTitulo.value = opc.titulo || '';
            form.appendChild(inputTitulo);
        }

        const area = crear('textarea');
        area.maxLength = 5000;
        area.required = true;
        area.placeholder = opc.placeholder;
        area.value = opc.mensaje || '';
        form.appendChild(area);

        const mensajeError = crear('p', 'comentario-form-error');
        mensajeError.hidden = true;
        form.appendChild(mensajeError);

        const botones = crear('div', 'comentario-form-botones');
        const enviar = crear('button', '', opc.textoBoton);
        enviar.type = 'submit';
        const cancelar = crear('button', 'btn-secundario', 'Cancelar');
        cancelar.type = 'button';
        cancelar.addEventListener('click', opc.alCancelar);
        botones.appendChild(enviar);
        botones.appendChild(cancelar);
        form.appendChild(botones);

        form.addEventListener('submit', async evento => {
            evento.preventDefault();
            const mensaje = area.value.trim();

            if (mensaje === '') {
                mensajeError.textContent = 'El mensaje es obligatorio';
                mensajeError.hidden = false;
                return;
            }

            enviar.disabled = true;
            mensajeError.hidden = true;

            const resultado = await opc.alEnviar({
                titulo: inputTitulo ? inputTitulo.value.trim() : '',
                mensaje
            });

            // Si salió bien, el hilo se recarga y este formulario desaparece solo
            if (!resultado.ok) {
                mensajeError.textContent = resultado.mensaje;
                mensajeError.hidden = false;
                enviar.disabled = false;
            }
        });

        return form;
    }

    // ---------- Acciones contra la API ----------

    async function enviarComentario(datos, idPadre, idRaiz = null) {
        const cuerpo = new FormData();
        cuerpo.append('titulo', datos.titulo);
        cuerpo.append('mensaje', datos.mensaje);
        if (idPadre !== null) cuerpo.append('id_comentario_padre', idPadre);

        const resultado = await pedir(urlComentarios, { method: 'POST', body: cuerpo });
        if (!resultado.ok) return { ok: false, mensaje: mensajeDe(resultado) };

        // Nueva respuesta visible
        if (idRaiz !== null) visiblesPorHilo.set(idRaiz, Number.MAX_SAFE_INTEGER);

        await recargarComentarios();
        return { ok: true };
    }

    async function guardarEdicion(comentario, datos) {
        const resultado = await pedir(`${urlComentarios}/${comentario.id_comentario}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ titulo: datos.titulo, mensaje: datos.mensaje })
        });
        if (!resultado.ok) return { ok: false, mensaje: mensajeDe(resultado) };

        await recargarComentarios();
        return { ok: true };
    }

    async function eliminarComentario(comentario, boton) {
        if (!window.confirm('¿Eliminar este comentario?')) return;

        boton.disabled = true;
        const resultado = await pedir(`${urlComentarios}/${comentario.id_comentario}`, { method: 'DELETE' });

        if (!resultado.ok) {
            window.alert(mensajeDe(resultado));
            boton.disabled = false;
            return;
        }
        await recargarComentarios();
    }

    // ---------- Hilo de comentarios ----------

    function contar(nodos) {
        return nodos.reduce((total, n) => total + (n.eliminado ? 0 : 1) + contar(n.respuestas || []), 0);
    }

    async function recargarPublicacion() {
        const r = await pedir(`${api}/publicaciones/${idPublicacion}`);
        if (r.ok) mostrarPublicacion(r.datos.publicacion);
    }

    async function alternarUtil(c, boton) {
        boton.disabled = true;
        const resultado = await pedir(`${urlComentarios}/${c.id_comentario}/util`, {
            method: c.id_comentario === idUtil ? 'DELETE' : 'PUT'
        });

        if (!resultado.ok) {
            window.alert(mensajeDe(resultado));
            boton.disabled = false;
            return;
        }

        await recargarPublicacion();
        await recargarComentarios();
    }

    function buscarNodo(nodos, id) {
        for (const n of nodos) {
            if (n.id_comentario === id) return n;
            const hijo = buscarNodo(n.respuestas || [], id);
            if (hijo) return hijo;
        }
        return null;
    }

    function crearDestacado(c) {
        const caja = crear('section', 'comentario-util-destacado');
        caja.appendChild(crear('p', 'comentario-util-etiqueta', 'Mejor comentario'));

        const autor = crear('header', 'comentario-autor');
        autor.appendChild(crearAvatar(c.url_foto, c.autor));
        const info = crear('div', 'comentario-info');
        info.appendChild(crear('strong', '', c.autor || 'Usuario'));
        info.appendChild(crear('small', '', [c.nivel, formatearFecha(c.fecha)].filter(Boolean).join(' · ')));
        autor.appendChild(info);
        caja.appendChild(autor);

        if (c.titulo) caja.appendChild(crear('p', 'comentario-titulo', c.titulo));
        caja.appendChild(crear('p', 'comentario-texto', c.mensaje));
        return caja;
    }

    const ICONO_LIKE = '<svg class="icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>';

    function crearBotonLike(c) {
        const boton = crear('button', 'btn-like');
        boton.type = 'button';

        let activo = c.usuario_dio_like === true;
        let total = Number(c.total_likes) || 0;

        function pintar() {
            boton.classList.toggle('activo', activo);
            boton.setAttribute('aria-pressed', String(activo));
            const texto = activo ? 'Quitar me gusta' : 'Me gusta';
            boton.title = texto;
            boton.setAttribute('aria-label', texto);
            boton.innerHTML = ICONO_LIKE;
            boton.querySelector('svg').setAttribute('fill', activo ? 'currentColor' : 'none');
            boton.appendChild(crear('span', 'btn-like-total', String(total)));
        }

        boton.addEventListener('click', async () => {
            if (!haySesion) {
                window.location.href = urlLogin;
                return;
            }
            boton.disabled = true;
            const resultado = await pedir(`${urlComentarios}/${c.id_comentario}/like`, {
                method: activo ? 'DELETE' : 'POST'
            });

            if (resultado.ok) {
                activo = !activo;
                total = Number(resultado.datos.total_likes) || 0;
            } else if (resultado.status === 409) {
                activo = true;
            } else {
                window.alert(mensajeDe(resultado));
            }
            pintar();
            boton.disabled = false;
        });

        pintar();
        return boton;
    }

    function crearComentario(c, etiquetaPadre, idRaiz) {
        const nodo = crear('article', 'comentario');
        nodo.dataset.id = c.id_comentario;

        const caja = crear('div', 'comentario-caja');

        if (c.eliminado) {
            nodo.classList.add('comentario-eliminado');
            caja.appendChild(crear('p', 'comentario-texto', c.mensaje));
            caja.appendChild(crear('small', 'comentario-fecha', formatearFecha(c.fecha)));
        } else {
            const cabecera = crear('header', 'comentario-autor');
            cabecera.appendChild(crearAvatar(c.url_foto, c.autor));

            const info = crear('div', 'comentario-info');
            info.appendChild(crear('strong', '', c.autor || 'Usuario'));
            info.appendChild(crear('small', '', [c.nivel, formatearFecha(c.fecha)].filter(Boolean).join(' · ')));
            cabecera.appendChild(info);
            if (c.id_comentario === idUtil) {
                cabecera.appendChild(crear('span', 'insignia-util', 'Más útil'));
            }
            caja.appendChild(cabecera);

            if (etiquetaPadre) {
                caja.appendChild(crear('p', 'comentario-en-respuesta', '↪ ' + etiquetaPadre));
            }

            const contenido = crear('div', 'comentario-contenido');
            if (c.titulo) contenido.appendChild(crear('p', 'comentario-titulo', c.titulo));
            contenido.appendChild(crear('p', 'comentario-texto', c.mensaje));
            caja.appendChild(contenido);

            const acciones = crear('footer', 'comentario-acciones');

            const responder = crear('button', 'btn-responder', 'Responder');
            responder.type = 'button';
            responder.addEventListener('click', () => {
                if (!haySesion) {
                    window.location.href = urlLogin;
                    return;
                }
                if (cierreActual) cierreActual();

                const form = crearFormulario({
                    conTitulo: false,
                    placeholder: 'Escribe tu respuesta...',
                    textoBoton: 'Responder',
                    alCancelar: cerrar,
                    alEnviar: datos => enviarComentario(datos, c.id_comentario, idRaiz)
                });

                function cerrar() {
                    form.remove();
                    if (cierreActual === cerrar) cierreActual = null;
                }

                caja.appendChild(form);
                cierreActual = cerrar;
                form.querySelector('textarea').focus();
            });
            acciones.appendChild(crearBotonLike(c));
            acciones.appendChild(responder);

            if (puedeDecidir) {
                const util = crear('button', 'btn-secundario',
                    c.id_comentario === idUtil ? 'Quitar marca' : 'Fijar comentario');
                util.type = 'button';
                util.addEventListener('click', () => alternarUtil(c, util));
                acciones.appendChild(util);
            }

            // Editar y eliminar solo para el autor
            if (haySesion && c.id_usuario === idUsuario) {
                const editar = crear('button', 'btn-secundario', 'Editar');
                editar.type = 'button';
                editar.hidden = !c.editable; // pasada la hora, Editar se oculta
                editar.addEventListener('click', () => {
                    if (cierreActual) cierreActual();

                    const form = crearFormulario({
                        conTitulo: true,
                        titulo: c.titulo || '',
                        mensaje: c.mensaje,
                        placeholder: 'Edita tu comentario...',
                        textoBoton: 'Guardar',
                        alCancelar: cerrar,
                        alEnviar: datos => guardarEdicion(c, datos)
                    });

                    function cerrar() {
                        form.remove();
                        contenido.hidden = false;
                        if (cierreActual === cerrar) cierreActual = null;
                    }

                    contenido.hidden = true;
                    contenido.after(form);
                    cierreActual = cerrar;
                    form.querySelector('textarea').focus();
                });

                const eliminar = crear('button', 'btn-secundario', 'Eliminar');
                eliminar.type = 'button';
                eliminar.addEventListener('click', () => eliminarComentario(c, eliminar));

                if (c.editable) acciones.appendChild(editar);
                acciones.appendChild(eliminar);
            }

            caja.appendChild(acciones);
        }

         nodo.appendChild(caja);

        return nodo;
    }

    // Lista plana de respuestas
    function aplanar(respuestas, padre, esRaiz, salida, idRaiz) {
        respuestas.forEach(r => {
            let etiqueta = null;
            if (!esRaiz) {
                etiqueta = 'en respuesta a ' + (padre.eliminado ? 'un comentario eliminado' : (padre.autor || 'Usuario'));
            }
            salida.push(crearComentario(r, etiqueta, idRaiz));
            aplanar(r.respuestas || [], r, false, salida, idRaiz);
        });
    }

    // Comentario raíz con las respuestas de su hilo mostradas por lote
    function crearRaiz(c) {
        const idRaiz = c.id_comentario;
        const nodo = crearComentario(c, null, idRaiz);

        const descendientes = [];
        aplanar(c.respuestas || [], c, true, descendientes, idRaiz);

        if (descendientes.length === 0) return nodo;

        const total = descendientes.length;
        const hijos = crear('div', 'comentario-respuestas');
        const controles = crear('div', 'comentario-hilo-controles');
        nodo.appendChild(hijos);
        nodo.appendChild(controles);

        function boton(texto, alPulsar) {
            const b = crear('button', 'btn-hilo', texto);
            b.type = 'button';
            b.addEventListener('click', alPulsar);
            return b;
        }

        function pintar() {
            const visibles = Math.min(visiblesPorHilo.get(idRaiz) || 0, total);
            const restantes = total - visibles;

            hijos.replaceChildren(...descendientes.slice(0, visibles));
            hijos.hidden = visibles === 0;
            controles.replaceChildren();

            if (restantes > 0) {
                const texto = visibles === 0
                    ? (total === 1 ? 'Ver 1 respuesta' : 'Ver ' + total + ' respuestas')
                    : 'Ver ' + Math.min(LOTE, restantes) + ' más';
                controles.appendChild(boton(texto, () => {
                    visiblesPorHilo.set(idRaiz, Math.min(visibles + LOTE, total));
                    pintar();
                }));
            }

            if (visibles > 0) {
                controles.appendChild(boton('Ocultar respuestas', () => {
                    visiblesPorHilo.set(idRaiz, 0);
                    pintar();
                }));
            }
        }

        pintar();
        return nodo;
    }

    function mostrarComentarios(arbol) {
        cierreActual = null; // el DOM se reconstruye: cualquier formulario abierto desaparece
        lista.replaceChildren();

        const total = contar(arbol);
        titulo.textContent = total === 1 ? '1 comentario' : total + ' comentarios';
        vacio.hidden = arbol.length > 0;

        // Copia destacada del comentario más útil
        lista.parentNode.querySelectorAll('.comentario-util-destacado').forEach(n => n.remove());
        const util = idUtil !== null ? buscarNodo(arbol, idUtil) : null;
        if (util && !util.eliminado) {
            lista.before(crearDestacado(util));
        }

        arbol.forEach(c => lista.appendChild(crearRaiz(c)));
    }

    async function recargarComentarios() {
        const resultado = await pedir(urlComentarios);
        if (!resultado.ok) {
            lista.replaceChildren(crear('p', 'comentarios-error', mensajeDe(resultado)));
            return false;
        }
        mostrarComentarios(resultado.datos.comentarios || []);
        return true;
    }

    // ---------- Carga inicial ----------

    async function cargar() {
        cargando.hidden = false;
        error.hidden = true;
        articulo.hidden = true;
        seccion.hidden = true;

        const [rPublicacion, rComentarios] = await Promise.all([
            pedir(`${api}/publicaciones/${idPublicacion}`),
            pedir(urlComentarios)
        ]);

        if (!rPublicacion.ok) return mostrarError(mensajeDe(rPublicacion));
        if (!rComentarios.ok) return mostrarError(mensajeDe(rComentarios));

        mostrarPublicacion(rPublicacion.datos.publicacion);
        mostrarComentarios(rComentarios.datos.comentarios || []);

        cargando.hidden = true;
        articulo.hidden = false;
        seccion.hidden = false;
    }

    // ---------- Formulario principal ----------

    if (formPrincipal) {
        formPrincipal.addEventListener('submit', async evento => {
            evento.preventDefault();

            const boton = formPrincipal.querySelector('button[type="submit"]');
            const mensaje = formPrincipal.elements.mensaje.value.trim();

            if (mensaje === '') {
                errorForm.textContent = 'El mensaje es obligatorio';
                errorForm.hidden = false;
                return;
            }

            boton.disabled = true;
            errorForm.hidden = true;

            const resultado = await enviarComentario({
                titulo: formPrincipal.elements.titulo.value.trim(),
                mensaje
            }, null);

            if (resultado.ok) {
                formPrincipal.reset();
            } else {
                errorForm.textContent = resultado.mensaje;
                errorForm.hidden = false;
            }
            boton.disabled = false;
        });
    }

    error.querySelector('button').addEventListener('click', cargar);

    cargar();
})();