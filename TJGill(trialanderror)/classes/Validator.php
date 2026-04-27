<?php
/**
 * TJ Grill — Input Validation & Sanitisation
 * 
 * Validates and sanitises user input for all API endpoints.
 * Collects errors in an array so they can be returned at once.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

class Validator
{
    /** @var array Collected validation errors */
    private array $errors = [];

    /** @var array Data being validated */
    private array $data = [];

    /**
     * Create a new Validator for the given data array.
     *
     * @param array $data Input data (e.g. $_POST, decoded JSON)
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    // ========================================================================
    // RULE METHODS
    // ========================================================================

    /**
     * Field must be present and non-empty.
     */
    public function required(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        if (!isset($this->data[$field]) || trim((string) $this->data[$field]) === '') {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    /**
     * Field must be a valid email address.
     */
    public function email(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} must be a valid email address.";
        }
        return $this;
    }

    /**
     * Field must meet a minimum length.
     */
    public function minLength(string $field, int $min, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && mb_strlen($value) < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters.";
        }
        return $this;
    }

    /**
     * Field must not exceed a maximum length.
     */
    public function maxLength(string $field, int $max, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && mb_strlen($value) > $max) {
            $this->errors[$field] = "{$label} must not exceed {$max} characters.";
        }
        return $this;
    }

    /**
     * Field must be numeric.
     */
    public function numeric(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && !is_numeric($value)) {
            $this->errors[$field] = "{$label} must be a number.";
        }
        return $this;
    }

    /**
     * Field must be an integer.
     */
    public function integer(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->errors[$field] = "{$label} must be a whole number.";
        }
        return $this;
    }

    /**
     * Field value must be >= $min.
     */
    public function min(string $field, $min, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && is_numeric($value) && $value < $min) {
            $this->errors[$field] = "{$label} must be at least {$min}.";
        }
        return $this;
    }

    /**
     * Field value must be <= $max.
     */
    public function max(string $field, $max, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && is_numeric($value) && $value > $max) {
            $this->errors[$field] = "{$label} must not exceed {$max}.";
        }
        return $this;
    }

    /**
     * Field value must be one of the allowed values.
     */
    public function in(string $field, array $allowed, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null && !in_array($value, $allowed, true)) {
            $list = implode(', ', $allowed);
            $this->errors[$field] = "{$label} must be one of: {$list}.";
        }
        return $this;
    }

    /**
     * Field must be a valid date (Y-m-d).
     */
    public function date(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null) {
            $dt = \DateTime::createFromFormat('Y-m-d', $value);
            if (!$dt || $dt->format('Y-m-d') !== $value) {
                $this->errors[$field] = "{$label} must be a valid date (YYYY-MM-DD).";
            }
        }
        return $this;
    }

    /**
     * Date field must be in the future (after today).
     */
    public function futureDate(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null) {
            $dt = \DateTime::createFromFormat('Y-m-d', $value);
            $today = new \DateTime('today');
            if ($dt && $dt <= $today) {
                $this->errors[$field] = "{$label} must be a future date.";
            }
        }
        return $this;
    }

    /**
     * Field must match a regex pattern.
     */
    public function pattern(string $field, string $regex, string $message): self
    {
        $value = $this->get($field);
        if ($value !== null && !preg_match($regex, $value)) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    /**
     * Two fields must have matching values (e.g. password confirmation).
     */
    public function matches(string $field, string $otherField, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $otherLabel = $this->humanise($otherField);
        if (($this->get($field) ?? '') !== ($this->get($otherField) ?? '')) {
            $this->errors[$field] = "{$label} must match {$otherLabel}.";
        }
        return $this;
    }

    /**
     * Field must be a valid Philippine phone number.
     */
    public function phone(string $field, string $label = ''): self
    {
        $label = $label ?: $this->humanise($field);
        $value = $this->get($field);
        if ($value !== null) {
            // Accept: +639XXXXXXXXX, 09XXXXXXXXX, 9XXXXXXXXX, or with spaces/dashes
            $clean = preg_replace('/[\s\-\(\)]/', '', $value);
            if (!preg_match('/^(\+?63|0)?9\d{9}$/', $clean)) {
                $this->errors[$field] = "{$label} must be a valid Philippine phone number.";
            }
        }
        return $this;
    }

    // ========================================================================
    // STATE & RESULTS
    // ========================================================================

    /**
     * Check if validation passed (no errors).
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Check if validation failed.
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Get all validation errors.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Get a sanitised value from the input data.
     */
    public function get(string $field, $default = null)
    {
        $value = $this->data[$field] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    /**
     * Get all sanitised data for the validated fields.
     *
     * @param array $fields List of field names to extract
     * @return array        Sanitised key-value pairs
     */
    public function only(array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $result[$field] = $this->get($field);
        }
        return $result;
    }

    // ========================================================================
    // STATIC SANITISATION HELPERS
    // ========================================================================

    /**
     * Sanitise a string for safe HTML output (XSS prevention).
     */
    public static function sanitise(string $value): string
    {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitise an integer.
     */
    public static function sanitiseInt($value): int
    {
        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Sanitise a float.
     */
    public static function sanitiseFloat($value): float
    {
        return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    /**
     * Read and decode JSON from the request body.
     *
     * @return array Decoded JSON or empty array
     */
    public static function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    // ========================================================================
    // INTERNAL
    // ========================================================================

    /**
     * Convert a snake_case field name to a human-readable label.
     */
    private function humanise(string $field): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $field));
    }
}
