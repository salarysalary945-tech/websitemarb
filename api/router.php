<?php
/**
 * API Router - Yemen Aman
 * Tiny helper to reduce repetitive switch(method) blocks.
 */

if (!function_exists('api_route')) {
    /**
     * @param string $method HTTP method
     * @param array<string, callable> $handlers Map: METHOD => handler()
     */
    function api_route(string $method, array $handlers): void {
        $method = strtoupper($method);

        if (!isset($handlers[$method]) || !is_callable($handlers[$method])) {
            $allow = implode(', ', array_keys($handlers));
            if ($allow) {
                header('Allow: ' . $allow);
            }
            if (function_exists('errorResponse')) {
                errorResponse('Method Not Allowed', 405);
            } elseif (function_exists('sendResponse')) {
                sendResponse(null, 'error', 'Method Not Allowed', 405);
            } else {
                http_response_code(405);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
            }
            exit;
        }

        $handlers[$method]();
        exit;
    }
}
