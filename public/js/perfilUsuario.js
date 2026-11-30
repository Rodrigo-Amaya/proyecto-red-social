function abrirPanelFoto(){
    document.getElementById("panelCambioFoto").style.display = "flex";
    document.getElementById("opacidad").style.display = "flex";
}
function cerrarPanelFoto(){
    document.getElementById("panelCambioFoto").style.display = "none";
    document.getElementById("opacidad").style.display = "none";
}

function quieroSerProfesor(base){
    window.location.href = base + '/index.php?page=aplicacion-profesor';
}

function regresar(enlace){
    window.location.href = enlace;
}

// Ojo de mostrar u ocultar contraseña (antes en auth.js)
function mostrarContrasena(icono){
    const input = icono.previousElementSibling;
    if (icono.classList.contains('bx-show')) {
        icono.classList.replace('bx-show', 'bx-hide');
        input.type = "text";
    } else {
        icono.classList.replace('bx-hide', 'bx-show');
        input.type = "password";
    }
}

document.querySelectorAll('.inputContrasena').forEach((input) => {
    input.addEventListener("copy", (e) => e.preventDefault());
    input.addEventListener("paste", (e) => e.preventDefault());
    input.addEventListener("cut", (e) => e.preventDefault());
});

const API = window.APP_CONFIG.api;

/*-----------------------------------------------------------------------------------------
                                        UTILIDADES
-----------------------------------------------------------------------------------------*/
// Avisos en pantalla (en lugar de alert)
function mostrarAviso(elemento, texto, esError) {
    elemento.textContent = texto;
    elemento.classList.toggle('aviso-error', esError);
    elemento.classList.toggle('aviso-ok', !esError);
    elemento.hidden = false;
}

function ocultarAviso(elemento) {
    elemento.hidden = true;
}

// Petición a la API: siempre devuelve { ok, datos }
async function pedir(url, opciones) {
    let respuesta;
    try {
        respuesta = await fetch(url, opciones);
    } catch (e) {
        return { ok: false, datos: { mensaje: 'No se pudo conectar con el servidor' } };
    }
    try {
        const datos = await respuesta.json();
        return { ok: respuesta.ok && datos.success === true, datos };
    } catch (e) {
        return { ok: false, datos: { mensaje: 'Respuesta inválida del servidor' } };
    }
}

/*-----------------------------------------------------------------------------------------
                                    FOTO: NOMBRE DEL ARCHIVO
-----------------------------------------------------------------------------------------*/
const imagenPerfil = document.getElementById('imagenPerfil');
const nombreArchivo = document.getElementById('nombreArchivo');

imagenPerfil.addEventListener('change', () => {
    nombreArchivo.textContent = imagenPerfil.files.length > 0
        ? imagenPerfil.files[0].name
        : 'Ningún archivo seleccionado';
});

/*-----------------------------------------------------------------------------------------
                                    NIVELES DE ESTUDIO
-----------------------------------------------------------------------------------------*/
async function cargarNiveles() {
    const selector = document.getElementById('nivelEstudio');
    const resultado = await pedir(`${API}/niveles`);

    if (!resultado.ok || !Array.isArray(resultado.datos.niveles)) {
        console.error('No se pudieron cargar los niveles de estudio');
        return;
    }

    resultado.datos.niveles.forEach(n => {
        const opcion = document.createElement('option');
        opcion.value = n.id_nivel;
        opcion.textContent = n.nombre;
        selector.appendChild(opcion);
    });
}

cargarNiveles();

// Elementos del formulario
const formularioActualizar = document.getElementById('formActualizarInfo');
const contrasenaNueva = document.getElementById('contrasenaNueva');
const contrasenaValidar = document.getElementById('contrasenaValidar');
const errorContrasena = document.getElementById('errorContrasenaNueva');
const avisoPerfil = document.getElementById('avisoPerfil');

/*-----------------------------------------------------------------------------------------
                                ERRORES CONTRASEÑA
-----------------------------------------------------------------------------------------*/
const requisitos = {
    longitud: /.{8,}/,
    mayuscula: /[A-Z]/,
    numero: /\d/,
    especial: /[^A-Za-z0-9]/
};

