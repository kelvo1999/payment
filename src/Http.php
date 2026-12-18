<?php
declare(strict_types=1);
final class Http {
    public static function json(array $data, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    public static function request(string $method, string $url, array $headers = [], ?array $body = null, ?string $basicUser = null, ?string $basicPass = null): array {
        if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL extension is required.');
        $ch = curl_init($url);
        $h = $headers;
        if ($body !== null) $h[] = 'Content-Type: application/json';
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $h,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        if ($basicUser !== null) curl_setopt($ch, CURLOPT_USERPWD, $basicUser . ':' . (string)$basicPass);
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) throw new RuntimeException('HTTP request failed: ' . $error);
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) throw new RuntimeException("Provider returned invalid JSON (HTTP $status).");
        if ($status < 200 || $status >= 300) {
            $message = $decoded['error_description'] ?? $decoded['errorMessage'] ?? $decoded['message'] ?? 'Provider request failed';
            throw new RuntimeException("$message (HTTP $status)");
        }
        return $decoded;
    }
}
