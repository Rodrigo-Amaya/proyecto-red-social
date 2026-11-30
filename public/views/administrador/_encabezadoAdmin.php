<?php
// Parte común de las vistas de administrador (misma estructura que perfilUsuarios.php).
// Variables esperadas: $usuario y $baseUrl (index.php), $seccionAdmin ('solicitudes'|'usuarios')
// y, opcional, $filtrosHtml (formulario de filtros propio de cada vista).
$nombreAdmin = trim((string)($usuario['nombre'] ?? ''));
$inicialAdmin = $nombreAdmin !== ''
    ? mb_strtoupper(mb_substr($nombreAdmin, 0, 1, 'UTF-8'), 'UTF-8')
    : '?';
$fotoAdmin = trim((string)($usuario['url_foto'] ?? ''));
?>
<button id="btnRegresar" type="button" onclick="location.href='index.php?page=perfil'">Regresar</button>
<div id="panelDatosBasicos">
    <?php if ($fotoAdmin !== ''): ?>
        <img src="<?= $baseUrl ?>/<?= htmlspecialchars($fotoAdmin) ?>" alt="Foto de perfil" width="150" height="150"
             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="foto-inicial" style="display:none;"><?= htmlspecialchars($inicialAdmin) ?></div>
    <?php else: ?>
        <div class="foto-inicial"><?= htmlspecialchars($inicialAdmin) ?></div>
    <?php endif; ?>
    <h2><?= htmlspecialchars($usuario['nombre']) ?></h2>
    <p id="rol">Administrador</p>

    <nav class="menuAdmin">
        <a href="index.php?page=solicitudes" class="<?= $seccionAdmin === 'solicitudes' ? 'activo' : '' ?>">Solicitudes</a>
        <a href="index.php?page=gestion-usuarios" class="<?= $seccionAdmin === 'usuarios' ? 'activo' : '' ?>">Usuarios</a>
    </nav>

    <?= $filtrosHtml ?? '' ?>
</div>
<script>
    window.APP_CONFIG = {
        baseUrl: <?= json_encode($baseUrl) ?>,
        api: <?= json_encode($baseUrl . '/api') ?>,
        idUsuario: <?= json_encode((int)$usuario['id_usuario']) ?>
    };
</script>