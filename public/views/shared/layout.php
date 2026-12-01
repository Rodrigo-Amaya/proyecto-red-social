<?php
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle ?? 'Red Social Educativa') ?></title>

    <script>
        // Guardar estado de sidebar
        try {
            if (localStorage.getItem('sidebar-minimizada') === '1') {
                document.documentElement.classList.add('sidebar-min');
            }
        } catch (e) {}
    </script>

    <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/global.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/inicio.css">

    <?php if ($currentPage === 'publicacion'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/publicacion.css">
    <?php endif; ?>

    <?php if (in_array($currentPage, ['guardados', 'mi-actividad'], true)): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/guardados.css">
    <?php endif; ?>

    <?php if ($currentPage === 'mi-actividad'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/miActividad.css">
    <?php endif; ?>

    <?php if ($currentPage === 'perfil'): ?>
        <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
        <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/perfilPagina.css">
    <?php endif; ?>

    <?php if ($currentPage === 'aplicacion-profesor'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/aplicacionProfesor.css">
    <?php endif; ?>
</head>
<body>
    <?php if (!in_array($currentPage, ['login'], true)): ?>
        <?php require __DIR__ . '/sidebar.php'; ?>
    <?php endif; ?>

    <main class="main-content">
        <?php require $contentView; ?>
    </main>

    <script src="<?= $baseUrl ?>/public/js/sesion.js"></script>

    <?php if ($usuario): ?>
        <script src="<?= $baseUrl ?>/public/js/notificaciones.js" defer></script>
    <?php endif; ?>

    <?php if ($currentPage === 'inicio'): ?>
        <script src="<?= $baseUrl ?>/public/js/inicio.js"></script>
    <?php elseif ($currentPage === 'guardados'): ?>
        <script src="<?= $baseUrl ?>/public/js/guardados.js"></script>
    <?php elseif ($currentPage === 'mi-actividad'): ?>
        <script src="<?= $baseUrl ?>/public/js/miActividad.js"></script>
    <?php elseif ($currentPage === 'aplicacion-profesor'): ?>
        <script src="<?= $baseUrl ?>/public/js/AplicacionProfesor.js"></script>
    <?php endif; ?>

    <?php if ($currentPage === 'publicacion'): ?>
        <script src="<?= $baseUrl ?>/public/js/comentarios.js"></script>
    <?php endif; ?>
</body>
</html>