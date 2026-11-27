<?php

ob_start();

header("Content-Type: application/json; charset=UTF-8");
<<<<<<< HEAD
=======
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
header("Vary: Origin");

$origin = $_SERVER["HTTP_ORIGIN"] ?? "";

$frontendUrls = getenv("FRONTEND_URLS")
    ?: "http://localhost:5173";

<<<<<<< HEAD
$frontendUrls = getenv("FRONTEND_URLS") ?: "";

foreach (explode(",", $frontendUrls) as $url) {
    $url = rtrim(trim($url), "/");

    if ($url !== "") {
        $allowedOrigins[] = $url;
    }
}
=======
$allowedOrigins = array_map(
    "trim",
    explode(",", $frontendUrls)
);

$allowedOrigins = array_map(
    fn($url) => rtrim($url, "/"),
    $allowedOrigins
);

$allowedOrigins[] = "http://localhost:5173";
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: " . $origin);
} elseif ($origin !== "") {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "Origen no autorizado."
    ]);
    exit;
}

header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

function responder(
    int $codigo,
    array $datos
): void {
    http_response_code($codigo);

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

// =============================================
<<<<<<< HEAD
// 1. CORS PREFLIGHT
=======
// 2. SOLICITUD OPTIONS
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
// =============================================

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

// =============================================
<<<<<<< HEAD
// 2. MÉTODOS PERMITIDOS
=======
// 3. SESIÓN ADMINISTRATIVA
// =============================================

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => true,
        "httponly" => true,
        "samesite" => "None"
    ]);

    session_start();
}

// =============================================
// 4. CONEXIÓN A BASE DE DATOS
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
// =============================================

$metodo = $_SERVER["REQUEST_METHOD"];

