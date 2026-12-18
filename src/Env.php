<?php
declare(strict_types=1);
final class Env {
    private static array $values = [];
    public static function load(string $file): void {
        if (!is_file($file)) throw new RuntimeException('.env file missing. Copy .env.example to .env.');
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
                $value = substr($value, 1, -1);
            }
            self::$values[trim($key)] = $value;
        }
    }
    public static function get(string $key, ?string $default = null): ?string {
        return self::$values[$key] ?? (getenv($key) !== false ? getenv($key) : $default);
    }
}
