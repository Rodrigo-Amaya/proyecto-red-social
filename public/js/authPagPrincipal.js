function validacionCorreo(correo){
    const regexCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regexCorreo.test(correo.trim());
}

function mostrarError(id, mensaje){
    const caja = document.getElementById(id);
    caja.textContent = mensaje;
    caja.style.display = "flex";
}

function ocultarError(id){
    const caja = document.getElementById(id);
    caja.textContent = '';
    caja.style.display = "none";
}

// Envía la petición y devuelve { ok, datos }. Lanza error si la respuesta no es JSON
async function enviar(url, opciones){
    const respuesta = await fetch(url, opciones);
    const datos = await respuesta.json();
    return { ok: respuesta.ok && datos.success === true, datos };
}

const libro = document.getElementById('libro');
const base = libro.dataset.base;
const api = base + '/api';
const volver = libro.dataset.volver || 'inicio';

/*-----------------------------------------------------------------------------------------
                                ALTERNAR LOGIN / REGISTRO
-----------------------------------------------------------------------------------------*/

function limpiarFormularios() {
    document.getElementById('formLogin').reset();
    document.getElementById('formRegistro').reset();
    ocultarError('errorLogin');
    ocultarError('errorRegistro');

    ['mensajeContrasena', 'avisoCoincidencia'].forEach(id => {
        const caja = document.getElementById(id);
        caja.textContent = '';
        caja.classList.remove('error', 'cumplido');
    });

    // Las contraseñas vuelven a ocultarse
    document.querySelectorAll('.inputContrasena').forEach(input => { input.type = 'password'; });
    document.querySelectorAll('.contenedorInputs i.bx-hide').forEach(i => i.classList.replace('bx-hide', 'bx-show'));
}

function mostrarPanel() {
    const registro = window.location.hash === '#registro';
    libro.classList.toggle('modo-registro', registro);
    libro.classList.toggle('modo-login', !registro);
    document.title = registro ? "t'ASK | Registro" : "t'ASK | Iniciar sesión";
}

window.addEventListener('hashchange', () => {
    limpiarFormularios();
    mostrarPanel();
});
mostrarPanel();

/*-----------------------------------------------------------------------------------------
                                NIVELES DE ESTUDIO
-----------------------------------------------------------------------------------------*/
async function cargarNiveles(){
    const select = document.getElementById('nivelEstudio');
    try {
        const { ok, datos } = await enviar(api + '/niveles');
        if (!ok) throw new Error(datos.mensaje);

        datos.niveles.forEach(n => {
            const opcion = document.createElement('option');
            opcion.value = n.id_nivel;
            opcion.textContent = n.nombre;
            select.appendChild(opcion);
        });
    } catch (error) {
        console.error('No se pudieron cargar los niveles:', error.message);
        mostrarError('errorRegistro', 'No se pudieron cargar los niveles de estudio');
    }
}

/*-----------------------------------------------------------------------------------------
                                FORMULARIO DE LOGIN
-----------------------------------------------------------------------------------------*/
document.getElementById('formLogin').addEventListener('submit', async (e) => {
    e.preventDefault();
    ocultarError('errorLogin');

    const correo = document.getElementById('correoLogin').value.trim();
    const contrasena = document.getElementById('contrasenaLogin').value;

    if (!validacionCorreo(correo)) {
        mostrarError('errorLogin', 'Formato de correo inválido');
        return;
    }

    try {
        const { ok, datos } = await enviar(api + '/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ correo, contrasena })
        });

        if (!ok) {
            mostrarError('errorLogin', datos.mensaje || 'No se pudo iniciar sesión');
            return;
        }

        // Sesión iniciada: se vuelve a la página que se pedía
        window.location.href = base + '/index.php?page=' + encodeURIComponent(volver);
    } catch (error) {
        console.error('Error al conectar con la API:', error);
        mostrarError('errorLogin', 'No se pudo conectar con el servidor');
    }
});

/*-----------------------------------------------------------------------------------------
                        VALIDACIÓN EN VIVO DE LA CONTRASEÑA
-----------------------------------------------------------------------------------------*/
const campoContrasena = document.getElementById('contrasena');
const campoValidar = document.getElementById('contrasenaValidar');
const mensajeContrasena = document.getElementById('mensajeContrasena');
const avisoCoincidencia = document.getElementById('avisoCoincidencia');

