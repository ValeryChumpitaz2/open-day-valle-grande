<?php
/* ==========================================================
   OPEN DAY VALLE GRANDE 2026
   API DE INSCRIPCIONES
   MySQL + Google Sheets
========================================================== */

ob_start();

header("Content-Type: application/json; charset=UTF-8");

$origen = $_SERVER["HTTP_ORIGIN"] ?? "";

$originesPermitidos = array_filter(
    array_map(
        "trim",
        explode(",", getenv("FRONTEND_URLS") ?: "")
    )
);

if ($origen && !in_array($origen, $originesPermitidos, true)) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "mensaje" => "Origen no autorizado."
    ]);
    exit;
}

if ($origen) {
    header("Access-Control-Allow-Origin: " . $origen);
    header("Vary: Origin");
}

header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

function responder($status, $datos)
{
    http_response_code($status);

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/* ==========================================================
   1. PREPARAR SOLICITUD
========================================================== */

$metodo = $_SERVER["REQUEST_METHOD"] ?? "GET";

if ($metodo === "OPTIONS") {
    http_response_code(204);
    exit;
}

if (!in_array($metodo, ["GET", "POST"], true)) {
    responder(405, [
        "success" => false,
        "mensaje" => "Método no permitido."
    ]);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ==========================================================
   2. CONECTAR A MYSQL
========================================================== */

try {
    require_once __DIR__ . "/config/database.php";

    $db = new Database();
    $conexion = $db->connect();

    if (!$conexion) {
        throw new RuntimeException("No se pudo establecer la conexión con MySQL.");
    }

    /* ======================================================
       3. CONSULTAR INSCRIPCIONES (ADMINISTRADOR)
    ====================================================== */

    if ($metodo === "GET") {

        if (!isset($_SESSION["administrador"])) {
            responder(401, [
                "success" => false,
                "mensaje" => "Sesión no válida."
            ]);
        }

        $consulta = $conexion->query(
            "SELECT * FROM inscripciones ORDER BY fecha_registro DESC"
        );

        responder(200, [
            "success" => true,
            "datos" => $consulta->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /* ======================================================
       4. RECIBIR DATOS DEL FORMULARIO
    ====================================================== */

    $contenido = file_get_contents("php://input");
    $datos = json_decode($contenido, true);

    if (!is_array($datos)) {
        responder(400, [
            "success" => false,
            "mensaje" => "Los datos recibidos no son válidos."
        ]);
    }

    $nombres = trim($datos["nombres"] ?? "");
    $apellidos = trim($datos["apellidos"] ?? "");
    $tipoVisitante = trim($datos["tipo_visitante"] ?? "");
    $celular = trim($datos["celular"] ?? "");
    $correo = trim($datos["correo"] ?? "");
    $departamento = trim($datos["departamento"] ?? "");
    $provincia = trim($datos["provincia"] ?? "");
    $colegio = trim($datos["colegio"] ?? "");
    $grado = trim($datos["grado"] ?? "");
    $distrito = trim($datos["distrito"] ?? "");
    $asistentes = trim((string)($datos["asistentes"] ?? ""));

    /* ======================================================
       5. VALIDAR CAMPOS OBLIGATORIOS
    ====================================================== */

    if (
        $nombres === "" ||
        $apellidos === "" ||
        $tipoVisitante === "" ||
        $celular === "" ||
        $departamento === "" ||
        $provincia === "" ||
        $distrito === "" ||
        $asistentes === ""
    ) {
        responder(422, [
            "success" => false,
            "mensaje" => "Complete todos los campos obligatorios."
        ]);
    }

    if (
        !preg_match("/^[\p{L}\s'-]+$/u", $nombres) ||
        !preg_match("/^[\p{L}\s'-]+$/u", $apellidos)
    ) {
        responder(422, [
            "success" => false,
            "mensaje" => "Los nombres y apellidos contienen caracteres no válidos."
        ]);
    }

    if (
        !preg_match("/^9\d{8}$/", $celular)
    ) {
        responder(422, [
            "success" => false,
            "mensaje" => "El celular debe tener 9 dígitos y comenzar con 9."
        ]);
    }

    if ($correo !== "" && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        responder(422, [
            "success" => false,
            "mensaje" => "Ingrese un correo electrónico válido."
        ]);
    }

    $tiposPermitidos = [
        "Estudiante",
        "Padre o madre",
        "Tutor",
        "Otro familiar"
    ];

    if (!in_array($tipoVisitante, $tiposPermitidos, true)) {
        responder(422, [
            "success" => false,
            "mensaje" => "El tipo de visitante no es válido."
        ]);
    }

    $asistentesPermitidos = [
        "1",
        "2",
        "3",
        "4",
        "5",
        "5 o más"
    ];

    if (!in_array($asistentes, $asistentesPermitidos, true)) {
        responder(422, [
            "success" => false,
            "mensaje" => "La cantidad de asistentes no es válida."
        ]);
    }

    if ($tipoVisitante === "Estudiante") {
        if ($colegio === "" || $grado === "") {
            responder(422, [
                "success" => false,
                "mensaje" => "Complete el colegio y el grado de estudios."
            ]);
        }
    }

    /* ======================================================
       6. INSERTAR INSCRIPCIÓN EN MYSQL
       IMPORTANTE: MYSQL ES EL PRIMER DESTINO.
    ====================================================== */

    $sql = "
        INSERT INTO inscripciones (
            nombre,
            nombres,
            apellidos,
            tipo_visitante,
            celular,
            correo,
            departamento,
            provincia,
            colegio,
            grado,
            distrito,
            asistentes,
            fecha_registro,
            estado
        ) VALUES (
            :nombre,
            :nombres,
            :apellidos,
            :tipo_visitante,
            :celular,
            :correo,
            :departamento,
            :provincia,
            :colegio,
            :grado,
            :distrito,
            :asistentes,
            CURRENT_TIMESTAMP,
            'Pendiente'
        )
    ";

    $sentencia = $conexion->prepare($sql);

    $sentencia->execute([
        ":nombre" => $nombres . " " . $apellidos,
        ":nombres" => $nombres,
        ":apellidos" => $apellidos,
        ":tipo_visitante" => $tipoVisitante,
        ":celular" => $celular,
        ":correo" => $correo,
        ":departamento" => $departamento,
        ":provincia" => $provincia,
        ":colegio" => $colegio,
        ":grado" => $grado,
        ":distrito" => $distrito,
        ":asistentes" => $asistentes
    ]);

    $idInscripcion = $conexion->lastInsertId();

    /* ======================================================
       7. RECUPERAR REGISTRO GUARDADO
    ====================================================== */

    $consultaRegistro = $conexion->prepare(
        "SELECT * FROM inscripciones WHERE id = :id LIMIT 1"
    );

    $consultaRegistro->execute([
        ":id" => $idInscripcion
    ]);

    $registro = $consultaRegistro->fetch(PDO::FETCH_ASSOC);

    if (!$registro) {
        throw new RuntimeException(
            "La inscripción fue insertada, pero no se pudo recuperar."
        );
    }

    /* ======================================================
       8. SINCRONIZAR CON GOOGLE SHEETS
       SI FALLA, NO ANULA EL REGISTRO DE MYSQL.
    ====================================================== */

    $sincronizado = false;

    try {
        require_once __DIR__ . "/config/google_sheets.php";

        $resultadoSheets = sincronizarGoogleSheets($registro);

        if (
            is_array($resultadoSheets) &&
            !empty($resultadoSheets["success"])
        ) {
            $sincronizado = true;
        } else {
            error_log(
                "Google Sheets: inscripción " .
                $idInscripcion .
                " guardada en MySQL, pero no sincronizada. " .
                (
                    is_array($resultadoSheets)
                    ? ($resultadoSheets["mensaje"] ?? "Error desconocido.")
                    : "Respuesta no válida."
                )
            );
        }

    } catch (Throwable $errorSheets) {

        error_log(
            "Google Sheets: error en inscripción " .
            $idInscripcion .
            ": " .
            $errorSheets->getMessage()
        );
    }

    /* ======================================================
       9. RESPUESTA EXITOSA
    ====================================================== */

    responder(201, [
        "success" => true,
        "mensaje" => "¡Tu inscripción se registró correctamente!",
        "id" => $idInscripcion,
        "datos" => $registro,
        "google_sheets" => $sincronizado
    ]);

} catch (Throwable $error) {

    error_log(
        "Error en inscripciones.php: " .
        $error->getMessage()
    );

    responder(500, [
        "success" => false,
        "mensaje" => "Ocurrió un error interno al procesar la inscripción."
    ]);
}
