<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side input validation.
 *
 * JavaScript/HTML validation in the browser is only for convenience; it can be
 * bypassed. This class re-checks everything on the server before data is saved.
 *
 *   $data = Validator::validate($_POST, [
 *       'full_name' => 'required|max:100',
 *       'phone'     => 'required|phone',
 *       'email'     => 'nullable|email|max:120',
 *   ]);
 *
 * On failure a ValidationException is thrown with one message per field.
 * On success the cleaned values (trimmed; empty optional fields become null) are returned.
 */
final class Validator
{
    private const LABELS = ['id_number' => 'ID number', 'imei' => 'IMEI', 'sku' => 'SKU'];

    public static function validate(array $input, array $rules): array
    {
        $clean = [];
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $input[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $rules_ = explode('|', $ruleString);
            $label = self::LABELS[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $empty = $value === null || $value === '' || $value === [];

            if ($empty) {
                if (in_array('required', $rules_, true)) {
                    $errors[$field] = "$label is required.";
                }
                $clean[$field] = in_array('bool', $rules_, true) ? 0 : null;
                continue;
            }

            foreach ($rules_ as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = match ($name) {
                    'max'      => mb_strlen((string) $value) > (int) $arg ? "$label must not exceed $arg characters." : null,
                    'min'      => mb_strlen((string) $value) < (int) $arg ? "$label must be at least $arg characters." : null,
                    'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid email address.",
                    // Kenyan and international numbers: 07XXXXXXXX, 01XXXXXXXX, +2547XXXXXXXX ...
                    'phone'    => preg_match('/^\+?[0-9 ]{9,15}$/', $value) ? null : "$label must be a valid phone number (e.g. 0712 345 678).",
                    'integer'  => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
                    'numeric'  => is_numeric($value) ? null : "$label must be a number.",
                    'money'    => preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string) $value) ? null : "$label must be a valid amount (up to 2 decimal places).",
                    'min_value'=> is_numeric($value) && (float) $value < (float) $arg ? "$label must be at least $arg." : null,
                    'max_value'=> is_numeric($value) && (float) $value > (float) $arg ? "$label must not be more than $arg." : null,
                    'date'     => self::isDate((string) $value) ? null : "$label must be a valid date.",
                    'after_or_today' => self::isDate((string) $value) && $value < date('Y-m-d') ? "$label cannot be in the past." : null,
                    'not_future' => self::isDate(substr((string) $value, 0, 10)) && substr((string) $value, 0, 10) > date('Y-m-d') ? "$label cannot be in the future." : null,
                    'in'       => in_array((string) $value, explode(',', (string) $arg), true) ? null : "$label has an invalid value.",
                    'imei'     => preg_match('/^\d{15}$/', $value) ? null : 'IMEI must be exactly 15 digits.',
                    'alpha_dash' => preg_match('/^[A-Za-z0-9_.-]+$/', $value) ? null : "$label may only contain letters, numbers, dots, dashes and underscores.",
                    'bool'     => null,
                    default    => null, // required / nullable
                };
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
            if (in_array('bool', $rules_, true)) {
                $value = $value ? 1 : 0;
            }
            $clean[$field] = $value;
        }

        if ($errors) {
            throw new ValidationException('Please correct the highlighted fields.', $errors);
        }
        return $clean;
    }

    private static function isDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}