if (!in_array($metodo, ["GET", "POST"], true)) {
    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

try {

    // =============================================
    // 3. ARCHIVOS DE CONFIGURACIÓN
    // =============================================

    require_once __DIR__ . "/config/database.php";
    require_once __DIR__ . "/config/google_sheets.php";

    $db = new Database();
    $conexion = $db->connect();

    // =============================================
<<<<<<< HEAD
    // 4. CONSULTA ADMINISTRATIVA
=======
    // 5. GET - CONSULTAR INSCRIPCIONES
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
    // =============================================

    if ($metodo === "GET") {

        if (!isset($_SESSION["administrador"])) {
            responder(401, [
                "success" => false,
                "message" => "No tienes autorización para consultar las inscripciones."
            ]);
        }

        $sql = "
            SELECT *
            FROM inscripciones
            ORDER BY fecha_registro DESC
        ";

        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        responder(200, [
            "success" => true,
            "data" => $stmt->fetchAll()
        ]);
    }

    // =============================================
<<<<<<< HEAD
    // 5. RECIBIR JSON
=======
    // 6. POST - REGISTRAR INSCRIPCIÓN
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
    // =============================================

    $contenido = file_get_contents("php://input");

<<<<<<< HEAD
    $data = json_decode($contenido, true);

    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        responder(400, [
            "success" => false,
            "message" => "Los datos enviados no tienen un formato JSON válido."
        ]);
    }
=======
        $contenido = file_get_contents("php://input");
        $data = json_decode($contenido, true);
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4

    // =============================================
    // 6. NORMALIZAR DATOS
    // =============================================

    $nombres = trim((string)($data["nombres"] ?? ""));
    $apellidos = trim((string)($data["apellidos"] ?? ""));

    $tipoVisitante = trim((string)(
        $data["tipoVisitante"]
        ?? $data["tipo_visitante"]
        ?? ""
    ));

    $celular = trim((string)($data["celular"] ?? ""));
    $correo = trim((string)($data["correo"] ?? ""));

    $colegio = trim((string)($data["colegio"] ?? ""));
    $grado = trim((string)($data["grado"] ?? ""));

    $departamento = trim((string)($data["departamento"] ?? ""));
    $provincia = trim((string)($data["provincia"] ?? ""));
    $distrito = trim((string)($data["distrito"] ?? ""));

    $asistentes = trim((string)($data["asistentes"] ?? ""));

    // =============================================
    // 7. CAMPOS OBLIGATORIOS
    // =============================================

    $obligatorios = [
        "nombres" => $nombres,
        "apellidos" => $apellidos,
        "tipo de visitante" => $tipoVisitante,
        "celular" => $celular,
        "departamento" => $departamento,
        "provincia" => $provincia,
        "distrito" => $distrito,
        "cantidad de asistentes" => $asistentes
    ];

    foreach ($obligatorios as $campo => $valor) {

        if ($valor === "") {
            responder(400, [
                "success" => false,
                "message" => "El campo {$campo} es obligatorio."
            ]);
        }
    }

    // =============================================
    // 8. VALIDAR NOMBRES
    // =============================================

    if (
        !preg_match("/^[\p{L}\s'-]+$/u", $nombres) ||
        !preg_match("/^[\p{L}\s'-]+$/u", $apellidos)
    ) {
        responder(400, [
            "success" => false,
            "message" => "Los nombres y apellidos contienen caracteres no válidos."
        ]);
    }

    if (
        mb_strlen($nombres, "UTF-8") > 150 ||
        mb_strlen($apellidos, "UTF-8") > 150
    ) {
        responder(400, [
            "success" => false,
            "message" => "Los nombres o apellidos superan el máximo permitido."
        ]);
    }

    $nombreCompleto = $nombres . " " . $apellidos;

    // =============================================
    // 9. VALIDAR TIPO DE VISITANTE
    // =============================================

    $tiposPermitidos = [
        "Estudiante",
        "Padre o madre",
        "Tutor",
        "Otro familiar"
    ];

    if (!in_array($tipoVisitante, $tiposPermitidos, true)) {
        responder(400, [
            "success" => false,
            "message" => "El tipo de visitante no es válido."
        ]);
    }

    // =============================================
    // 10. VALIDAR CELULAR
    // =============================================

    if (!preg_match("/^9[0-9]{8}$/", $celular)) {
        responder(400, [
            "success" => false,
            "message" => "El celular debe tener 9 dígitos y comenzar con 9."
        ]);
    }

    // =============================================
    // 11. VALIDAR CORREO
    // =============================================

    if (
        $correo !== "" &&
        !filter_var($correo, FILTER_VALIDATE_EMAIL)
    ) {
        responder(400, [
            "success" => false,
            "message" => "El correo electrónico no es válido."
        ]);
    }

    // =============================================
    // 12. VALIDAR DATOS ACADÉMICOS
    // =============================================

    if ($tipoVisitante === "Estudiante") {

        if ($colegio === "" || $grado === "") {
            responder(400, [
                "success" => false,
                "message" => "Debes completar el colegio y el grado."
            ]);
        }

<<<<<<< HEAD
    } else {
        $colegio = "";
        $grado = "";
    }

    // =============================================
    // 13. VALIDAR ASISTENTES
    // =============================================
=======
        $nombres = trim($data["nombres"] ?? "");
        $apellidos = trim($data["apellidos"] ?? "");
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4

    $asistentesPermitidos = [
        "1",
        "2",
        "3",
        "4",
        "5",
        "5 o más"
    ];

    if (!in_array($asistentes, $asistentesPermitidos, true)) {
        responder(400, [
            "success" => false,
            "message" => "La cantidad de asistentes no es válida."
        ]);
    }

    // =============================================
    // 14. VALIDAR LONGITUDES
    // =============================================

    $limites = [
        "correo" => [$correo, 150],
        "colegio" => [$colegio, 150],
        "grado" => [$grado, 50],
        "departamento" => [$departamento, 100],
        "provincia" => [$provincia, 100],
        "distrito" => [$distrito, 100]
    ];

    foreach ($limites as $campo => [$valor, $maximo]) {

        if (mb_strlen($valor, "UTF-8") > $maximo) {
            responder(400, [
                "success" => false,
                "message" => "El campo {$campo} supera el máximo permitido."
            ]);
        }
    }

    // =============================================
    // 15. INSERTAR EN MYSQL
    // =============================================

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

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":nombre" => $nombreCompleto,
        ":nombres" => $nombres,
        ":apellidos" => $apellidos,
        ":tipo_visitante" => $tipoVisitante,
        ":celular" => $celular,
        ":correo" => $correo !== "" ? $correo : null,
        ":departamento" => $departamento,
        ":provincia" => $provincia,
        ":colegio" => $colegio !== "" ? $colegio : null,
        ":grado" => $grado !== "" ? $grado : null,
        ":distrito" => $distrito,
        ":asistentes" => $asistentes
    ]);

    $idInscripcion = $conexion->lastInsertId();

    // =============================================
    // 16. RECUPERAR REGISTRO
    // =============================================

    $stmtRegistro = $conexion->prepare("
        SELECT *
        FROM inscripciones
        WHERE id = :id
        LIMIT 1
    ");

    $stmtRegistro->execute([
        ":id" => $idInscripcion
    ]);

    $registro = $stmtRegistro->fetch();

    if (!$registro) {
        throw new RuntimeException(
            "No se pudo recuperar la inscripción recién creada."
        );
<<<<<<< HEAD
    }

    // =============================================
    // 17. GOOGLE SHEETS
=======

        $celular = trim($data["celular"] ?? "");
        $correo = trim($data["correo"] ?? "");

        $colegio = trim($data["colegio"] ?? "");
        $grado = trim($data["grado"] ?? "");

        $departamento = trim($data["departamento"] ?? "");
        $provincia = trim($data["provincia"] ?? "");
        $distrito = trim($data["distrito"] ?? "");

        $asistentes = trim((string)($data["asistentes"] ?? ""));

        // =============================================
        // VALIDAR CAMPOS OBLIGATORIOS
        // =============================================

        $camposObligatorios = [
            "nombres" => $nombres,
            "apellidos" => $apellidos,
            "tipo de visitante" => $tipoVisitante,
            "celular" => $celular,
            "distrito" => $distrito,
            "cantidad de asistentes" => $asistentes
        ];

        foreach ($camposObligatorios as $campo => $valor) {

            if ($valor === "") {
                http_response_code(400);

                echo json_encode([
                    "success" => false,
                    "message" => "El campo {$campo} es obligatorio."
                ]);

                exit;
            }
        }

        // =============================================
        // VALIDAR NOMBRE
        // =============================================

        $nombreCompleto = $nombres . " " . $apellidos;

        if (mb_strlen($nombreCompleto) > 150) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "El nombre completo supera los 150 caracteres."
            ]);

            exit;
        }

        // =============================================
        // VALIDAR TIPO DE VISITANTE
        // =============================================

        $tiposPermitidos = [
            "Estudiante",
            "Padre o madre",
            "Tutor",
            "Otro familiar"
        ];

        if (!in_array($tipoVisitante, $tiposPermitidos, true)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "El tipo de visitante no es válido."
            ]);

            exit;
        }

        // =============================================
        // VALIDAR CELULAR
        // =============================================

        if (!preg_match("/^9[0-9]{8}$/", $celular)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "El número de celular debe tener 9 dígitos y comenzar con 9."
            ]);

            exit;
        }

        // =============================================
        // VALIDAR CORREO
        // =============================================

        if ($correo !== "" && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "El correo electrónico no es válido."
            ]);

            exit;
        }

        // =============================================
        // VALIDAR DATOS ACADÉMICOS
        // =============================================

        if ($tipoVisitante === "Estudiante") {

            if ($colegio === "" || $grado === "") {
                http_response_code(400);

                echo json_encode([
                    "success" => false,
                    "message" => "Debes completar el colegio y el grado."
                ]);

                exit;
            }

        } else {
            $colegio = "";
            $grado = "";
        }

        // =============================================
        // VALIDAR ASISTENTES
        // =============================================

        $asistentesPermitidos = ["1", "2", "3", "4", "5"];

        if (!in_array($asistentes, $asistentesPermitidos, true)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "La cantidad de asistentes no es válida."
            ]);

            exit;
        }

        // =============================================
        // VALIDAR LONGITUDES
        // =============================================

        $limites = [
            "correo" => [$correo, 150],
            "colegio" => [$colegio, 150],
            "grado" => [$grado, 50],
            "departamento" => [$departamento, 100],
            "provincia" => [$provincia, 100],
            "distrito" => [$distrito, 100]
        ];

        foreach ($limites as $campo => $configuracion) {

            [$valor, $maximo] = $configuracion;

            if (mb_strlen($valor) > $maximo) {
                http_response_code(400);

                echo json_encode([
                    "success" => false,
                    "message" => "El campo {$campo} supera el máximo permitido."
                ]);

                exit;
            }
        }

        // =============================================
        // INSERTAR EN MYSQL
        // =============================================

        $sql = "INSERT INTO inscripciones (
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
        )";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ":nombre" => $nombreCompleto,
            ":nombres" => $nombres,
            ":apellidos" => $apellidos,
            ":tipo_visitante" => $tipoVisitante,
            ":celular" => $celular,
            ":correo" => $correo !== "" ? $correo : null,
            ":departamento" => $departamento !== "" ? $departamento : null,
            ":provincia" => $provincia !== "" ? $provincia : null,
            ":colegio" => $colegio !== "" ? $colegio : null,
            ":grado" => $grado !== "" ? $grado : null,
            ":distrito" => $distrito,
            ":asistentes" => $asistentes
        ]);

        http_response_code(201);

        echo json_encode([
            "success" => true,
            "message" => "¡Tu inscripción se registró correctamente!",
            "id" => $conexion->lastInsertId()
        ]);

        exit;
    }

    // =============================================
    // MÉTODO NO PERMITIDO
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
    // =============================================

    try {

        $resultadoSheets = sincronizarGoogleSheets($registro);

        if (empty($resultadoSheets["success"])) {

            error_log(
                "Google Sheets: inscripción {$idInscripcion} guardada en MySQL, pero no sincronizada. " .
                ($resultadoSheets["mensaje"] ?? "Error desconocido.")
            );
        }

    } catch (Throwable $errorSheets) {

        error_log(
            "Google Sheets: error en inscripción {$idInscripcion}: " .
            $errorSheets->getMessage()
        );
    }

    // =============================================
    // 18. RESPUESTA EXITOSA
    // =============================================

    responder(201, [
        "success" => true,
        "message" => "¡Tu inscripción se registró correctamente!",
        "id" => $idInscripcion
    ]);

} catch (Throwable $e) {

    error_log(
        "Error en inscripciones.php: " .
        $e->getMessage()
    );

    responder(500, [
        "success" => false,
        "message" => "Ocurrió un error interno al procesar la inscripción."
    ]);
}
