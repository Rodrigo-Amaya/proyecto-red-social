<?php
    $idUsuario = (int)$usuario['id_usuario'];

    $stmt = $conn->prepare(
    "SELECT u.nombre, u.correo, u.url_foto, n.nombre AS nivel, r.nombre AS rol
     FROM usuarios u
     INNER JOIN nivel_estudio n ON n.id_nivel = u.id_nivel
     INNER JOIN roles r ON r.id_rol = u.id_rol
     WHERE u.id_usuario = ? AND u.bloqueo_usuario = 0"
);
$stmt->bind_param("i", $idUsuario);
$stmt->execute();
$perfil = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$perfil) {
    header('Location: index.php?page=inicio');
    exit;
}

$nombreUsuario = trim($perfil['nombre'] ?? '');
$inicial = $nombreUsuario !== ''
    ? mb_strtoupper(mb_substr($nombreUsuario, 0, 1, 'UTF-8'), 'UTF-8')
    : '?';

$urlFoto = trim((string)($perfil['url_foto'] ?? ''));
$tieneFoto = $urlFoto !== '';

$esProfesor = $perfil['rol'] === 'PROFESOR';
$esAdmin = $perfil['rol'] === 'ADMINISTRADOR';

// Si es profesor, universidad y carrera de su solicitud aprobada
$aplicacion = null;
if ($esProfesor) {
    $urlAplicacion = "http://localhost$baseUrl/api/profesores?usuario=$idUsuario&estado=APROBADA&orden=DESC";
    $respuestaAplicacion = @file_get_contents($urlAplicacion);
    $datosAplicacion = $respuestaAplicacion ? json_decode($respuestaAplicacion, true) : null;

    if ($datosAplicacion && !empty($datosAplicacion['success']) && is_array($datosAplicacion['Aplicaciones'])) {
        $aplicacion = $datosAplicacion['Aplicaciones'][0] ?? null;
    }
}
?>
<section class="perfil-pagina">
    <header class="page-header">
        <h1 class="perfil-titulo">Mi perfil</h1>

        <?php require __DIR__ . '/../shared/header.php'; ?>
    </header>

    <div class="perfil-ambito">
    <div class="perfil-contenido">
        <!--Datos basicos-->
        <div id="datosBasicos">
            <button id="btnRegresar" type="button" onclick="regresar('<?= $baseUrl ?>/')">Regresar</button>
            <div id="panelDatosBasicos">
                <?php if ($tieneFoto): ?>
                    <img class="foto-perfil"
                        src="<?= $baseUrl ?>/<?= htmlspecialchars($urlFoto) ?>"
                        alt="Foto de perfil" width="150" height="150"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="foto-inicial" style="display:none;"><?= htmlspecialchars($inicial) ?></div>
                <?php else: ?>
                    <div class="foto-inicial"><?= htmlspecialchars($inicial) ?></div>
                <?php endif; ?>
                <button type="button" onclick="abrirPanelFoto()" id="btnFoto">Cambiar Foto de Perfil</button>
                <h2><?= htmlspecialchars($perfil['nombre']) ?></h2>
                <p><?= htmlspecialchars($perfil['nivel']) ?></p>
                <p id="rol"><?= htmlspecialchars($perfil['rol']) ?></p>
                <?php if ($esProfesor && $aplicacion): ?>
                    <div id="datosProfesor">
                        <p><span>Universidad</span><?= htmlspecialchars($aplicacion['universidad']) ?></p>
                        <p><span>Carrera</span><?= htmlspecialchars($aplicacion['carrera']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($esAdmin): ?>
                <div class="contenedorBoton">
                    <button type="button" id="botonSolicitudes" onclick="location.href='index.php?page=solicitudes'">Solicitudes</button>
                    <button type="button" id="botonGestionUsuarios" onclick="location.href='index.php?page=gestion-usuarios'">Gestionar usuarios</button>
                </div>
            <?php endif; ?>
            <?php if (!$esProfesor && !$esAdmin): ?>
                <p id="profesor" onclick="quieroSerProfesor('<?= $baseUrl ?>')">Quiero ser un profesor<i class='bx bx-right-arrow-alt'></i></p>
            <?php endif; ?>
        </div>

        <!--Actualización de información-->
        <div id="panelActualizarInfo">
            <form id="formActualizarInfo">
                <h1>Actualizar información</h1><br>
                <label for="nombreActualizar">Nombre:</label>
                <div class="contenedorInputs">
                    <input type="text" name="nombreActualizar" id="nombreActualizar"
                           maxlength="100" placeholder="<?= htmlspecialchars($perfil['nombre']) ?>">
                </div>

                <label for="correoActualizar">Correo:</label>
                <div class="contenedorInputs">
                    <input type="email" name="correoActualizar" id="correoActualizar"
                           maxlength="150" placeholder="<?= htmlspecialchars($perfil['correo']) ?>">
                </div>

                <label for="contrasenaActual">Contraseña:</label>
                <div class="contenedorInputs">
                    <input type="password" name="contrasenaActual" id="contrasenaActual" class="inputContrasena"><i class="bx bx-show" onclick="mostrarContrasena(this)"></i>
                </div>

                <label for="contrasenaNueva">Nueva contraseña:</label>
                <div class="contenedorInputs">
                    <input type="password" name="contrasenaNueva" id="contrasenaNueva" class="inputContrasena"><i class="bx bx-show" onclick="mostrarContrasena(this)"></i>
                </div>
                <p id="requisitosContrasena"></p>

                <label for="contrasenaValidar">Validar contraseña:</label>
                <div class="contenedorInputs">
                    <input type="password" name="contrasenaValidar" id="contrasenaValidar" class="inputContrasena"><i class="bx bx-show" onclick="mostrarContrasena(this)"></i>
                </div>
                <p id="errorContrasenaNueva"></p>

                <label for="nivelEstudio">Nivel de estudio:</label><br>
                <select id="nivelEstudio" name="nivelEstudio">
                    <option value="">Seleccione un nivel educativo</option>
                </select>
                <br>
                <p id="avisoPerfil" class="aviso" role="alert" hidden></p>
                <button type="submit" id="btnActualizar">Actualizar Información</button>
            </form>
        </div>
    </div>

    <div id="panelCambioFoto">
        <button id="botonSalir" type="button" onclick="cerrarPanelFoto()">
            <i class='bx bx-x'></i>
        </button>

        <form id="formFotoPerfil">
            <h2>Cambiar foto de perfil</h2>
            <p>Selecciona una imagen para actualizar tu perfil.</p>

            <label for="imagenPerfil" class="selectorImagen">
                <i class='bx bx-cloud-upload'></i>
                <span>Seleccionar imagen</span>
            </label>

            <input type="file" id="imagenPerfil" name="imagenPerfil"
                accept="image/jpeg,image/png,image/webp" required>

            <p id="nombreArchivo">Ningún archivo seleccionado</p>

            <p id="avisoFoto" class="aviso" role="alert" hidden></p>
            <button type="submit" id="btnSubirFoto">Subir imagen</button>
        </form>
    </div>

    <div id="opacidad" onclick="cerrarPanelFoto()"></div>
    </div>
</section>

<script>window.APP_CONFIG = { api: '<?= $baseUrl ?>/api', baseUrl: '<?= $baseUrl ?>' };</script>
<script>const idUsuario = <?= json_encode($idUsuario) ?>;</script>
<script src="<?= $baseUrl ?>/public/js/perfilUsuario.js"></script>