<?php
/**
 * API Helpers - Yemen Aman
 * Centralizes common API initialization (headers/CORS + OPTIONS handling).
 */

if (!function_exists('api_init')) {
    function api_init(): void
    {
        // Prefer existing project CORS helper if available
        if (function_exists('handleCors')) {
            handleCors();
        } else {
            header('Content-Type: application/json; charset=utf-8');
            // SECURE CORS: Remove wildcard in production!
            // For now, we default to the hosting domain or localhost
            $allowedOrigins = [
                'http://localhost',
                'https://www.mareb-digital.com'
            ];

            $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

            if (in_array($origin, $allowedOrigins)) {
                header("Access-Control-Allow-Origin: $origin");
            } else {
                // Default fallback (optional, or just don't send the header)
                // header('Access-Control-Allow-Origin: ' . $allowedOrigins[0]);
            }
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
        }

        // Handle preflight
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            if (function_exists('sendResponse')) {
                sendResponse(true, 'OK', null, 200);
            } else {
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'OK']);
            }
            exit;
        }
    }
}

if (!function_exists('api_param')) {
    function api_param(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }
}

if (!function_exists('api_json_body')) {
    function api_json_body(): array
    {
        $raw = file_get_contents('php://input');
        if (!$raw)
            return [];
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
}
