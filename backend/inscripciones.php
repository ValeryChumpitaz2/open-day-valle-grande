<?php

ob_start();

header("Content-Type: application/json; charset=UTF-8");
header("Vary: Origin");

$frontendUrls = getenv("FRONTEND_URLS") ?: "http://localhost:5173";

$allowedOrigins = array_map(
    fn($url) => rtrim(trim($url), "/"),
    explode(",", $frontendUrls)
);

$origin = $_SERVER["HTTP_ORIGIN"] ?? "";

if ($origin !== "") {
    if (in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: " . $origin);
        header("Access-Control-Allow-Credentials: true");
    } else {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Origen no autorizado."
        ]);
        exit;
    }
}

header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// =============================================
// 1. RESPUESTA JSON
// =============================================

function responder(int $codigo, array $datos): void
{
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
// 2. SOLICITUD OPTIONS (CORS)
// =============================================

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";

if ($metodo === "OPTIONS") {
    http_response_code(204);
    exit;
}

// =============================================
// 3. MÉTODOS PERMITIDOS
// =============================================

if (!in_array($metodo, ["GET", "POST"], true)) {
    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// =============================================
// 4. SESIÓN ADMINISTRATIVA
// =============================================

if (session_status() === PHP_SESSION_NONE) {

    $esHttps = (
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ||
        (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https")
    );

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $esHttps,
        "httponly" => true,
        "samesite" => $esHttps ? "None" : "Lax"
    ]);

    session_start();
}

// =============================================
// 5. CONEXIÓN Y CONFIGURACIÓN
// =============================================

try {

    require_once __DIR__ . "/config/database.php";
    require_once __DIR__ . "/config/google_sheets.php";

    $db = new Database();
    $conexion = $db->connect();

    // =============================================
    // 6. GET - CONSULTAR INSCRIPCIONES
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
            "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    // =============================================
    // 7. POST - RECIBIR JSON
    // =============================================

    $contenido = file_get_contents("php://input");
    $data = json_decode($contenido, true);

    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        responder(400, [
            "success" => false,
            "message" => "Los datos enviados no tienen un formato JSON válido."
        ]);
    }

    // =============================================
    // 8. NORMALIZAR DATOS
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
    // 9. VALIDAR CAMPOS OBLIGATORIOS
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
    // 10. VALIDAR NOMBRES Y APELLIDOS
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
    // 11. VALIDAR TIPO DE VISITANTE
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
    // 12. VALIDAR CELULAR
    // =============================================

    if (!preg_match("/^9[0-9]{8}$/", $celular)) {
        responder(400, [
            "success" => false,
            "message" => "El celular debe tener 9 dígitos y comenzar con 9."
        ]);
    }

    // =============================================
    // 13. VALIDAR CORREO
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
    // 14. VALIDAR DATOS ACADÉMICOS
    // =============================================

    if ($tipoVisitante === "Estudiante") {

        if ($colegio === "" || $grado === "") {
            responder(400, [
                "success" => false,
                "message" => "Debes completar el colegio y el grado."
            ]);
        }

    } else {
        $colegio = "";
        $grado = "";
    }

    // =============================================
    // 15. VALIDAR ASISTENTES
    // =============================================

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
    // 16. VALIDAR LONGITUDES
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
    // 17. INSERTAR EN MYSQL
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
    // 18. RECUPERAR REGISTRO INSERTADO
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

    $registro = $stmtRegistro->fetch(PDO::FETCH_ASSOC);

    if (!$registro) {
        throw new RuntimeException(
            "No se pudo recuperar la inscripción recién creada."
        );
    }

    // =============================================
    // 19. SINCRONIZAR CON GOOGLE SHEETS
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
    // 20. RESPUESTA EXITOSA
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
