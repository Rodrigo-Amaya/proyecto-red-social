<?php
$usuario = $usuario ?? null;
?>

<section class="mi-actividad">
    <header class="page-header">
        <h1 class="page-title">Mi actividad</h1>
        <?php require __DIR__ . '/../shared/header.php'; ?>
    </header>

    <div id="mi-actividad" data-api="<?= htmlspecialchars($baseUrl) ?>/api">

        <!-- PESTAÑAS -->
        <div class="filtro-carrusel">
            <nav class="filtro-materias" id="actividad-pestanas" role="tablist" aria-label="Mi actividad">
                <button type="button" class="active" role="tab" id="tab-publicaciones"
                        data-pestana="publicaciones" aria-selected="true"
                        aria-controls="panel-publicaciones">Publicaciones</button>
                <button type="button" role="tab" id="tab-comentarios"
                        data-pestana="comentarios" aria-selected="false"
                        aria-controls="panel-comentarios">Comentarios</button>
            </nav>
        </div>

        <!-- PUBLICACIONES -->
        <div class="actividad-panel" id="panel-publicaciones" role="tabpanel" aria-labelledby="tab-publicaciones">
            <section class="feed" id="lista-publicaciones">
                <div class="feed-vacio" id="publicaciones-vacio" hidden>
                    <h2>Aún no has publicado nada</h2>
                    <p>Cuando publiques una tarea, aparecerá aquí.</p>
                </div>

                <div class="feed-error" id="publicaciones-error" hidden>
                    <p></p>
                    <button type="button">Reintentar</button>
                </div>

                <div id="publicaciones-centinela"></div>
            </section>
        </div>

        <!-- COMENTARIOS -->
        <div class="actividad-panel" id="panel-comentarios" role="tabpanel" aria-labelledby="tab-comentarios" hidden>
            <section class="feed" id="lista-comentarios">
                <div class="feed-vacio" id="comentarios-vacio" hidden>
                    <h2>Aún no has comentado</h2>
                    <p>Cuando comentes en una publicación, aparecerá aquí.</p>
                </div>

                <div class="feed-error" id="comentarios-error" hidden>
                    <p></p>
                    <button type="button">Reintentar</button>
                </div>

                <div id="comentarios-centinela"></div>
            </section>
        </div>

    </div>
</section>