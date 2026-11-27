
<?php

/**
 * Sincronización de inscripciones con Google Sheets.
 * Open Day 2026
 */

function sincronizarGoogleSheets(array $datos): array
{
    $url = getenv("GOOGLE_SHEETS_URL");
    $token = getenv("GOOGLE_SHEETS_TOKEN");

    if (!$url || !$token) {
        error_log("Google Sheets: faltan variables de configuración.");

        return [
            "success" => false,
            "mensaje" => "Configuración de Google Sheets incompleta."
        ];
    }

    // Agregar el token a la URL
    $urlFinal = $url . "?token=" . urlencode($token);

    // Preparar los datos
    $payload = json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($payload === false) {
        error_log("Google Sheets: no se pudo generar el JSON.");

        return [
            "success" => false,
            "mensaje" => "No se pudieron preparar los datos."
        ];
    }

    // Enviar solicitud a Apps Script
    $curl = curl_init($urlFinal);

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json"
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20
    ]);

    $respuesta = curl_exec($curl);
    $error = curl_error($curl);
    $codigo = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    // Error de conexión
    if ($respuesta === false) {
        error_log("Google Sheets cURL: " . $error);

        return [
            "success" => false,
            "mensaje" => "Error de conexión con Google Sheets."
        ];
    }

    // Interpretar respuesta
    $resultado = json_decode($respuesta, true);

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

    error_log(
        "Google Sheets HTTP {$codigo}: " . substr($respuesta, 0, 1000)
    );

    return [
        "success" => false,
        "mensaje" => "Google Sheets no confirmó la sincronización."
    ];
}
