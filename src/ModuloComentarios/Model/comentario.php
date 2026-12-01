<?php 

    class Comentario {
        private mysqli $conn;
        
        public function __construct($dbConnection){
            $this->conn = $dbConnection;
        }

        //----------------------------------------------------------------------------------------------------------------------------------------------------------------------------
        //========== GET ==========
        // ---Devuelve todos los comentarios de una publicacion---
        public function todosComentarios($idPublicacion, int $usuario = 0){
            return $this->listarComentarios((int)$idPublicacion, null, null, $usuario);
        }

        //---Busqueda por ID---
        public function buscarPorID($id, $idPublicacion){
            $sql = ("SELECT c.id_comentario, c.titulo, c.fecha, c.mensaje, c.id_usuario, c.id_publicacion, c.id_comentario_padre, c.bloquear,

            (SELECT a.url_archivo FROM archivos_comentarios a WHERE a.id_comentario = c.id_comentario ORDER BY a.id_archivo ASC LIMIT 1) AS archivo_1,

            (SELECT a.url_archivo FROM archivos_comentarios a WHERE a.id_comentario = c.id_comentario ORDER BY a.id_archivo ASC LIMIT 1 OFFSET 1) AS archivo_2,

            (SELECT a.url_archivo FROM archivos_comentarios a WHERE a.id_comentario = c.id_comentario ORDER BY a.id_archivo ASC LIMIT 1 OFFSET 2) AS archivo_3

            FROM comentarios c
            WHERE c.id_comentario = ? AND c.id_publicacion = ? AND c.bloquear = 0;");
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param("ii", $id, $idPublicacion); 
            if (!$stmt->execute()) {
                $stmt->close();
                return null;
            }
            $fila = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return $fila;
        }

        //---Ordenación mediante filtros---
        public function ordenarPorFiltros($idPublicacion, $ordenFecha, $ordenLikes, int $usuario = 0){
            return $this->listarComentarios((int)$idPublicacion, $ordenFecha, $ordenLikes, $usuario);
        }

        // Consultar los comentarios con filtros opcionales
        private function listarComentarios(int $idPublicacion, ?string $ordenFecha, ?string $ordenLikes, int $usuario = 0): array
        {
            $dirFecha = in_array($ordenFecha, ['ASC', 'DESC'], true) ? $ordenFecha : null;
            $dirLikes = in_array($ordenLikes, ['ASC', 'DESC'], true) ? $ordenLikes : null;

            $sql = "SELECT c.id_comentario, c.titulo, c.fecha, c.mensaje, c.id_usuario, c.id_publicacion, c.id_comentario_padre, c.bloquear, u.bloqueo_usuario,

                u.nombre AS autor,
                u.url_foto,
                n.nombre AS nivel,

                (SELECT a.url_archivo FROM archivos_comentarios a WHERE a.id_comentario = c.id_comentario ORDER BY a.id_archivo ASC LIMIT 1) AS archivo_1,

                (SELECT a.url_archivo FROM archivos_comentarios a WHERE a.id_comentario = c.id_comentario ORDER BY a.id_archivo ASC LIMIT 1 OFFSET 1) AS archivo_2,

                (SELECT a.url_archivo FROM archivos_comentarios a WHERE a.id_comentario = c.id_comentario ORDER BY a.id_archivo ASC LIMIT 1 OFFSET 2) AS archivo_3,

                (SELECT COUNT(*) FROM likes_comentario l WHERE l.id_comentario = c.id_comentario) AS total_likes,

                EXISTS(SELECT 1 FROM likes_comentario lu WHERE lu.id_comentario = c.id_comentario AND lu.id_usuario = ?) AS usuario_dio_like

                FROM comentarios c
                INNER JOIN usuarios u ON u.id_usuario = c.id_usuario
                INNER JOIN nivel_estudio n ON n.id_nivel = u.id_nivel
                WHERE c.id_publicacion = ?";

            $orden = [];
            if ($dirLikes !== null) {
                $orden[] = "total_likes " . $dirLikes;
            }
            if ($dirFecha !== null) {
                $orden[] = "c.fecha " . $dirFecha;
            }
            if (empty($orden)) {
                $orden[] = "c.fecha ASC";
            }
            // Desempate para que el orden siempre sea estable
            $orden[] = "c.id_comentario ASC";

            $sql .= " ORDER BY " . implode(", ", $orden);

            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException('Error al preparar la consulta: ' . $this->conn->error);
            }
            $stmt->bind_param("ii", $usuario, $idPublicacion);
            $stmt->execute();
            $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            return $this->armarArbol($filas);
        }

        // ---Convertir lista en arbol de respuestas---
        private function armarArbol(array $filas): array
        {
            $hijosPorPadre = [];

            foreach ($filas as $fila) {
                $fila['id_comentario']       = (int)$fila['id_comentario'];
                $fila['id_usuario']          = (int)$fila['id_usuario'];
                $fila['id_publicacion']      = (int)$fila['id_publicacion'];
                $fila['total_likes']         = (int)$fila['total_likes'];
                $fila['usuario_dio_like']    = (int)$fila['usuario_dio_like'] === 1;
                $fila['id_comentario_padre'] = $fila['id_comentario_padre'] !== null
                    ? (int)$fila['id_comentario_padre']
                    : null;

                // Comentarios eliminados o usuarios bloqueados
                $fila['eliminado'] = (int)$fila['bloquear'] === 1 || (int)$fila['bloqueo_usuario'] === 1;
                unset($fila['bloquear'], $fila['bloqueo_usuario']);

                // Agrupar comentario directo en la publicación
                $hijosPorPadre[$fila['id_comentario_padre'] ?? 0][] = $fila;
            }

            $construir = function (int $idPadre) use (&$construir, &$hijosPorPadre): array {
                $nodos = [];
                foreach ($hijosPorPadre[$idPadre] ?? [] as $fila) {
                    // Validar respuestas
                    $respuestas = $construir($fila['id_comentario']);

                    if ($fila['eliminado']) {
                        // Si no hay comentarios hijos se oculta
                        if (empty($respuestas)) {
                            continue;
                        }
                        // Si hay entonces se muestran sin informacion del autor
                        $fila = [
                            'id_comentario'       => $fila['id_comentario'],
                            'id_publicacion'      => $fila['id_publicacion'],
                            'id_comentario_padre' => $fila['id_comentario_padre'],
                            'fecha'               => $fila['fecha'],
                            'eliminado'           => true,
                            'titulo'              => null,
                            'mensaje'             => '[comentario eliminado]',
                            'id_usuario'          => null,
                            'autor'               => null,
                            'url_foto'            => null,
                            'nivel'               => null,
                            'archivo_1'           => null,
                            'archivo_2'           => null,
                            'archivo_3'           => null,
                            'total_likes'         => 0,
                            'usuario_dio_like'    => false,
                        ];
                    }

                    // Solo para mostrar u ocultar el botón Editar
                    $fila['editable'] = !$fila['eliminado'] && $this->dentroDeVentanaEdicion($fila['fecha']);

                    $fila['respuestas'] = $respuestas;
                    $nodos[] = $fila;
                }
                return $nodos;
            };

            return $construir(0);
        }
        
        //----------------------------------------------------------------------------------------------------------------------------------------------------------------------------
        //========== POST ==========
        public function hacerComentario(
            string $titulo,
            string $mensaje,
            int $usuario,
            int $publicacion,
            ?int $comentarioPadre,
            ?array $archivo1,
            ?array $archivo2,
            ?array $archivo3,
            array $extenciones
        ): int {
            // comentario directo con 0 | null
            $comentarioPadre = $comentarioPadre ?: null;

            $titulo  = trim($titulo);
            $mensaje = trim($mensaje);

            if ($mensaje === '') {
                return 5;
            }
            if (mb_strlen($titulo) > 150 || mb_strlen($mensaje) > 5000) {
                return 6;
            }
            
            $titulo = $titulo === '' ? null : $titulo;
            $validacion = $this->validarPOST($usuario, $publicacion, $comentarioPadre);

            // Si no pasa todas las validaciones
            if ($validacion !== 0) {
                return $validacion;
            }

            // Valores por defecto
            date_default_timezone_set('America/El_Salvador');
            $fecha = date('Y-m-d H:i:s');

            $this->conn->begin_transaction();
            $rutasSubidas = [];

            try {
                $sql = "INSERT INTO comentarios
                (titulo, fecha, mensaje, id_usuario, id_publicacion, id_comentario_padre) VALUES (?,?,?,?,?,?)";
                $stmt = $this->conn->prepare($sql);
                if ($stmt === false) {
                    throw new RuntimeException($this->conn->error);
                }
                $stmt->bind_param("sssiii", $titulo, $fecha, $mensaje, $usuario, $publicacion, $comentarioPadre);
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $idComentario = $this->conn->insert_id;
                $stmt->close();

                $archivos = [$archivo1, $archivo2, $archivo3];

                // Para cada archivo se guarda
                foreach ($archivos as $indice => $archivo) {
                    // Si no se envió un archivo
                    if (!is_array($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $ruta = $this->guardarDocumento($archivo, $idComentario, $indice + 1);

                    if ($ruta === false) {
                        throw new RuntimeException('Error guardando archivo ' . ($indice + 1));
                    }
                    $rutasSubidas[] = $ruta;

                    $tipoArchivo = $extenciones[$indice] ?? '';
                    $nombre = basename($ruta);

                    $sql = "INSERT INTO archivos_comentarios
                    (id_comentario, url_archivo, nombre_archivo, tipo_archivo, fecha_subida)
                    VALUES (?,?,?,?,?)";

                    $stmt = $this->conn->prepare($sql);
                    if ($stmt === false) {
                        throw new RuntimeException($this->conn->error);
                    }
                    $stmt->bind_param("issss", $idComentario, $ruta, $nombre, $tipoArchivo, $fecha);
                    if (!$stmt->execute()) {
                        throw new RuntimeException($stmt->error);
                    }
                    $stmt->close();
                }

                $this->conn->commit();

                //Notificaciones
                $notificaciones = new Notificacion($this->conn);

                //Respuesta: avisa al autor del comentario padre
                $avisado = null;
                if ($comentarioPadre !== null) {
                    try {
                        $avisado = $notificaciones->notificarRespuesta($idComentario, $comentarioPadre, $usuario);
                    } catch (Throwable $e) {
                        error_log('No se pudo crear la notificación de respuesta: ' . $e->getMessage());
                    }
                }

                //Avisa al autor de la publicacion, salvo que ya recibio el aviso de respuesta
                try {
                    $notificaciones->notificarComentario($idComentario, $publicacion, $usuario, $avisado);
                } catch (Throwable $e) {
                    error_log('No se pudo crear la notificación de comentario: ' . $e->getMessage());
                }

                return 0;

            } catch (Throwable $e) {
                $this->conn->rollback();
                // Borrar archivos físicos ya subidos
                $this->borrarArchivosFisicos($rutasSubidas);
                error_log($e->getMessage());
                return 7;
            }
        }    
        
        //Validaciones para POST
        public function validarPOST($usuario, $publicacion, $comentarioPadre){

            //validar si el usaurio existe y no este bloqueado
            $sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND bloqueo_usuario = 0";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $usuario); 
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                $stmt->close();
                return 1;
            }

            //validar si la publicación existe y no está bloqueada
            $sql = "SELECT id_publicacion FROM publicaciones WHERE id_publicacion = ? AND bloquear = 0";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $publicacion); 
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                $stmt->close();
                return 2;
            }

            //validar si el comentario padre existe
            if ($comentarioPadre !== null) {
                $sql = "SELECT id_publicacion, bloquear FROM comentarios WHERE id_comentario = ? AND bloquear = 0";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $comentarioPadre);
                $stmt->execute();
                $padre = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$padre) {
                    return 3;
                }
                if ((int)$padre['id_publicacion'] !== (int)$publicacion) {
                    return 4;
                }
                // bloquear = 0 ya está en el WHERE, así que el return 5 es redundante
            }
            
            //Si es valido
            return 0;
        }

        //Guardamos el documento en la carpeta correspondiente
        private function guardarDocumento($archivo, $idComentario, $numero): string|false{
            //Obtenemos la extencion del archivo
            $extencion = validarDocumento($archivo);

            //Si no regreso una extencion
            if ($extencion === false) {
                return false;
            }

            $directorio = __DIR__ . '/../../../documentos/comentarios/';
            $subdirectorio = '';

            if ($extencion === "pdf") {
                $subdirectorio = 'pdf/';
            }
            else if (in_array($extencion, ["jpg", "png", "webp"])) {
                $subdirectorio = 'imagenes/';
            }
            else {
                $subdirectorio = 'office/';
            }

            $directorio = __DIR__ . '/../../../documentos/comentarios/' . $subdirectorio;

            // Crear directorio si no existe...
            if (!is_dir($directorio)) {
                if (!mkdir($directorio, 0755, true) && !is_dir($directorio)) {
                    return false; // no se pudo crear el directorio
                }
            }

            $nombre = "documento_{$idComentario}_{$numero}.{$extencion}";

            $rutaFisica = $directorio . $nombre;

            if (!move_uploaded_file($archivo['tmp_name'], $rutaFisica)) {
                return false;
            }

            return "documentos/comentarios/" . $subdirectorio . $nombre;
        }

        // Borra del disco archivos guardados
        private function borrarArchivosFisicos(array $rutas): void
        {
            foreach ($rutas as $ruta) {
                $rutaFisica = __DIR__ . '/../../../' . $ruta;
                if (is_file($rutaFisica)) {
                    @unlink($rutaFisica);
                }
            }
        }

        //----------------------------------------------------------------------------------------------------------------------------------------------------------------------------
        //========== PUT ==========
        public function actualizarComentario($idComentario, $titulo, $mensaje, $usuario){

            $titulo  = trim((string)$titulo);
            $mensaje = trim((string)$mensaje);

            if ($mensaje === '') {
                return 5;
            }
            if (mb_strlen($titulo) > 150 || mb_strlen($mensaje) > 5000) {
                return 6;
            }

            $titulo = $titulo === '' ? null : $titulo;
            $validacion = $this->validarPUT($idComentario, $usuario);
            
            // Si pasa todas las validaciones
            if($validacion !== 0){
                return $validacion;
            }

            $sql = "UPDATE comentarios SET titulo = ?, mensaje = ? WHERE id_comentario = ?";
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param("ssi", $titulo, $mensaje, $idComentario);
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $stmt->close();

            return 0;
        }

        // Validar tiempo de venta de edicion
        private function dentroDeVentanaEdicion(string $fecha): bool
        {
            date_default_timezone_set('America/El_Salvador');
            $limite = new DateTime($fecha);
            $limite->modify('+1 hour');
            return new DateTime() < $limite;
        }

        //validaciones para PUT
        public function validarPUT($idComentario, $usuario){
            // 1. Comentario existe y no bloqueado
            $sql = "SELECT id_usuario, fecha FROM comentarios WHERE id_comentario = ? AND bloquear = 0";
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param("i", $idComentario);
            $stmt->execute();
            $comentario = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$comentario) {
                return 1; // comentario no existe o bloqueado
            }

            // 2. Usuario existe y no bloqueado
            $sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND bloqueo_usuario = 0";
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param("i", $usuario);
            $stmt->execute();
            $usuarioExiste = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$usuarioExiste) {
                return 2; // usuario no existe o bloqueado
            }

            // 3. ¿Es el dueño del comentario?
            if ((int)$comentario['id_usuario'] !== (int)$usuario) {
                return 3; // no es el dueño
            }

            // 4. Solo se puede editar durante 1 hora después de comentar
            if (!$this->dentroDeVentanaEdicion($comentario['fecha'])) {
                return 4; // pasó la hora
            }

            return 0;
        }

        //----------------------------------------------------------------------------------------------------------------------------------------------------------------------------
        //========== DELETE ==========
        public function eliminarComentario($idComentario, $usuario){
            $validacion = $this->validarDELETE($idComentario, $usuario);
            
            //si pasa todas las validaciones
            if($validacion !== true){
                return $validacion;
            }

            $sql = "UPDATE comentarios SET bloquear = 1 WHERE id_comentario = ?";
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            } 
            $stmt->bind_param("i", $idComentario);
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            } 
            $stmt->close();

            //Limpiar marca de comentario util
            $stmt = $this->conn->prepare("UPDATE publicaciones SET id_comentario_util = NULL WHERE id_comentario_util = ?");
            $stmt->bind_param("i", $idComentario);
            $stmt->execute();
            $stmt->close();

            try {
                (new Notificacion($this->conn))->retirarComentarioUtil((int)$idComentario);
            } catch (Throwable $e) {
                error_log('No se pudo retirar la notificación de comentario útil: ' . $e->getMessage());
            }

            return true;
        }

        //validaciones DELETE
        public function validarDELETE($idComentario, $usuario){

            // 1. Comentario existe y no bloqueado
            $sql = "SELECT id_usuario FROM comentarios WHERE id_comentario = ? AND bloquear = 0";
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param("i", $idComentario);
            $stmt->execute();
            $comentario = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$comentario) {
                return false; // comentario no existe o ya bloqueado
            }

            // 2. Usuario existe y no bloqueado
            $sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND bloqueo_usuario = 0";
            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param("i", $usuario);
            $stmt->execute();
            $usuarioExiste = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$usuarioExiste) {
                return false; // usuario no existe o bloqueado
            }

            // 3. ¿Es el dueño?
            if ((int)$comentario['id_usuario'] !== (int)$usuario) {
                return false; // no es el dueño
            }

            return true;
        }

        //----------------------------------------------------------------------------------------------------------------------------------------------------------------------------
        //========== MI ACTIVIDAD ==========
        /**
         * Filtrar comentarios visibles hechos por el usuario
         * @return array ['comentarios' => [...], 'hay_mas' => bool]
         */
        public function comentariosPorUsuario(int $idUsuario, int $limite, ?int $antesDe): array
        {
            $sql = "SELECT c.id_comentario, c.titulo, c.fecha, c.mensaje,
                           c.id_publicacion, c.id_comentario_padre,

                           p.titulo AS titulo_publicacion,
                           m.nombre AS materia,
                           up.nombre AS autor_publicacion,
                           ucp.nombre AS respuesta_a

                    FROM comentarios c
                    INNER JOIN publicaciones p ON p.id_publicacion = c.id_publicacion
                    INNER JOIN usuarios up ON up.id_usuario = p.id_usuario
                    INNER JOIN materias m ON m.id_materia = p.id_materia
                    LEFT JOIN comentarios cp ON cp.id_comentario = c.id_comentario_padre AND cp.bloquear = 0
                    LEFT JOIN usuarios ucp ON ucp.id_usuario = cp.id_usuario AND ucp.bloqueo_usuario = 0

                    WHERE c.id_usuario = ?
                      AND c.bloquear = 0
                      AND p.bloquear = 0
                      AND up.bloqueo_usuario = 0";

            $parametros = [$idUsuario];
            $tipos = "i";

            // Cursor: Paginar desde el ultimo comentario
            if ($antesDe !== null) {
                $sql .= " AND c.id_comentario < ?";
                $parametros[] = $antesDe;
                $tipos .= "i";
            }

            $sql .= " ORDER BY c.id_comentario DESC LIMIT ?";
            $parametros[] = $limite + 1; 
            $tipos .= "i";

            $stmt = $this->conn->prepare($sql);
            if ($stmt === false) {
                throw new RuntimeException($this->conn->error);
            }
            $stmt->bind_param($tipos, ...$parametros);
            $stmt->execute();
            $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $hayMas = count($filas) > $limite;
            if ($hayMas) {
                $filas = array_slice($filas, 0, $limite);
            }

            return ['comentarios' => $filas, 'hay_mas' => $hayMas];
        }

        //----------------------------------------------------------------------------------------------------------------------------------------------------------------------------
        //========== LIKES ==========
        // 0 = ok | 1 = comentario no encontrado o bloqueado | 2 = usuario no encontrado o bloqueado | 3 = ya habia dado like | 4 = comentario propio
        public function darLike(int $idComentario, int $idPublicacion, int $usuario): int {
            $comentario = $this->buscarPorID($idComentario, $idPublicacion);
            if (!$comentario) {
                return 1;
            }
            if (!$this->usuarioActivo($usuario)) {
                return 2;
            }

            date_default_timezone_set('America/El_Salvador');
            $fecha = date('Y-m-d H:i:s');

            $stmt = $this->conn->prepare("INSERT IGNORE INTO likes_comentario (id_usuario, id_comentario, fecha) VALUES (?,?,?)");
            $stmt->bind_param("iis", $usuario, $idComentario, $fecha);
            $stmt->execute();
            $nuevo = $stmt->affected_rows > 0;
            $stmt->close();

            if (!$nuevo) {
                return 3;
            }

            //Notificar al autor del comentario (si falla, el like ya quedo guardado)
            try {
                (new Notificacion($this->conn))->notificarLikeComentario($idComentario, $usuario);
            } catch (Throwable $e) {
                error_log('No se pudo crear la notificación de like: ' . $e->getMessage());
            }

            return 0;
        }

        // 0 = ok | 1 = comentario no encontrado o bloqueado | 3 = no habia dado like
        public function quitarLike(int $idComentario, int $idPublicacion, int $usuario): int {
            if (!$this->buscarPorID($idComentario, $idPublicacion)) {
                return 1;
            }

            $stmt = $this->conn->prepare("DELETE FROM likes_comentario WHERE id_usuario = ? AND id_comentario = ?");
            $stmt->bind_param("ii", $usuario, $idComentario);
            $stmt->execute();
            $borrado = $stmt->affected_rows > 0;
            $stmt->close();

            if (!$borrado) {
                return 3;
            }

            try {
                (new Notificacion($this->conn))->retirarLikeComentario($idComentario, $usuario);
            } catch (Throwable $e) {
                error_log('No se pudo retirar la notificación de like: ' . $e->getMessage());
            }

            return 0;
        }

        public function totalLikes(int $idComentario): int {
            $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM likes_comentario WHERE id_comentario = ?");
            $stmt->bind_param("i", $idComentario);
            $stmt->execute();
            $total = (int)$stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();
            return $total;
        }

        private function usuarioActivo(int $usuario): bool {
            $stmt = $this->conn->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND bloqueo_usuario = 0");
            $stmt->bind_param("i", $usuario);
            $stmt->execute();
            $existe = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            return $existe;
        }

        //========== COMENTARIO UTIL ==========
        // Devuelve la fila de la publicacion si el usuario puede decidir, o un codigo de error:
        // 2 = publicacion no encontrada o bloqueada | 3 = sin permiso | 5 = usuario no encontrado o bloqueado
        private function validarUtil(int $idPublicacion, int $usuario): array|int {
            $stmt = $this->conn->prepare("SELECT id_usuario, id_comentario_util FROM publicaciones WHERE id_publicacion = ? AND bloquear = 0");
            $stmt->bind_param("i", $idPublicacion);
            $stmt->execute();
            $publicacion = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$publicacion) {
                return 2;
            }

            $stmt = $this->conn->prepare("SELECT r.nombre FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol WHERE u.id_usuario = ? AND u.bloqueo_usuario = 0");
            $stmt->bind_param("i", $usuario);
            $stmt->execute();
            $rol = $stmt->get_result()->fetch_assoc()['nombre'] ?? null;
            $stmt->close();

            if ($rol === null) {
                return 5;
            }
            if ((int)$publicacion['id_usuario'] !== $usuario && $rol !== 'ADMINISTRADOR') {
                return 3;
            }
            return $publicacion;
        }

        // 0 = ok | 1 = comentario no encontrado o bloqueado | 2, 3, 5 = ver validarUtil | 4 = autor del comentario bloqueado
        public function marcarUtil(int $idComentario, int $idPublicacion, int $usuario): int {
            $publicacion = $this->validarUtil($idPublicacion, $usuario);
            if (!is_array($publicacion)) {
                return $publicacion;
            }

            $comentario = $this->buscarPorID($idComentario, $idPublicacion);
            if (!$comentario) {
                return 1;
            }
            if (!$this->usuarioActivo((int)$comentario['id_usuario'])) {
                return 4;
            }

            $previo = (int)($publicacion['id_comentario_util'] ?? 0);
            if ($previo === $idComentario) {
                return 0; // ya era el util
            }

            $stmt = $this->conn->prepare("UPDATE publicaciones SET id_comentario_util = ?, estado = 'RESUELTA' WHERE id_publicacion = ?");
            $stmt->bind_param("ii", $idComentario, $idPublicacion);
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $stmt->close();

            try {
                $notificaciones = new Notificacion($this->conn);
                if ($previo > 0) {
                    $notificaciones->retirarComentarioUtil($previo);
                }
                $notificaciones->notificarComentarioUtil($idComentario, $usuario);
            } catch (Throwable $e) {
                error_log('No se pudo crear la notificación de comentario útil: ' . $e->getMessage());
            }

            return 0;
        }

        // 0 = ok | 2, 3, 5 = ver validarUtil | 6 = ese comentario no es el util
        public function quitarUtil(int $idComentario, int $idPublicacion, int $usuario): int {
            $publicacion = $this->validarUtil($idPublicacion, $usuario);
            if (!is_array($publicacion)) {
                return $publicacion;
            }

            if ((int)($publicacion['id_comentario_util'] ?? 0) !== $idComentario) {
                return 6;
            }

            $stmt = $this->conn->prepare("UPDATE publicaciones SET id_comentario_util = NULL WHERE id_publicacion = ?");
            $stmt->bind_param("i", $idPublicacion);
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $stmt->close();

            try {
                (new Notificacion($this->conn))->retirarComentarioUtil($idComentario);
            } catch (Throwable $e) {
                error_log('No se pudo retirar la notificación de comentario útil: ' . $e->getMessage());
            }

            return 0;
        }
    }