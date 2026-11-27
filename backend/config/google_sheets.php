<?php

/**
 * ==========================================================
 * OPEN DAY VALLE GRANDE 2026
 * CONFIGURACIÓN DE SINCRONIZACIÓN CON GOOGLE SHEETS
 * ==========================================================
 */

function sincronizarGoogleSheets(array $datos): array
{
    // =============================================
    // 1. OBTENER VARIABLES DE ENTORNO
    // =============================================

    $url = trim((string)(getenv("GOOGLE_SHEETS_URL") ?: ""));
    $token = trim((string)(getenv("GOOGLE_SHEETS_TOKEN") ?: ""));

    if ($url === "" || $token === "") {

        error_log(
            "Google Sheets: faltan las variables GOOGLE_SHEETS_URL o GOOGLE_SHEETS_TOKEN."
        );

        return [
            "success" => false,
            "mensaje" => "Configuración de Google Sheets incompleta."
        ];
    }

    // =============================================
    // 2. VALIDAR URL
    // =============================================

    if (
        !filter_var($url, FILTER_VALIDATE_URL) ||
        !preg_match('/^https:\/\/script\.google\.com\//i', $url)
    ) {

        error_log("Google Sheets: la URL configurada no es válida.");

        return [
            "success" => false,
            "mensaje" => "La URL de Google Sheets no es válida."
        ];
    }

    // =============================================
    // 3. PREPARAR DATOS
    // =============================================

    $payload = json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($payload === false) {

        error_log(
            "Google Sheets: error al convertir los datos a JSON: " .
            json_last_error_msg()
        );

        return [
            "success" => false,
            "mensaje" => "No se pudieron preparar los datos."
        ];
    }

    // =============================================
    // 4. CONSTRUIR URL CON TOKEN
    // =============================================

    $separador = strpos($url, "?") !== false ? "&" : "?";

    $urlFinal = $url
        . $separador
        . "token="
        . urlencode($token);

    // =============================================
    // 5. VERIFICAR CURL
    // =============================================

    if (!function_exists("curl_init")) {

        error_log("Google Sheets: la extensión cURL no está habilitada.");

        return [
            "success" => false,
            "mensaje" => "La extensión cURL no está disponible."
        ];
    }

    // =============================================
    // 6. ENVIAR SOLICITUD POST
    // =============================================

    $curl = curl_init($urlFinal);

    if ($curl === false) {

        error_log("Google Sheets: no se pudo iniciar cURL.");

        return [
            "success" => false,
            "mensaje" => "No se pudo iniciar la conexión."
        ];
    }

    curl_setopt_array($curl, [

        CURLOPT_POST => true,

        CURLOPT_POSTFIELDS => $payload,

        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json; charset=UTF-8",
            "Accept: application/json"
        ],

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_FOLLOWLOCATION => true,

        CURLOPT_POSTREDIR => CURL_REDIR_POST_ALL,

        CURLOPT_MAXREDIRS => 5,

        CURLOPT_CONNECTTIMEOUT => 10,

        CURLOPT_TIMEOUT => 30,

        CURLOPT_SSL_VERIFYPEER => true,

        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    // =============================================
    // 7. EJECUTAR SOLICITUD
    // =============================================

    $respuesta = curl_exec($curl);

    $error = curl_error($curl);

    $codigo = curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );

    curl_close($curl);

    // =============================================
    // 8. VALIDAR ERROR DE CONEXIÓN
    // =============================================

    if ($respuesta === false) {

        error_log(
            "Google Sheets cURL: " . $error
        );

        return [
            "success" => false,
            "mensaje" => "Error de conexión con Google Sheets."
        ];
    }

    // =============================================
    // 9. INTERPRETAR RESPUESTA
    // =============================================

    $resultado = json_decode($respuesta, true);

    if (json_last_error() !== JSON_ERROR_NONE) {

        error_log(
            "Google Sheets: respuesta JSON inválida. HTTP {$codigo}. " .
            substr($respuesta, 0, 1000)
        );

        return [
            "success" => false,
            "mensaje" => "Google Sheets devolvió una respuesta no válida."
        ];
    }

    // =============================================
    // 10. COMPROBAR SINCRONIZACIÓN
    // =============================================

    if (
        $codigo >= 200 &&
        $codigo < 300 &&
        is_array($resultado) &&
        !empty($resultado["success"])
    ) {

        return [
            "success" => true,
            "mensaje" => "Sincronización exitosa."
        ];
    }

    // =============================================
    // 11. REGISTRAR ERROR
    // =============================================

    error_log(
        "Google Sheets HTTP {$codigo}: " .
        substr($respuesta, 0, 1000)
    );

    return [
        "success" => false,
        "mensaje" => $resultado["mensaje"]
            ?? "Google Sheets no confirmó la sincronización."
    ];
}
