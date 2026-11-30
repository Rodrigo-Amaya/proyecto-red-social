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

    <?php if ($currentPage === 'guardados'): ?>
        <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/guardados.css">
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
    <?php endif; ?>

    <?php if ($currentPage === 'publicacion'): ?>
        <script src="<?= $baseUrl ?>/public/js/comentarios.js"></script>
    <?php endif; ?>
</body>
</html>