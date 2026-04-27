<?php
/**
 * TJ Grill — Standardised JSON Response Helper
 * 
 * Provides static methods to send consistent JSON API responses
 * following the project's response format:
 * { success, message, data, errors }
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

class Response
{
    /**
     * Send a success JSON response.
     *
     * @param mixed  $data    Response payload
     * @param string $message Human-readable message
     * @param int    $code    HTTP status code (default 200)
     */
    public static function success($data = null, string $message = 'Success', int $code = 200): void
    {
        self::send([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => [],
        ], $code);
    }

    /**
     * Send an error JSON response.
     *
     * @param string $message Human-readable error message
     * @param int    $code    HTTP status code (default 400)
     * @param array  $errors  Optional array of validation errors
     */
    public static function error(string $message = 'An error occurred', int $code = 400, array $errors = []): void
    {
        self::send([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ], $code);
    }

    /**
     * Send a 404 Not Found response.
     */
    public static function notFound(string $message = 'Resource not found'): void
    {
        self::error($message, 404);
    }

    /**
     * Send a 401 Unauthorized response.
     */
    public static function unauthorized(string $message = 'Unauthorized'): void
    {
        self::error($message, 401);
    }

    /**
     * Send a 403 Forbidden response.
     */
    public static function forbidden(string $message = 'Forbidden'): void
    {
        self::error($message, 403);
    }

    /**
     * Send a 405 Method Not Allowed response.
     */
    public static function methodNotAllowed(string $allowed = 'GET'): void
    {
        header("Allow: {$allowed}");
        self::error("Method not allowed. Use: {$allowed}", 405);
    }

    /**
     * Send a 422 Unprocessable Entity response with validation errors.
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): void
    {
        self::error($message, 422, $errors);
    }

    /**
     * Send a 429 Too Many Requests response.
     */
    public static function tooManyRequests(string $message = 'Too many requests. Please try again later.'): void
    {
        self::error($message, 429);
    }

    /**
     * Send a 500 Internal Server Error response.
     */
    public static function serverError(string $message = 'Internal server error'): void
    {
        self::error($message, 500);
    }

    /**
     * Send a 201 Created response.
     */
    public static function created($data = null, string $message = 'Resource created successfully'): void
    {
        self::success($data, $message, 201);
    }

    /**
     * Internal: encode and output JSON, then exit.
     *
     * @param array $payload Response array
     * @param int   $code    HTTP status code
     */
    private static function send(array $payload, int $code): void
    {
        // Prevent any buffered output from corrupting JSON
        if (ob_get_level()) {
            ob_clean();
        }

        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
