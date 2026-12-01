<?php

function seedUsuarios(mysqli $conn) : void 
{
    // Todos los usuarios de prueba comparten esta contraseña
    $contrasenaPrueba = 'Prueba123*';
    $hash = password_hash($contrasenaPrueba, PASSWORD_DEFAULT);

    $usuarios = [
        ["nombre" => 'Ana Martinez',      "correo" => 'ana.martinez@prueba.com',      "rol" => 'ESTUDIANTE',    "nivel" => 'Primaria'],
        ["nombre" => 'Carlos Hernandez',  "correo" => 'carlos.hernandez@prueba.com',  "rol" => 'ESTUDIANTE',    "nivel" => 'Secundaria'],
        ["nombre" => 'Lucia Ramirez',     "correo" => 'lucia.ramirez@prueba.com',     "rol" => 'ESTUDIANTE',    "nivel" => 'Bachillerato'],
        ["nombre" => 'Roberto Flores',    "correo" => 'roberto.flores@prueba.com',    "rol" => 'PROFESOR',      "nivel" => 'Maestria'],
        ["nombre" => 'Leonel Castillo',   "correo" => 'leonel.castillo@prueba.com',   "rol" => 'ADMINISTRADOR', "nivel" => 'Universidad'],
        ["nombre" => 'Camila Ortiz',      "correo" => 'camila.ortiz@prueba.com',      "rol" => 'ESTUDIANTE',    "nivel" => 'Primaria'],
        ["nombre" => 'Diego Martinez',    "correo" => 'diego.martinez@prueba.com',    "rol" => 'ESTUDIANTE',    "nivel" => 'Secundaria'],
        ["nombre" => 'Sofia Hernandez',   "correo" => 'sofia.hernandez@prueba.com',   "rol" => 'ESTUDIANTE',    "nivel" => 'Secundaria'],
        ["nombre" => 'Luis Alvarado',     "correo" => 'luis.alvarado@prueba.com',     "rol" => 'ESTUDIANTE',    "nivel" => 'Bachillerato'],
        ["nombre" => 'Valeria Rivas',     "correo" => 'valeria.rivas@prueba.com',     "rol" => 'ESTUDIANTE',    "nivel" => 'Bachillerato'],
        ["nombre" => 'Kevin Menjivar',    "correo" => 'kevin.menjivar@prueba.com',    "rol" => 'ESTUDIANTE',    "nivel" => 'Bachillerato'],
        ["nombre" => 'Andrea Castillo',   "correo" => 'andrea.castillo@prueba.com',  "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Jose Portillo',     "correo" => 'jose.portillo@prueba.com',     "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Daniela Flores',    "correo" => 'daniela.flores@prueba.com',    "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Mario Guzman',      "correo" => 'mario.guzman@prueba.com',      "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Gabriela Cruz',     "correo" => 'gabriela.cruz@prueba.com',     "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Carlos Mejia',      "correo" => 'carlos.mejia@prueba.com',      "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Patricia Lopez',    "correo" => 'patricia.lopez@prueba.com',    "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Roberto Funes',     "correo" => 'roberto.funes@prueba.com',     "rol" => 'PROFESOR',      "nivel" => 'Universidad'],
        ["nombre" => 'Ana Beltran',       "correo" => 'ana.beltran@prueba.com',       "rol" => 'PROFESOR',      "nivel" => 'Maestria'],
        ["nombre" => 'Miguel Arevalo',    "correo" => 'miguel.arevalo@prueba.com',    "rol" => 'PROFESOR',      "nivel" => 'Maestria'],
        ["nombre" => 'Elena Vasquez',     "correo" => 'elena.vasquez@prueba.com',     "rol" => 'PROFESOR',      "nivel" => 'Maestria'],
        ["nombre" => 'Ricardo Campos',    "correo" => 'ricardo.campos@prueba.com',    "rol" => 'PROFESOR',      "nivel" => 'Maestria'],
        ["nombre" => 'Laura Quintanilla', "correo" => 'laura.quintanilla@prueba.com', "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Karen Solis',       "correo" => 'karen.solis@prueba.com',       "rol" => 'ESTUDIANTE',    "nivel" => 'Primaria'],
        ["nombre" => 'Oscar Rodriguez',   "correo" => 'oscar.rodriguez@prueba.com',   "rol" => 'ESTUDIANTE',    "nivel" => 'Secundaria'],
        ["nombre" => 'Silvia Paredes',    "correo" => 'silvia.paredes@prueba.com',    "rol" => 'ESTUDIANTE',    "nivel" => 'Bachillerato'],
        ["nombre" => 'Fabricio Rosales',  "correo" => 'fabricio.rosales@prueba.com',  "rol" => 'ESTUDIANTE',    "nivel" => 'Universidad'],
        ["nombre" => 'Marta Escobar',     "correo" => 'marta.escobar@prueba.com',     "rol" => 'ADMINISTRADOR', "nivel" => 'Maestria'],
        ["nombre" => 'Jorge Alvarenga',   "correo" => 'jorge.alvarenga@prueba.com',  "rol" => 'PROFESOR',      "nivel" => 'Maestria'],
    ];

    $stmtRol    = $conn->prepare("SELECT id_rol FROM roles WHERE nombre = ?");
    $stmtNivel  = $conn->prepare("SELECT id_nivel FROM nivel_estudio WHERE nombre = ?");
    $stmtBuscar = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ? LIMIT 1");

    $stmtActualizar = $conn->prepare(
        "UPDATE usuarios
         SET id_rol = ?, id_nivel = ?, nombre = ?, contrasena = ?
         WHERE id_usuario = ?"
    );

    // url_foto es NOT NULL sin default, por eso se inserta vacía
    $stmtInsertar = $conn->prepare(
        "INSERT INTO usuarios (nombre, correo, contrasena, id_rol, id_nivel, url_foto)
         VALUES (?, ?, ?, ?, ?, '')"
    );

    foreach ($usuarios as $usuario) {
        $nombreRol   = $usuario["rol"];
        $nombreNivel = $usuario["nivel"];
        $nombre      = $usuario["nombre"];
        $correo      = $usuario["correo"];

        $stmtRol->bind_param("s", $nombreRol);
        $stmtRol->execute();
        $idRol = $stmtRol->get_result()->fetch_assoc()["id_rol"] ?? null;
        if (!$idRol) {
            throw new Exception("No se encontró el rol: $nombreRol");
        }

        $stmtNivel->bind_param("s", $nombreNivel);
        $stmtNivel->execute();
        $idNivel = $stmtNivel->get_result()->fetch_assoc()["id_nivel"] ?? null;
        if (!$idNivel) {
            throw new Exception("No se encontró el nivel de estudio: $nombreNivel");
        }

        $stmtBuscar->bind_param("s", $correo);
        $stmtBuscar->execute();
        $idUsuario = $stmtBuscar->get_result()->fetch_assoc()["id_usuario"] ?? null;

        if ($idUsuario) {
            $stmtActualizar->bind_param("iissi", $idRol, $idNivel, $nombre, $hash, $idUsuario);
            $stmtActualizar->execute();
        } else {
            $stmtInsertar->bind_param("sssii", $nombre, $correo, $hash, $idRol, $idNivel);
            $stmtInsertar->execute();
        }
    }

    $stmtRol->close();
    $stmtNivel->close();
    $stmtBuscar->close();
    $stmtActualizar->close();
    $stmtInsertar->close();

    echo "Usuarios insertados correctamente.\n";
}