// Aplicar como profesor: valida en el cliente y envía la solicitud
(function () {
    const raiz = document.getElementById('aplicacion-profesor');
    if (!raiz) return;

    const api = raiz.dataset.api;
    const URL_LOGIN = 'index.php?page=login&volver=aplicacion-profesor';

    const TAMANO_MAXIMO_MB = 5;
    const ANIO_MINIMO = 1950;

    const formulario = document.getElementById('formAplicacionProfesor');
    const cajaError = document.getElementById('errorProfesor');
    const cajaExito = document.getElementById('exitoProfesor');
    const boton = document.getElementById('btnEnviarProfesor');
    const enlaceVolver = document.getElementById('profesorVolverOk');
    const inputTelefono = document.getElementById('telefono_universidad');

    let enviando = false;

    // ---------- Utilidades ----------

    // Petición a la API: siempre devuelve { ok, status, datos }
    async function pedir(url, opciones) {
        let respuesta;
        try {
            respuesta = await fetch(url, opciones);
        } catch (e) {
            return { ok: false, status: 0, datos: { mensaje: 'Error de conexión, inténtalo de nuevo' } };
        }
        try {
            const datos = await respuesta.json();
            return { ok: respuesta.ok && datos.success === true, status: respuesta.status, datos };
        } catch (e) {
            return { ok: false, status: respuesta.status, datos: { mensaje: 'Respuesta inválida del servidor' } };
        }
    }

    function textoDe(datos, porDefecto) {
        return datos.mensaje ?? datos.Mensaje ?? porDefecto;
    }

    function mostrarAviso(texto, esError) {
        ocultarAviso();
        const caja = esError ? cajaError : cajaExito;
        caja.textContent = texto;
        caja.style.display = 'flex';
        caja.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function ocultarAviso() {
        cajaError.style.display = 'none';
        cajaExito.style.display = 'none';
    }

    // ---------- Teléfono: solo dígitos, máximo 8 ----------

    inputTelefono.addEventListener('input', () => {
        inputTelefono.value = inputTelefono.value.replace(/\D/g, '').slice(0, 8);
    });

    // ---------- Envío ----------

    formulario.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (enviando) return;
        ocultarAviso();

        const archivo = document.getElementById('titulo').files[0];
        const anio = parseInt(document.getElementById('anio_graduacion').value, 10);

        // Validaciones en el cliente (el servidor vuelve a validar todo)
        if (!archivo) {
            mostrarAviso('Debes adjuntar tu título.', true);
            return;
        }
        if (!/\.(pdf|jpe?g|png|webp)$/i.test(archivo.name)) {
            mostrarAviso('El título debe ser un PDF o una imagen (JPG, PNG o WEBP).', true);
            return;
        }
        if (archivo.size > TAMANO_MAXIMO_MB * 1024 * 1024) {
            mostrarAviso('El título no puede pesar más de ' + TAMANO_MAXIMO_MB + ' MB.', true);
            return;
        }
        if (isNaN(anio) || anio < ANIO_MINIMO || anio > new Date().getFullYear()) {
            mostrarAviso('Año de graduación inválido.', true);
            return;
        }

        enviando = true;
        boton.disabled = true;
        boton.textContent = 'Enviando...';

        // El usuario no se envía: el servidor lo toma de la sesión
        const resultado = await pedir(`${api}/profesores`, {
            method: 'POST',
            body: new FormData(formulario),
            credentials: 'same-origin'
        });

        enviando = false;

        // Sesión vencida: volver a iniciar sesión
        if (resultado.status === 401) {
            window.location.href = URL_LOGIN;
            return;
        }

        if (!resultado.ok) {
            mostrarAviso(textoDe(resultado.datos, 'No se pudo enviar la solicitud'), true);
            boton.disabled = false;
            boton.textContent = 'Enviar solicitud';
            return;
        }

        // Éxito: el formulario queda bloqueado para evitar reenvíos
        mostrarAviso(textoDe(resultado.datos, 'Solicitud enviada correctamente'), false);
        formulario.querySelectorAll('input, select').forEach(campo => { campo.disabled = true; });
        boton.hidden = true;
        enlaceVolver.hidden = false;
    });
})();