
<?php

/**
 * ==========================================================
 * OPEN DAY VALLE GRANDE 2026
 * GOOGLE SHEETS API - AUTENTICACIÓN JWT
 * ==========================================================
 */

function sincronizarGoogleSheets(array $datos): array
{
    try {

        // 1. LEER VARIABLES DE ENTORNO

        $credencialesJson = getenv("GOOGLE_CREDENTIALS_JSON") ?: "";
        $spreadsheetId = trim((string)(getenv("GOOGLE_SPREADSHEET_ID") ?: ""));
        $nombreHoja = trim((string)(getenv("GOOGLE_SHEET_NAME") ?: "Inscripciones"));

        if ($credencialesJson === "" || $spreadsheetId === "" || $nombreHoja === "") {
            throw new RuntimeException("Faltan variables de configuración de Google Sheets.");
        }

        // 2. DECODIFICAR CREDENCIALES

        $credenciales = json_decode($credencialesJson, true);

        if (
            !is_array($credenciales) ||
            empty($credenciales["client_email"]) ||
            empty($credenciales["private_key"]) ||
            empty($credenciales["token_uri"])
        ) {
            throw new RuntimeException("Las credenciales de Google no tienen un formato válido.");
        }

        if (!function_exists("curl_init")) {
            throw new RuntimeException("La extensión cURL no está habilitada.");
        }

        if (!function_exists("openssl_sign")) {
            throw new RuntimeException("La extensión OpenSSL no está habilitada.");
        }

        // 3. GENERAR JWT

        $ahora = time();

        $base64Url = function ($valor) {
            return rtrim(strtr(base64_encode($valor), "+/", "-_"), "=");
        };

        $cabecera = [
            "alg" => "RS256",
            "typ" => "JWT"
        ];

        $reclamos = [
            "iss" => $credenciales["client_email"],
            "scope" => "https://www.googleapis.com/auth/spreadsheets",
            "aud" => $credenciales["token_uri"],
            "iat" => $ahora,
            "exp" => $ahora + 3600
        ];

        $jwtSinFirma =
            $base64Url(json_encode($cabecera)) . "." .
            $base64Url(json_encode($reclamos));

        $clavePrivada = openssl_pkey_get_private(
            $credenciales["private_key"]
        );

        if (!$clavePrivada) {
            throw new RuntimeException("No se pudo cargar la clave privada de Google.");
        }

        $firma = "";

        $firmado = openssl_sign(
            $jwtSinFirma,
            $firma,
            $clavePrivada,
            OPENSSL_ALGO_SHA256
        );

        openssl_free_key($clavePrivada);

        if (!$firmado) {
            throw new RuntimeException("No se pudo firmar el JWT.");
        }

        $jwt = $jwtSinFirma . "." . $base64Url($firma);

        // 4. SOLICITAR TOKEN DE ACCESO

        $curl = curl_init($credenciales["token_uri"]);

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
                "assertion" => $jwt
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/x-www-form-urlencoded"
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);

        $respuestaToken = curl_exec($curl);
        $errorToken = curl_error($curl);
        $codigoToken = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($respuestaToken === false) {
            throw new RuntimeException("Error al solicitar token: " . $errorToken);
        }

        $tokenDatos = json_decode($respuestaToken, true);

        if (
            $codigoToken < 200 ||
            $codigoToken >= 300 ||
            empty($tokenDatos["access_token"])
        ) {
            throw new RuntimeException(
                "Google rechazó la autenticación: " .
                substr($respuestaToken, 0, 800)
            );
        }

        $accessToken = $tokenDatos["access_token"];

        // 5. PREPARAR FILA PARA GOOGLE SHEETS

        $fila = [
            $datos["id"] ?? "",
            $datos["nombre"] ?? "",
            $datos["nombres"] ?? "",
            $datos["apellidos"] ?? "",
            $datos["tipo_visitante"] ?? "",
            $datos["celular"] ?? "",
            $datos["correo"] ?? "",
            $datos["departamento"] ?? "",
            $datos["provincia"] ?? "",
            $datos["colegio"] ?? "",
            $datos["grado"] ?? "",
            $datos["distrito"] ?? "",
            $datos["asistentes"] ?? "",
            $datos["fecha_registro"] ?? "",
            $datos["estado"] ?? ""
        ];

        // 6. INSERTAR FILA EN GOOGLE SHEETS

        $rango = "'" . str_replace("'", "''", $nombreHoja) . "'!A:O";

        $urlSheets =
            "https://sheets.googleapis.com/v4/spreadsheets/" .
            rawurlencode($spreadsheetId) .
            "/values/" .
            rawurlencode($rango) .
            ":append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS";

        $curl = curl_init($urlSheets);

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                "values" => [$fila]
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . $accessToken,
                "Content-Type: application/json"
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);

        $respuestaSheets = curl_exec($curl);
        $errorSheets = curl_error($curl);
        $codigoSheets = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($respuestaSheets === false) {
            throw new RuntimeException("Error al escribir en Sheets: " . $errorSheets);
        }

        $resultadoSheets = json_decode($respuestaSheets, true);

        if (
            $codigoSheets < 200 ||
            $codigoSheets >= 300 ||
            empty($resultadoSheets["updates"]["updatedRows"])
        ) {
            throw new RuntimeException(
                "Google Sheets no confirmó la escritura: " .
                substr($respuestaSheets, 0, 800)
            );
        }

        return [
            "success" => true,
            "mensaje" => "Inscripción sincronizada correctamente."
        ];

    } catch (Throwable $error) {

        error_log(
            "Google Sheets: " . $error->getMessage()
        );

        return [
            "success" => false,
            "mensaje" => $error->getMessage()
        ];
    }
}