// Devuelve el siguiente requisito pendiente (mismo orden que validarContrasena() del backend) o null si cumple todo
function requisitoPendiente(contrasena) {
    if ([...contrasena].length < 8) return 'Necesita al menos 8 caracteres';
    if (!/[A-Z]/.test(contrasena)) return 'Necesita al menos una letra mayúscula';
    if (!/[^a-zA-Z0-9]/.test(contrasena)) return 'Necesita al menos un carácter especial';
    if (!/[0-9]/.test(contrasena)) return 'Necesita al menos un número';
    return null;
}

function mostrarMensaje(caja, texto, estado) {
    caja.textContent = texto;
    caja.classList.toggle('error', estado === 'error');
    caja.classList.toggle('cumplido', estado === 'cumplido');
}

function actualizarMensajeContrasena() {
    const contrasena = campoContrasena.value;
    if (contrasena === '') {
        mostrarMensaje(mensajeContrasena, '', null);
        return;
    }
    const pendiente = requisitoPendiente(contrasena);
    if (pendiente) {
        mostrarMensaje(mensajeContrasena, pendiente, 'error');
    } else {
        mostrarMensaje(mensajeContrasena, 'Contraseña válida', 'cumplido');
    }
}

function actualizarCoincidencia() {
    if (campoValidar.value === '') {
        mostrarMensaje(avisoCoincidencia, '', null);
        return;
    }
    if (campoValidar.value === campoContrasena.value) {
        mostrarMensaje(avisoCoincidencia, 'Las contraseñas coinciden', 'cumplido');
    } else {
        mostrarMensaje(avisoCoincidencia, 'Las contraseñas no coinciden', 'error');
    }
}

campoContrasena.addEventListener('input', () => {
    actualizarMensajeContrasena();
    actualizarCoincidencia(); // si ya se escribió la confirmación, se revisa de nuevo
});
campoValidar.addEventListener('input', actualizarCoincidencia);

/*-----------------------------------------------------------------------------------------
                                FORMULARIO DE REGISTRO
-----------------------------------------------------------------------------------------*/
const formularioRegistro = document.getElementById('formRegistro');

formularioRegistro.addEventListener('submit', async (e) => {
    e.preventDefault();
    ocultarError('errorRegistro');

    const nombre = formularioRegistro.elements['nombre'].value.trim();
    const correo = formularioRegistro.elements['correo'].value.trim();
    const contrasena = formularioRegistro.elements['contrasena'].value;
    const contrasenaValidar = formularioRegistro.elements['contrasenaValidar'].value;
    const nivelEstudio = formularioRegistro.elements['nivelEstudio'].value;

    if (nivelEstudio === '') {
        mostrarError('errorRegistro', 'Seleccione un nivel de estudio');
        return;
    }

    if (!validacionCorreo(correo)) {
        mostrarError('errorRegistro', 'Formato de correo inválido');
        return;
    }

    /// Primero la coincidencia, después los requisitos
    if (contrasena !== contrasenaValidar) {
        mostrarError('errorRegistro', 'Las contraseñas no coinciden');
        return;
    }

    const pendiente = requisitoPendiente(contrasena);
    if (pendiente) {
        mostrarError('errorRegistro', pendiente);
        return;
    }

    const datosForm = new FormData();
    datosForm.append('nombre', nombre);
    datosForm.append('correo', correo);
    datosForm.append('contrasena', contrasena);
    datosForm.append('contrasenaValidar', contrasenaValidar);
    datosForm.append('nivelEstudio', nivelEstudio);

    try {
        const { ok, datos } = await enviar(api + '/usuarios', {
            method: 'POST',
            body: datosForm
        });

        if (!ok) {
            mostrarError('errorRegistro', datos.mensaje || 'No se pudo completar el registro');
            return;
        }

        alert("Se ha registrado correctamente, ya puedes iniciar sesión");
        formularioRegistro.reset();
        actualizarMensajeContrasena();
        actualizarCoincidencia();
        window.location.hash = '#login'; // hashchange cambia el panel
    } catch (error) {
        console.error('Error al conectar con la API:', error);
        mostrarError('errorRegistro', 'No se pudo conectar con el servidor');
    }
});

cargarNiveles();