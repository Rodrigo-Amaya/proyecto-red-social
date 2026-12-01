<?php

function seedComentarios(mysqli $conn): void
{
    // ---------- Usuario bloqueado (para probar ese caso del árbol) ----------
    $correoBloqueado = 'bloqueado@prueba.com';

    $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ? LIMIT 1");
    $stmt->bind_param("s", $correoBloqueado);
    $stmt->execute();
    $existe = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existe) {
        $stmt = $conn->prepare("UPDATE usuarios SET bloqueo_usuario = 1 WHERE id_usuario = ?");
        $idExistente = (int)$existe['id_usuario'];
        $stmt->bind_param("i", $idExistente);
        $stmt->execute();
        $stmt->close();
    } else {
        $nombre = 'Usuario Bloqueado';
        $hash = password_hash('Prueba123*', PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO usuarios (nombre, correo, contrasena, id_rol, id_nivel, url_foto, bloqueo_usuario)
             SELECT ?, ?, ?, r.id_rol, n.id_nivel, '', 1
             FROM roles r, nivel_estudio n
             WHERE r.nombre = 'ESTUDIANTE' AND n.nombre = 'Primaria'"
        );
        $stmt->bind_param("sss", $nombre, $correoBloqueado, $hash);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            throw new Exception("No se pudo crear el usuario bloqueado (revisa roles y niveles de estudio).");
        }
        $stmt->close();
    }

    // ---------- Comentarios ----------
    // "clave" identifica el comentario dentro de este arreglo; "padre" referencia la clave de otro.
    $comentarios = [
        // ===== Publicación A  =====
        ["clave" => 'a1', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'carlos.hernandez@prueba.com', "padre" => null,
         "fecha" => '2026-11-01 09:30:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Busca dos numeros que multipliquen el termino independiente y sumen el coeficiente de x.'],
        ["clave" => 'a1a', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'ana.martinez@prueba.com', "padre" => 'a1',
         "fecha" => '2026-11-01 09:45:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias! Y si el coeficiente de x al cuadrado no es 1, como cambia el metodo?'],
        ["clave" => 'a1a1', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'roberto.flores@prueba.com', "padre" => 'a1a',
         "fecha" => '2026-11-01 10:00:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Ahi conviene multiplicar y dividir por ese coeficiente, o usar la formula general directamente.'],
        ["clave" => 'a1a1a', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'lucia.ramirez@prueba.com', "padre" => 'a1a1',
         "fecha" => '2026-11-01 10:20:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'A mi me resulta mas facil la formula general, siempre funciona.'],
        ["clave" => 'a1a1a1', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'ana.martinez@prueba.com', "padre" => 'a1a1a',
         "fecha" => '2026-11-01 10:35:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Voy a practicar con las dos y comparo resultados.'],
        ["clave" => 'a2', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'roberto.flores@prueba.com', "padre" => null,
         "fecha" => '2026-11-01 11:00:00', "titulo" => 'Resumen del metodo', "bloquear" => 0,
         "mensaje" => 'Pasos: 1) igualar a cero, 2) factorizar, 3) igualar cada factor a cero y despejar.'],
        ["clave" => 'a3', "pub" => 'Ayuda con ecuaciones cuadraticas', "correo" => 'lucia.ramirez@prueba.com', "padre" => null,
         "fecha" => '2026-11-01 12:00:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Si quieres ejercicios para practicar, puedo compartirte algunos.'],

        // ===== Publicación B: casos especiales =====
        ["clave" => 'b1', "pub" => 'Diferencia entre while y for', "correo" => 'roberto.flores@prueba.com', "padre" => null,
         "fecha" => '2026-11-02 10:30:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa for cuando sabes cuantas veces repetir, y while cuando depende de una condicion.'],
        // Eliminado CON respuestas: debe verse como "[comentario eliminado]"
        ["clave" => 'b2', "pub" => 'Diferencia entre while y for', "correo" => 'carlos.hernandez@prueba.com', "padre" => null,
         "fecha" => '2026-11-02 11:00:00', "titulo" => null, "bloquear" => 1,
         "mensaje" => 'Este comentario fue eliminado por su autor.'],
        ["clave" => 'b2a', "pub" => 'Diferencia entre while y for', "correo" => 'lucia.ramirez@prueba.com', "padre" => 'b2',
         "fecha" => '2026-11-02 11:15:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Estoy de acuerdo con lo que decia, aunque ya no se pueda ver.'],
        // Eliminado SIN respuestas: debe ocultarse
        ["clave" => 'b3', "pub" => 'Diferencia entre while y for', "correo" => 'ana.martinez@prueba.com', "padre" => null,
         "fecha" => '2026-11-02 12:00:00', "titulo" => null, "bloquear" => 1,
         "mensaje" => 'Comentario eliminado sin respuestas.'],
        // De usuario bloqueado, CON respuestas: debe verse como "[comentario eliminado]"
        ["clave" => 'b4', "pub" => 'Diferencia entre while y for', "correo" => $correoBloqueado, "padre" => null,
         "fecha" => '2026-11-02 13:00:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Comentario de un usuario que luego fue bloqueado.'],
        ["clave" => 'b4a', "pub" => 'Diferencia entre while y for', "correo" => 'roberto.flores@prueba.com', "padre" => 'b4',
         "fecha" => '2026-11-02 13:20:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Respuesta a un comentario cuyo autor esta bloqueado.'],

        ["clave" => 'p2_1', "pub" => 'Dudas sobre fotosintesis', "correo" => 'roberto.flores@prueba.com', "padre" => null,
         "fecha" => '2026-11-01 19:46:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Las plantas capturan la luz con la clorofila en los cloroplastos y la usan para transformar CO2 y agua en glucosa, liberando oxigeno.'],
        ["clave" => 'p2_1a', "pub" => 'Dudas sobre fotosintesis', "correo" => 'carlos.hernandez@prueba.com', "padre" => 'p2_1',
         "fecha" => '2026-11-02 01:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias profe, ya lo entendi.'],
        // ===== Diferencia entre while y for =====
        ["clave" => 'p3_1', "pub" => 'Diferencia entre while y for', "correo" => 'leonel.castillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-03 11:10:00', "titulo" => 'Ejemplo', "bloquear" => 0,
         "mensaje" => 'Usa for cuando sabes cuantas veces repetir. Usa while cuando depende de una condicion, por ejemplo pedir una contrasena hasta que sea correcta.'],
        // ===== Ejercicio de caida libre =====
        ["clave" => 'p4_1', "pub" => 'Ejercicio de caida libre', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-02 20:16:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa t = raiz(2h/g) = raiz(40/9.8), aproximadamente 2.02 segundos.'],
        // ===== Como organizar mi tiempo de estudio =====
        ["clave" => 'p5_1', "pub" => 'Como organizar mi tiempo de estudio', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-04 03:54:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Funciona la tecnica Pomodoro y planificar la semana por bloques con descansos.'],
        ["clave" => 'p5_1a', "pub" => 'Como organizar mi tiempo de estudio', "correo" => 'leonel.castillo@prueba.com', "padre" => 'p5_1',
         "fecha" => '2026-11-04 06:10:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, la voy a probar.'],
        // ===== Uso del present perfect =====
        ["clave" => 'p6_1', "pub" => 'Uso del present perfect', "correo" => 'andrea.castillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-04 07:11:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa present perfect para experiencias o acciones sin tiempo exacto (I have visited Mexico). Usa past simple con un tiempo terminado (I visited Mexico in 2020).'],
        // ===== Como funciona un JOIN en SQL =====
        ["clave" => 'p7_1', "pub" => 'Como funciona un JOIN en SQL', "correo" => 'jose.portillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-05 03:38:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'INNER JOIN solo trae las filas que coinciden en ambas tablas. LEFT JOIN trae todo de la tabla izquierda y NULL cuando no hay coincidencia. Ejemplo: clientes y pedidos.'],
        // ===== Causas de la independencia de Centroamerica =====
        ["clave" => 'p8_1', "pub" => 'Causas de la independencia de Centroamerica', "correo" => 'luis.alvarado@prueba.com', "padre" => null,
         "fecha" => '2026-11-04 19:27:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Causas: la influencia de la Ilustracion, la independencia de Estados Unidos y Francia, la crisis del imperio espanol y el descontento criollo.'],
        ["clave" => 'p8_1a', "pub" => 'Causas de la independencia de Centroamerica', "correo" => 'lucia.ramirez@prueba.com', "padre" => 'p8_1',
         "fecha" => '2026-11-05 14:44:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, justo lo que necesitaba.'],
        // ===== Balanceo de ecuaciones quimicas =====
        ["clave" => 'p9_1', "pub" => 'Balanceo de ecuaciones quimicas', "correo" => 'mario.guzman@prueba.com', "padre" => null,
         "fecha" => '2026-11-05 11:36:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'CH4 + 2O2 -> CO2 + 2H2O. Balancea primero el C, luego el H y al final el O.'],
        // ===== Media, mediana y moda =====
        ["clave" => 'p10_1', "pub" => 'Media, mediana y moda', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-06 01:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa la mediana cuando hay valores extremos, como salarios o precios de casas, porque la media se distorsiona.'],
        // ===== Normalizacion hasta tercera forma normal =====
        ["clave" => 'p11_1', "pub" => 'Normalizacion hasta tercera forma normal', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-06 18:10:00', "titulo" => 'Explicacion', "bloquear" => 0,
         "mensaje" => 'Separa en tablas: clientes, pedidos y detalle_pedido. Para 3FN, cada dato que no es clave debe depender solo de la clave primaria, sin dependencias transitivas.'],
        ["clave" => 'p11_2', "pub" => 'Normalizacion hasta tercera forma normal', "correo" => 'jose.portillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-07 11:39:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Dibuja primero el diagrama entidad-relacion, ayuda mucho antes de normalizar.'],
        // ===== Como reducir el plastico en mi colegio =====
        ["clave" => 'p12_1', "pub" => 'Como reducir el plastico en mi colegio', "correo" => 'gabriela.cruz@prueba.com', "padre" => null,
         "fecha" => '2026-11-07 06:16:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Propongan botellas reutilizables, puntos de reciclaje en las aulas y que la cafeteria use envases retornables.'],
        // ===== Como leer una partitura basica =====
        ["clave" => 'p13_1', "pub" => 'Como leer una partitura basica', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-06 21:49:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Las lineas del pentagrama se cuentan de abajo hacia arriba. Con clave de sol, las notas en las lineas son Mi, Sol, Si, Re y Fa.'],
        // ===== Diferencia entre mision y vision =====
        ["clave" => 'p14_1', "pub" => 'Diferencia entre mision y vision', "correo" => 'gabriela.cruz@prueba.com', "padre" => null,
         "fecha" => '2026-11-07 23:17:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'La mision dice quienes somos y que hacemos hoy. La vision es lo que queremos llegar a ser en el futuro.'],
        // ===== Diferencia entre sujeto y predicado =====
        ["clave" => 'p15_1', "pub" => 'Diferencia entre sujeto y predicado', "correo" => 'marta.escobar@prueba.com', "padre" => null,
         "fecha" => '2026-11-08 01:35:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'El sujeto es de quien se habla y el predicado dice lo que hace o es. En Maria canta en el coro: sujeto = Maria, predicado = canta en el coro.'],
        // ===== Centrar un div con CSS =====
        ["clave" => 'p16_1', "pub" => 'Centrar un div con CSS', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-08 16:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa flexbox en el contenedor: display: flex; justify-content: center; align-items: center; y dale una altura, por ejemplo 100vh.'],
        ["clave" => 'p16_1a', "pub" => 'Centrar un div con CSS', "correo" => 'jose.portillo@prueba.com', "padre" => 'p16_1',
         "fecha" => '2026-11-09 16:36:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Asi funciono, gracias!'],
        ["clave" => 'p16_1a1', "pub" => 'Centrar un div con CSS', "correo" => 'patricia.lopez@prueba.com', "padre" => 'p16_1a',
         "fecha" => '2026-11-10 02:13:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Con grid tambien: display: grid; place-items: center;'],
        ["clave" => 'p16_1a1a', "pub" => 'Centrar un div con CSS', "correo" => 'jose.portillo@prueba.com', "padre" => 'p16_1a1',
         "fecha" => '2026-11-10 17:49:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Con grid me funciono igual, gracias!'],
        // ===== Por que se independizo Centroamerica en 1821? =====
        ["clave" => 'p17_1', "pub" => 'Por que se independizo Centroamerica en 1821?', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 02:39:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Hubo varias causas: la crisis del imperio espanol tras la invasion napoleonica, las ideas de la Ilustracion y el descontento criollo por los privilegios de los peninsulares.'],
        // ===== Calentamiento antes de hacer ejercicio =====
        ["clave" => 'p18_1', "pub" => 'Calentamiento antes de hacer ejercicio', "correo" => 'mario.guzman@prueba.com', "padre" => null,
         "fecha" => '2026-11-08 18:47:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Calienta entre 5 y 10 minutos: movilidad de articulaciones, trote suave y estiramientos dinamicos. Reduce el riesgo de lesiones.'],
        ["clave" => 'p18_1a', "pub" => 'Calentamiento antes de hacer ejercicio', "correo" => 'karen.solis@prueba.com', "padre" => 'p18_1',
         "fecha" => '2026-11-09 18:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, hoy lo probe en la cancha.'],
        ["clave" => 'p18_1a1', "pub" => 'Calentamiento antes de hacer ejercicio', "correo" => 'camila.ortiz@prueba.com', "padre" => 'p18_1a',
         "fecha" => '2026-11-10 12:49:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Yo tambien hago saltos de tijera antes de jugar.'],
        // ===== Cuales son los estados de la materia? =====
        ["clave" => 'p19_1', "pub" => 'Cuales son los estados de la materia?', "correo" => 'sofia.hernandez@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 01:01:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Son solido, liquido y gaseoso. Ejemplos: hielo, agua y vapor de agua. Existe tambien el plasma.'],
        // ===== Diferencia entre etica y moral =====
        ["clave" => 'p20_1', "pub" => 'Diferencia entre etica y moral', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 01:34:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Etica es la reflexion filosofica sobre lo bueno y lo correcto; moral es el conjunto de normas y costumbres de una sociedad. Para etica puedes citar a Aristoteles.'],
        // ===== Diferencia entre democracia y dictadura =====
        ["clave" => 'p21_1', "pub" => 'Diferencia entre democracia y dictadura', "correo" => 'marta.escobar@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 14:50:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'En la democracia el poder viene del pueblo mediante elecciones libres y hay division de poderes. En la dictadura el poder se concentra en una persona o grupo sin elecciones libres. Puedes comparar por libertades y participacion.'],
        ["clave" => 'p21_1a', "pub" => 'Diferencia entre democracia y dictadura', "correo" => 'diego.martinez@prueba.com', "padre" => 'p21_1',
         "fecha" => '2026-11-10 05:13:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, me sirve para la introduccion.'],
        // ===== Que es la inflacion y como afecta =====
        ["clave" => 'p22_1', "pub" => 'Que es la inflacion y como afecta', "correo" => 'gabriela.cruz@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 22:57:00', "titulo" => 'Recomendacion', "bloquear" => 0,
         "mensaje" => 'Es el aumento generalizado de precios. Con inflacion tu dinero compra menos. Ejemplo: si el pan sube de 0.25 a 0.30, necesitas mas dinero para comprar lo mismo.'],
        ["clave" => 'p22_1a', "pub" => 'Que es la inflacion y como afecta', "correo" => 'daniela.flores@prueba.com', "padre" => 'p22_1',
         "fecha" => '2026-11-10 01:35:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, me ayudo el ejemplo del pan.'],
        ["clave" => 'p22_1a1', "pub" => 'Que es la inflacion y como afecta', "correo" => 'ana.beltran@prueba.com', "padre" => 'p22_1a',
         "fecha" => '2026-11-11 00:39:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'El IPC mide la inflacion siguiendo el precio de una canasta de bienes.'],
        // ===== Mecanismo de accion de los AINEs =====
        ["clave" => 'p23_1', "pub" => 'Mecanismo de accion de los AINEs', "correo" => 'elena.vasquez@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 22:40:00', "titulo" => 'Explicacion', "bloquear" => 0,
         "mensaje" => 'Inhiben la COX y disminuyen las prostaglandinas (dolor, fiebre e inflamacion). La COX-1 protege la mucosa gastrica, por eso su bloqueo causa efectos adversos gastricos.'],
        // ===== Que diferencia hay entre RAM y disco duro? =====
        ["clave" => 'p24_1', "pub" => 'Que diferencia hay entre RAM y disco duro?', "correo" => 'jose.portillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-09 20:50:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'La RAM es memoria temporal y rapida: guarda lo que usas ahora y se borra al apagar. El disco duro guarda tus archivos de forma permanente.'],
        ["clave" => 'p24_2', "pub" => 'Que diferencia hay entre RAM y disco duro?', "correo" => 'andrea.castillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-10 02:16:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Una analogia: la RAM es tu escritorio y el disco duro es el archivero.'],
        // ===== Que es la huella de carbono =====
        ["clave" => 'p25_1', "pub" => 'Que es la huella de carbono', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-10 19:52:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Es la cantidad de gases de efecto invernadero que genera una persona o actividad. Se reduce usando transporte publico, ahorrando energia y consumiendo productos locales.'],
        // ===== Circulacion mayor y menor =====
        ["clave" => 'p26_1', "pub" => 'Circulacion mayor y menor', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-10 12:02:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Circulacion menor: del ventriculo derecho a los pulmones por la arteria pulmonar y regresa oxigenada a la auricula izquierda. Mayor: del ventriculo izquierdo a todo el cuerpo por la aorta y regresa por las venas cavas a la auricula derecha.'],
        // ===== Como hacer un presupuesto mensual =====
        ["clave" => 'p27_1', "pub" => 'Como hacer un presupuesto mensual', "correo" => 'jose.portillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-10 17:28:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Anota tus ingresos y repartelos con la regla 50/30/20: 50 por ciento necesidades, 30 deseos y 20 ahorro.'],
        // ===== Resistencia para un LED =====
        ["clave" => 'p28_1', "pub" => 'Resistencia para un LED', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-10 18:31:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'R = (9 - 2) / 0.02 = 350 ohms. Usa 360 o 390 ohms, que son valores comerciales.'],
        ["clave" => 'p28_1a', "pub" => 'Resistencia para un LED', "correo" => 'kevin.menjivar@prueba.com', "padre" => 'p28_1',
         "fecha" => '2026-11-11 10:38:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, usare la de 390 ohms.'],
        // ===== Como funciona la fotosintesis, resumen =====
        ["clave" => 'p29_1', "pub" => 'Como funciona la fotosintesis, resumen', "correo" => 'daniela.flores@prueba.com', "padre" => null,
         "fecha" => '2026-11-11 22:05:00', "titulo" => 'Explicacion', "bloquear" => 0,
         "mensaje" => 'Las plantas absorben luz, agua y CO2; en los cloroplastos producen glucosa y liberan oxigeno. Formula: 6CO2 + 6H2O + luz -> C6H12O6 + 6O2.'],
        // ===== Causas de la Primera Guerra Mundial =====
        ["clave" => 'p30_1', "pub" => 'Causas de la Primera Guerra Mundial', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-11 14:58:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Causas: el sistema de alianzas, el militarismo, el imperialismo y el nacionalismo. El detonante fue el asesinato del archiduque Francisco Fernando en 1914.'],
        // ===== Como crear contrasenas seguras =====
        ["clave" => 'p31_1', "pub" => 'Como crear contrasenas seguras', "correo" => 'elena.vasquez@prueba.com', "padre" => null,
         "fecha" => '2026-11-11 17:08:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa minimo 12 caracteres, mezcla mayusculas, minusculas, numeros y simbolos, y no repitas la misma en varias cuentas. Un gestor de contrasenas ayuda.'],
        // ===== Diversificacion de portafolio para principiantes =====
        ["clave" => 'p32_1', "pub" => 'Diversificacion de portafolio para principiantes', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-12 08:45:00', "titulo" => 'Recomendacion', "bloquear" => 0,
         "mensaje" => 'Con ese monto, un fondo indexado diversificado es lo mas simple y barato. Las acciones individuales requieren mas estudio y concentran riesgo. No es asesoria financiera personalizada.'],
        // ===== Como medir correctamente la presion arterial =====
        ["clave" => 'p33_1', "pub" => 'Como medir correctamente la presion arterial', "correo" => 'andrea.castillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-12 22:02:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Paciente sentado y en reposo 5 minutos, brazo a la altura del corazon, manguito bien ajustado, sin hablar, y toma dos lecturas.'],
        // ===== Como hacer un analisis FODA =====
        ["clave" => 'p34_1', "pub" => 'Como hacer un analisis FODA', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-12 17:33:00', "titulo" => 'Resumen', "bloquear" => 0,
         "mensaje" => 'Fortalezas y Debilidades son internas (ubicacion, calidad del cafe). Oportunidades y Amenazas son externas (competencia, precios, tendencias).'],
        // ===== Colores primarios y secundarios =====
        ["clave" => 'p35_1', "pub" => 'Colores primarios y secundarios', "correo" => 'sofia.hernandez@prueba.com', "padre" => null,
         "fecha" => '2026-11-12 16:39:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Primarios: rojo, azul y amarillo. Secundarios: naranja (rojo + amarillo), verde (azul + amarillo) y violeta (rojo + azul).'],
        // ===== Equilibrio de oferta y demanda =====
        ["clave" => 'p36_1', "pub" => 'Equilibrio de oferta y demanda', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-13 08:34:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Si sube el petroleo aumentan los costos del transporte, la curva de oferta se desplaza a la izquierda, el precio de equilibrio sube y la cantidad baja.'],
        // ===== Ley de Ohm en circuito en serie =====
        ["clave" => 'p37_1', "pub" => 'Ley de Ohm en circuito en serie', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-13 09:17:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Revisa la tolerancia de las resistencias (5 por ciento) y la resistencia interna de la fuente. En serie solo se suman: Rtotal = R1 + R2 + R3 e I = V / Rtotal. Diferencias pequenas son normales.'],
        // ===== Que hace el protocolo DHCP =====
        ["clave" => 'p38_1', "pub" => 'Que hace el protocolo DHCP', "correo" => 'andrea.castillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-14 07:34:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'DHCP asigna automaticamente IP, mascara, puerta de enlace y DNS cuando un equipo se conecta. Sigue 4 pasos: Discover, Offer, Request y Acknowledge.'],
        // ===== Calculo de goteo de suero =====
        ["clave" => 'p39_1', "pub" => 'Calculo de goteo de suero', "correo" => 'laura.quintanilla@prueba.com', "padre" => null,
         "fecha" => '2026-11-14 17:07:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gotas por minuto = (500 ml x 20 gotas/ml) / 240 min = 41.7, es decir unas 42 gotas por minuto.'],
        ["clave" => 'p39_1a', "pub" => 'Calculo de goteo de suero', "correo" => 'andrea.castillo@prueba.com', "padre" => 'p39_1',
         "fecha" => '2026-11-15 03:22:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Correcto, coincide con mi guia.'],
        // ===== Como hacer sombras con lapiz =====
        ["clave" => 'p40_1', "pub" => 'Como hacer sombras con lapiz', "correo" => 'mario.guzman@prueba.com', "padre" => null,
         "fecha" => '2026-11-13 23:06:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Marca zonas de luz, sombra y media tonalidad. Usa un lapiz 2B para las sombras y difumina con un papel. A tu dibujo le falta contraste.'],
        // ===== Aprendizaje supervisado vs no supervisado =====
        ["clave" => 'p41_1', "pub" => 'Aprendizaje supervisado vs no supervisado', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-14 22:29:00', "titulo" => 'Paso a paso', "bloquear" => 0,
         "mensaje" => 'En el supervisado los datos tienen etiquetas (clasificar correos como spam o no spam). En el no supervisado no hay etiquetas y se buscan patrones, como agrupar clientes por comportamiento.'],
        // ===== Fetch devuelve error CORS =====
        ["clave" => 'p42_1', "pub" => 'Fetch devuelve error CORS', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-14 22:46:00', "titulo" => 'Resumen', "bloquear" => 0,
         "mensaje" => 'Tu API debe enviar el encabezado Access-Control-Allow-Origin. En PHP usa header() al inicio del script. En produccion limita el origen en vez de permitir todos.'],
        ["clave" => 'p42_1a', "pub" => 'Fetch devuelve error CORS', "correo" => 'patricia.lopez@prueba.com', "padre" => 'p42_1',
         "fecha" => '2026-11-15 05:07:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Agregue el header y ya conecta. Gracias.'],
        // ===== Como hacer una tabla en Word =====
        ["clave" => 'p43_1', "pub" => 'Como hacer una tabla en Word', "correo" => 'jose.portillo@prueba.com', "padre" => null,
         "fecha" => '2026-11-15 22:38:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Selecciona las celdas, clic derecho y elige Combinar celdas. Tambien esta en la pestana Disposicion de tabla.'],
        ["clave" => 'p43_1a', "pub" => 'Como hacer una tabla en Word', "correo" => 'diego.martinez@prueba.com', "padre" => 'p43_1',
         "fecha" => '2026-11-16 03:13:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Funciono, gracias!'],
        // ===== Diferencia entre clima y tiempo atmosferico =====
        ["clave" => 'p44_1', "pub" => 'Diferencia entre clima y tiempo atmosferico', "correo" => 'marta.escobar@prueba.com', "padre" => null,
         "fecha" => '2026-11-17 07:59:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'El tiempo es el estado de la atmosfera en un momento y lugar (hoy llueve). El clima es el promedio de ese comportamiento durante muchos anos.'],
        // ===== Transistor como interruptor =====
        ["clave" => 'p45_1', "pub" => 'Transistor como interruptor', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-16 17:59:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Falta una resistencia de base (alrededor de 1k) entre el pin del Arduino y la base del transistor, y un diodo en paralelo con el rele para proteger de picos.'],
        ["clave" => 'p45_1a', "pub" => 'Transistor como interruptor', "correo" => 'andrea.castillo@prueba.com', "padre" => 'p45_1',
         "fecha" => '2026-11-17 08:00:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Agregue la resistencia y el diodo, ya funciona.'],
        // ===== Como sumar fracciones con diferente denominador? =====
        ["clave" => 'p46_1', "pub" => 'Como sumar fracciones con diferente denominador?', "correo" => 'sofia.hernandez@prueba.com', "padre" => null,
         "fecha" => '2026-11-16 15:00:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Busca un denominador comun. Para 1/2 + 1/3 usa 6: 1/2 = 3/6 y 1/3 = 2/6. Sumas los de arriba y queda 5/6.'],
        ["clave" => 'p46_1a', "pub" => 'Como sumar fracciones con diferente denominador?', "correo" => 'camila.ortiz@prueba.com', "padre" => 'p46_1',
         "fecha" => '2026-11-17 09:28:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, ya entendi. Y si fueran 1/4 + 1/6?'],
        ["clave" => 'p46_1a1', "pub" => 'Como sumar fracciones con diferente denominador?', "correo" => 'sofia.hernandez@prueba.com', "padre" => 'p46_1a',
         "fecha" => '2026-11-18 03:12:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Usa 12 como denominador comun: 3/12 + 2/12 = 5/12.'],
        // ===== Como factorizar x2 + 5x + 6 =====
        ["clave" => 'p47_1', "pub" => 'Como factorizar x2 + 5x + 6', "correo" => 'jorge.alvarenga@prueba.com', "padre" => null,
         "fecha" => '2026-11-17 12:44:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Busca dos numeros que sumen 5 y multipliquen 6: son 2 y 3. Entonces x2 + 5x + 6 = (x+2)(x+3). Si multiplicas de nuevo, te da la expresion original.'],
        // ===== Que es el imperativo categorico de Kant =====
        ["clave" => 'p48_1', "pub" => 'Que es el imperativo categorico de Kant', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-17 18:41:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Actua solo segun una regla que pudieras querer que todos siguieran. Ejemplo: mentir para salir de un problema no se puede universalizar, porque si todos mintieran nadie confiaria.'],
        ["clave" => 'p48_2', "pub" => 'Que es el imperativo categorico de Kant', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-17 20:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Puedes contrastarlo con el utilitarismo para darle mas contexto a tu clase.'],
        // ===== Escala mayor y como se construye =====
        ["clave" => 'p49_1', "pub" => 'Escala mayor y como se construye', "correo" => 'patricia.lopez@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 14:19:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Tonos y semitonos: T T S T T T S. Do mayor: Do Re Mi Fa Sol La Si Do. Sol mayor lleva Fa sostenido.'],
        // ===== Como armar un modelo Canvas =====
        ["clave" => 'p50_1', "pub" => 'Como armar un modelo Canvas', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 02:00:00', "titulo" => 'Explicacion', "bloquear" => 0,
         "mensaje" => 'Empieza por segmentos de clientes y propuesta de valor, luego canales, relaciones, ingresos, recursos, actividades, socios y costos. Tu borrador va bien, falta detallar las fuentes de ingreso.'],
        // ===== Etapas del desarrollo de Piaget =====
        ["clave" => 'p51_1', "pub" => 'Etapas del desarrollo de Piaget', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 17:09:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Las etapas son sensoriomotora (0-2 anos), preoperacional (2-7), operaciones concretas (7-11) y operaciones formales (11 en adelante).'],
        ["clave" => 'p51_1a', "pub" => 'Etapas del desarrollo de Piaget', "correo" => 'laura.quintanilla@prueba.com', "padre" => 'p51_1',
         "fecha" => '2026-11-18 20:20:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Perfecto, lo agregue a mis apuntes.'],
        // ===== Metodo de elementos finitos: refinamiento de malla =====
        ["clave" => 'p52_1', "pub" => 'Metodo de elementos finitos: refinamiento de malla', "correo" => 'ricardo.campos@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 00:51:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'En esquinas agudas hay singularidades y la tension no converge. Usa refinamiento local y revisa si debes redondear la esquina como en la pieza real.'],
        // ===== Revision de carta formal en ingles =====
        ["clave" => 'p53_1', "pub" => 'Revision de carta formal en ingles', "correo" => 'patricia.lopez@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 15:05:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Esta bien estructurada. Cambia I want to apply por I am writing to apply for y cierra con Yours faithfully si no conoces el nombre del destinatario.'],
        // ===== Asiento contable por compra al credito =====
        ["clave" => 'p54_1', "pub" => 'Asiento contable por compra al credito', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 09:46:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Debito a Inventario (mercaderia) 1500 y credito a Cuentas por pagar 1500.'],
        ["clave" => 'p54_1a', "pub" => 'Asiento contable por compra al credito', "correo" => 'gabriela.cruz@prueba.com', "padre" => 'p54_1',
         "fecha" => '2026-11-18 18:57:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Entendido, gracias.'],
        // ===== Sobreajuste en red neuronal pequena =====
        ["clave" => 'p55_1', "pub" => 'Sobreajuste en red neuronal pequena', "correo" => 'elena.vasquez@prueba.com', "padre" => null,
         "fecha" => '2026-11-18 14:34:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Es sobreajuste. Prueba dropout, regularizacion L2, mas datos o early stopping, y reduce el numero de neuronas.'],
        ["clave" => 'p55_1a', "pub" => 'Sobreajuste en red neuronal pequena', "correo" => 'miguel.arevalo@prueba.com', "padre" => 'p55_1',
         "fecha" => '2026-11-19 06:13:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Con dropout de 0.3 la diferencia bajo a 8 puntos. Gracias.'],
        ["clave" => 'p55_1a1', "pub" => 'Sobreajuste en red neuronal pequena', "correo" => 'ana.beltran@prueba.com', "padre" => 'p55_1a',
         "fecha" => '2026-11-19 06:46:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Tambien revisa que no haya fuga de datos entre entrenamiento y validacion.'],
        ["clave" => 'p55_1a1a', "pub" => 'Sobreajuste en red neuronal pequena', "correo" => 'miguel.arevalo@prueba.com', "padre" => 'p55_1a1',
         "fecha" => '2026-11-19 18:30:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Revise y no hay fuga, pero si ayudo el early stopping.'],
        // ===== Activo corriente vs no corriente =====
        ["clave" => 'p56_1', "pub" => 'Activo corriente vs no corriente', "correo" => 'gabriela.cruz@prueba.com', "padre" => null,
         "fecha" => '2026-11-19 04:10:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Corriente: se convierte en efectivo en menos de un ano (caja, cuentas por cobrar). No corriente: dura mas de un ano (edificios, maquinaria).'],
        // ===== Diferencia entre mitosis y meiosis =====
        ["clave" => 'p57_1', "pub" => 'Diferencia entre mitosis y meiosis', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-20 04:58:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'La mitosis da 2 celulas identicas en una sola division. La meiosis da 4 celulas haploides distintas en dos divisiones, y en la profase I ocurre el entrecruzamiento. Con eso completa tu cuadro.'],
        ["clave" => 'p57_1a', "pub" => 'Diferencia entre mitosis y meiosis', "correo" => 'daniela.flores@prueba.com', "padre" => 'p57_1',
         "fecha" => '2026-11-21 02:21:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Genial, ya complete el cuadro. Gracias.'],
        // ===== Calculo de vigas simplemente apoyadas =====
        ["clave" => 'p58_1', "pub" => 'Calculo de vigas simplemente apoyadas', "correo" => 'elena.vasquez@prueba.com', "padre" => null,
         "fecha" => '2026-11-20 20:38:00', "titulo" => 'Ejemplo', "bloquear" => 0,
         "mensaje" => 'Reacciones: 10 kN en cada apoyo (5 x 4 / 2). Momento maximo al centro: wL2/8 = 5 x 16 / 8 = 10 kN.m. El diagrama de momento es una parabola.'],
        ["clave" => 'p58_1a', "pub" => 'Calculo de vigas simplemente apoyadas', "correo" => 'roberto.funes@prueba.com', "padre" => 'p58_1',
         "fecha" => '2026-11-21 04:56:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, el momento coincide con mi resultado.'],
        // ===== Como hacer una buena exposicion oral =====
        ["clave" => 'p59_1', "pub" => 'Como hacer una buena exposicion oral', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-20 01:55:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Ensaya frente a un espejo, estructura la charla en introduccion, desarrollo y cierre, y respira antes de empezar.'],
        // ===== Integral por partes de x por e^x =====
        ["clave" => 'p60_1', "pub" => 'Integral por partes de x por e^x', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-20 17:16:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Elige u = x porque al derivar se simplifica, y dv = e^x dx. Resulta x e^x - e^x + C = e^x (x - 1) + C.'],
        ["clave" => 'p60_1a', "pub" => 'Integral por partes de x por e^x', "correo" => 'roberto.funes@prueba.com', "padre" => 'p60_1',
         "fecha" => '2026-11-20 19:09:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Gracias, no me salia el paso final.'],
        // ===== Como calcular la desviacion estandar =====
        ["clave" => 'p61_1', "pub" => 'Como calcular la desviacion estandar', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-21 08:47:00', "titulo" => 'Resumen', "bloquear" => 0,
         "mensaje" => 'Si es muestra, divide entre n-1 (desviacion estandar muestral). Divides entre n solo si tienes toda la poblacion.'],
        ["clave" => 'p61_1a', "pub" => 'Como calcular la desviacion estandar', "correo" => 'carlos.mejia@prueba.com', "padre" => 'p61_1',
         "fecha" => '2026-11-21 19:21:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Perfecto, era n-1 porque es muestra.'],
        ["clave" => 'p61_1a1', "pub" => 'Como calcular la desviacion estandar', "correo" => 'roberto.funes@prueba.com', "padre" => 'p61_1a',
         "fecha" => '2026-11-22 13:38:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'En Excel usa DESVEST.M para muestra y DESVEST.P para poblacion.'],
        // ===== Diferencia entre lista y tupla en Python =====
        ["clave" => 'p62_1', "pub" => 'Diferencia entre lista y tupla en Python', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-20 21:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'La lista es mutable (puedes cambiar sus elementos) y la tupla no. Usa tuplas para datos fijos, como coordenadas.'],
        // ===== Calculo de molaridad de una solucion =====
        ["clave" => 'p63_1', "pub" => 'Calculo de molaridad de una solucion', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-21 11:36:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Convierte a litros: 500 ml = 0.5 L. Moles de NaCl = 20 g / 58.44 g/mol = 0.342 mol. Molaridad = 0.342 / 0.5 = 0.68 M.'],
        // ===== Dolo vs culpa en derecho penal =====
        ["clave" => 'p64_1', "pub" => 'Dolo vs culpa en derecho penal', "correo" => 'ricardo.campos@prueba.com', "padre" => null,
         "fecha" => '2026-11-20 20:02:00', "titulo" => 'Resumen', "bloquear" => 0,
         "mensaje" => 'Hay dolo cuando el autor conoce y quiere el resultado. En la culpa el resultado no es querido pero se produce por imprudencia, negligencia o impericia.'],
        // ===== Como subnetear una red 192.168.1.0/24 =====
        ["clave" => 'p65_1', "pub" => 'Como subnetear una red 192.168.1.0/24', "correo" => 'roberto.funes@prueba.com', "padre" => null,
         "fecha" => '2026-11-21 08:45:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Para 4 subredes necesitas 2 bits: mascara /26. Quedan 192.168.1.0, .64, .128 y .192, cada una con 62 hosts utiles.'],
        // ===== Rutina de fuerza para principiantes =====
        ["clave" => 'p66_1', "pub" => 'Rutina de fuerza para principiantes', "correo" => 'carlos.mejia@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 05:38:00', "titulo" => 'Ejemplo', "bloquear" => 0,
         "mensaje" => 'Haz 3 dias de cuerpo completo: sentadillas, flexiones, remo con mochila, zancadas y plancha, 3 series de 8 a 12 repeticiones. Descansa un dia entre sesiones.'],
        // ===== Teorema de Pitagoras en un techo =====
        ["clave" => 'p67_1', "pub" => 'Teorema de Pitagoras en un techo', "correo" => 'jorge.alvarenga@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 06:43:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Si conoces la base y la altura del triangulo, la viga es la hipotenusa: c = raiz(a2 + b2). Revisa en tu plano cual es cada medida.'],
        // ===== Ideas de negocio con poco capital =====
        ["clave" => 'p68_1', "pub" => 'Ideas de negocio con poco capital', "correo" => 'gabriela.cruz@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 07:12:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Podrias vender postres, dar clases de refuerzo o servicios de impresion. Empieza con algo que ya sepas hacer.'],
        // ===== Clausulas esenciales de un contrato de arrendamiento =====
        ["clave" => 'p69_1', "pub" => 'Clausulas esenciales de un contrato de arrendamiento', "correo" => 'miguel.arevalo@prueba.com', "padre" => null,
         "fecha" => '2026-11-21 21:27:00', "titulo" => 'Recomendacion', "bloquear" => 0,
         "mensaje" => 'Considera agregar clausulas de penalidad por mora, prohibicion de subarrendar y la forma de devolver el inmueble.'],
        // ===== Limite de sen(3x)/x cuando x tiende a 0 =====
        ["clave" => 'p70_1', "pub" => 'Limite de sen(3x)/x cuando x tiende a 0', "correo" => 'jorge.alvarenga@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 16:48:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'El limite notable es sen(u)/u -> 1. Multiplica y divide por 3: 3 x sen(3x)/(3x) tiende a 3 x 1 = 3.'],
        // ===== Almacenamiento de hashes de contrasenas =====
        ["clave" => 'p71_1', "pub" => 'Almacenamiento de hashes de contrasenas', "correo" => 'ricardo.campos@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 11:10:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Argon2id es la recomendacion actual de OWASP, pero bcrypt sigue siendo aceptable con un costo suficiente. Nunca guardes contrasenas sin hash ni sin sal.'],
        // ===== Paises de Centroamerica y sus capitales =====
        ["clave" => 'p72_1', "pub" => 'Paises de Centroamerica y sus capitales', "correo" => 'marta.escobar@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 16:03:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Guatemala (Ciudad de Guatemala), El Salvador (San Salvador), Honduras (Tegucigalpa), Nicaragua (Managua), Costa Rica (San Jose) y Panama (Ciudad de Panama). Memoriza usando las iniciales.'],
        // ===== Como resolver un sistema de ecuaciones por sustitucion =====
        ["clave" => 'p73_1', "pub" => 'Como resolver un sistema de ecuaciones por sustitucion', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 21:25:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Despeja y en la primera ecuacion: y = 7 - 2x. Sustituyela en la segunda: x - (7 - 2x) = 2, luego 3x = 9 y x = 3. Entonces y = 7 - 6 = 1.'],
        ["clave" => 'p73_1a', "pub" => 'Como resolver un sistema de ecuaciones por sustitucion', "correo" => 'luis.alvarado@prueba.com', "padre" => 'p73_1',
         "fecha" => '2026-11-23 14:52:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Ya entendi, gracias!'],
        // ===== Cuando se usa b y cuando v? =====
        ["clave" => 'p74_1', "pub" => 'Cuando se usa b y cuando v?', "correo" => 'marta.escobar@prueba.com', "padre" => null,
         "fecha" => '2026-11-22 17:30:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'Regla facil: se escribe con b antes de l y r (blanco, brazo) y despues de m (cambio). Los verbos terminados en -aba llevan b: cantaba.'],
        // ===== Condicionamiento clasico vs operante =====
        ["clave" => 'p75_1', "pub" => 'Condicionamiento clasico vs operante', "correo" => 'ana.beltran@prueba.com', "padre" => null,
         "fecha" => '2026-11-23 00:11:00', "titulo" => null, "bloquear" => 0,
         "mensaje" => 'El clasico asocia estimulos (la campana y la comida en Pavlov). El operante asocia conductas con consecuencias, como el refuerzo o el castigo en Skinner.'],
        // ===== Area de un triangulo con tres lados =====
        ["clave" => 'p76_1', "pub" => 'Area de un triangulo con tres lados', "correo" => 'jorge.alvarenga@prueba.com', "padre" => null,
         "fecha" => '2026-11-23 03:13:00', "titulo" => 'Paso a paso', "bloquear" => 0,
         "mensaje" => 'Usa la formula de Heron: s = (5+7+10)/2 = 11. Area = raiz(11 x 6 x 4 x 1) = raiz(264), aproximadamente 16.25 cm2.'],
    ];

    $stmtUsuario = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
    $stmtPub     = $conn->prepare("SELECT id_publicacion FROM publicaciones WHERE titulo = ? LIMIT 1");
    $stmtExiste  = $conn->prepare("SELECT id_comentario FROM comentarios WHERE id_usuario = ? AND id_publicacion = ? AND mensaje = ? LIMIT 1");
    $stmtInsertar = $conn->prepare(
        "INSERT INTO comentarios (titulo, fecha, mensaje, id_usuario, id_publicacion, id_comentario_padre, bloquear)
         VALUES (?,?,?,?,?,?,?)"
    );

    $ids = []; // clave => id_comentario real

    foreach ($comentarios as $c) {
        $correo = $c["correo"];
        $tituloPub = $c["pub"];

        $stmtUsuario->bind_param("s", $correo);
        $stmtUsuario->execute();
        $fila = $stmtUsuario->get_result()->fetch_assoc();
        if (!$fila) {
            throw new Exception("No existe el usuario $correo. Ejecuta primero seedUsuarios.");
        }
        $idUsuario = (int)$fila['id_usuario'];

        $stmtPub->bind_param("s", $tituloPub);
        $stmtPub->execute();
        $fila = $stmtPub->get_result()->fetch_assoc();
        if (!$fila) {
            throw new Exception("No existe la publicación '$tituloPub'. Ejecuta primero seedPublicaciones.");
        }
        $idPublicacion = (int)$fila['id_publicacion'];

        $mensaje = $c["mensaje"];

        $stmtExiste->bind_param("iis", $idUsuario, $idPublicacion, $mensaje);
        $stmtExiste->execute();
        $existente = $stmtExiste->get_result()->fetch_assoc();
        if ($existente) {
            $ids[$c["clave"]] = (int)$existente['id_comentario'];
            continue;
        }

        $idPadre = null;
        if ($c["padre"] !== null) {
            if (!isset($ids[$c["padre"]])) {
                throw new Exception("El comentario padre '{$c["padre"]}' debe definirse antes que '{$c["clave"]}'.");
            }
            $idPadre = $ids[$c["padre"]];
        }

        $titulo = $c["titulo"];
        $fecha = $c["fecha"];
        $bloquear = $c["bloquear"];

        $stmtInsertar->bind_param("sssiiii", $titulo, $fecha, $mensaje, $idUsuario, $idPublicacion, $idPadre, $bloquear);
        $stmtInsertar->execute();
        $ids[$c["clave"]] = $conn->insert_id;
    }

    $stmtUsuario->close();
    $stmtPub->close();
    $stmtExiste->close();
    $stmtInsertar->close();

    echo "Comentarios insertados correctamente.\n";
}