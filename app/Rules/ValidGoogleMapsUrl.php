<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidGoogleMapsUrl implements ValidationRule
{
    private const ALLOWED_HOSTS = [
        'google.com',
        'www.google.com',
        'google.com.mx',
        'www.google.com.mx',
        'maps.google.com',
        'maps.google.com.mx',
        'maps.app.goo.gl',
        'goo.gl',
        'g.co',
    ];

    public static function isAllowedUrl(string $url): bool
    {
        $parsed = parse_url(trim($url));
        if (!is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = strtolower((string) ($parsed['path'] ?? ''));

        if ($scheme !== 'https' || !in_array($host, self::ALLOWED_HOSTS, true)) {
            return false;
        }

        if (in_array($host, ['google.com', 'www.google.com', 'google.com.mx', 'www.google.com.mx'], true)) {
            return str_starts_with($path, '/maps');
        }

        if ($host === 'goo.gl') {
            return str_starts_with($path, '/maps');
        }

        return true;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = trim((string) $value);
        if ($url === '') {
            return;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL) || !self::isAllowedUrl($url)) {
            $fail('El enlace de ubicación debe ser una URL HTTPS válida de Google Maps.');
        }
    }
}