// Validar mientras escribe la nueva contraseña
contrasenaNueva.addEventListener('input', () => {
    const valor = contrasenaNueva.value;
    const mensaje = document.getElementById('requisitosContrasena');

    let error = '';
    if (valor === '') {
        error = '';
    } else if (valor.length < 8) {
        error = 'La contraseña debe tener al menos 8 caracteres.';
    } else if (!/[A-Z]/.test(valor)) {
        error = 'La contraseña debe tener al menos una mayúscula.';
    } else if (!/\d/.test(valor)) {
        error = 'La contraseña debe tener al menos un número.';
    } else if (!/[^A-Za-z0-9]/.test(valor)) {
        error = 'La contraseña debe tener al menos un carácter especial.';
    }

    mensaje.textContent = error;
    mensaje.style.color = 'red';

    validarCoincidencia();
});

// Validar mientras escribe la confirmación
contrasenaValidar.addEventListener('input', validarCoincidencia);

function validarCoincidencia() {
    if (contrasenaValidar.value === '') {
        errorContrasena.textContent = '';
        return false;
    }

    if (contrasenaNueva.value !== contrasenaValidar.value) {
        errorContrasena.textContent = 'Las contraseñas no coinciden';
        errorContrasena.style.color = 'red';
        return false;
    }

    errorContrasena.textContent = '';
    return true;
}

// Comprobar todos los requisitos
function contrasenaValida() {
    const valor = contrasenaNueva.value;

    return Object.values(requisitos).every(regex => regex.test(valor));
}

/*-----------------------------------------------------------------------------------------
                                FORMULARIO DE ACTUALIZACIÓN
-----------------------------------------------------------------------------------------*/
formularioActualizar.addEventListener('submit', async (e) => {
    e.preventDefault();
    ocultarAviso(avisoPerfil);

    if (contrasenaNueva.value !== '') {

        if (!contrasenaValida()) {
            mostrarAviso(avisoPerfil, 'La nueva contraseña no cumple los requisitos.', true);
            return;
        }

        if (contrasenaNueva.value !== contrasenaValidar.value) {
            mostrarAviso(avisoPerfil, 'Las contraseñas no coinciden.', true);
            return;
        }

        if (document.getElementById('contrasenaActual').value === '') {
            mostrarAviso(avisoPerfil, 'Ingrese su contraseña actual.', true);
            return;
        }
    }

    //Datos enviados del formulario
    const nombre = document.getElementById('nombreActualizar').value.trim();
    const correo = document.getElementById('correoActualizar').value.trim();
    const contrasenaAnterior = document.getElementById('contrasenaActual').value;
    const contrasena = contrasenaNueva.value;
    const contrasenaValidacion = contrasenaValidar.value;
    const nivel = document.getElementById('nivelEstudio').value;

    //JSON
    const datos = {
        nombre: nombre || null,
        correo: correo || null,
        contrasenaAnterior: contrasenaAnterior || null,
        contrasenaNueva: contrasena || null,
        contrasenaNuevaValidar: contrasenaValidacion || null,
        nivelEstudio: nivel !== '' ? Number(nivel) : null
    };

    const boton = document.getElementById('btnActualizar');
    boton.disabled = true;

    const resultado = await pedir(`${API}/usuarios/${idUsuario}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(datos)
    });

    if (!resultado.ok) {
        mostrarAviso(avisoPerfil, resultado.datos.mensaje || 'No se pudo actualizar la información', true);
        boton.disabled = false;
        return;
    }

    mostrarAviso(avisoPerfil, resultado.datos.mensaje || 'Información actualizada', false);
    setTimeout(() => location.reload(), 1200);
});

/*-----------------------------------------------------------------------------------------
                                FORMULARIO FOTO PERFIL
-----------------------------------------------------------------------------------------*/
const formularioFoto = document.getElementById('formFotoPerfil');
const avisoFoto = document.getElementById('avisoFoto');

formularioFoto.addEventListener('submit', async (e) => {
    e.preventDefault();
    ocultarAviso(avisoFoto);

    const imagen = imagenPerfil.files[0];

    if (!imagen) {
        mostrarAviso(avisoFoto, 'Selecciona una imagen.', true);
        return;
    }

    //Datos enviados del formulario
    const datos = new FormData();
    datos.append('imagen', imagen);

    const boton = document.getElementById('btnSubirFoto');
    boton.disabled = true;

    const resultado = await pedir(`${API}/usuarios/${idUsuario}/cambiarFoto`, {
        method: 'POST',
        credentials: 'same-origin',
        body: datos
    });

    if (!resultado.ok) {
        mostrarAviso(avisoFoto, resultado.datos.mensaje || 'No se pudo cambiar la foto', true);
        boton.disabled = false;
        return;
    }

    mostrarAviso(avisoFoto, resultado.datos.mensaje || 'Foto actualizada', false);
    setTimeout(() => location.reload(), 1000);
});