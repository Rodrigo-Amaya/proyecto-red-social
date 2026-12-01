<?php
$usuario = $usuario ?? null;
?>

<section class="aplicacion-profesor" id="aplicacion-profesor"
         data-api="<?= htmlspecialchars($baseUrl) ?>/api">
    <header class="page-header">
        <a href="index.php?page=perfil" class="enlace-volver">← Volver a mi perfil</a>

        <?php require __DIR__ . '/../shared/header.php'; ?>
    </header>

    <div class="contenedorRecuperar contenedorProfesor">
        <!--ELEMENTOS PRINCIPALES-->
        <div class="subContenedorRecuperar subContenedorProfesor">
            <form id="formAplicacionProfesor" enctype="multipart/form-data">
                <h1>Aplicar como profesor</h1>
                <p>Completa tus datos académicos. Un administrador revisará tu solicitud en dos etapas.</p>

                <div id="errorProfesor" role="alert"></div>
                <div id="exitoProfesor" role="status"></div>

                <div class="gridProfesor">
                    <!--universidad-->
                    <div class="campoProfesor campoCompleto">
                        <label for="universidad">Universidad:</label>
                        <div class="contenedorInputs">
                            <input type="text" name="universidad" id="universidad" maxlength="200" required>
                        </div>
                    </div>

                    <!--carrera-->
                    <div class="campoProfesor">
                        <label for="carrera">Carrera:</label>
                        <div class="contenedorInputs">
                            <input type="text" name="carrera" id="carrera" maxlength="150" required>
                        </div>
                    </div>

                    <!--grado academico-->
                    <div class="campoProfesor">
                        <label for="grado_academico">Grado académico:</label>
                        <select name="grado_academico" id="grado_academico" required>
                            <option value="" disabled selected>Selecciona uno</option>
                            <option value="Licenciatura">Licenciatura</option>
                            <option value="Ingeniería">Profesorado</option>
                        </select>
                    </div>

                    <!--año de graduacion-->
                    <div class="campoProfesor">
                        <label for="anio_graduacion">Año de graduación:</label>
                        <div class="contenedorInputs">
                            <input type="number" name="anio_graduacion" id="anio_graduacion" min="1950" max="<?= date('Y') ?>" required>
                        </div>
                    </div>

                    <!--telefono-->
                    <div class="campoProfesor">
                        <label for="telefono_universidad">Teléfono de la universidad (opcional):</label>
                        <div class="contenedorInputs">
                            <input type="tel" name="telefono_universidad" id="telefono_universidad"
                                   inputmode="numeric" minlength="8" maxlength="8"
                                   pattern="[0-9]{8}" title="8 dígitos, sin guiones">
                        </div>
                    </div>

                    <!--titulo-->
                    <div class="campoProfesor campoCompleto">
                        <label for="titulo">Título (PDF o imagen, máx. 5 MB):</label>
                        <div class="contenedorInputs">
                            <input type="file" name="titulo" id="titulo" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                        </div>
                    </div>
                </div>
                <br>

                <button type="submit" class="btnSubmit" id="btnEnviarProfesor">Enviar solicitud</button>
                <a href="index.php?page=perfil" class="btnSubmit" id="profesorVolverOk" hidden>Volver a mi perfil</a>
            </form>
        </div>
    </div>
</section>