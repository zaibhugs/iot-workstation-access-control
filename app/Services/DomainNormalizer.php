<?php

namespace App\Services;

class DomainNormalizer
{
    /**
     * Reduce a URL, hostname, or domain to a lowercase domain name.
     *
     * Paths, query strings, fragments, ports, credentials, and a leading
     * "www." are intentionally discarded so only the site domain is stored.
     */
    public static function normalize(string $value): ?string
    {
        $value = trim($value);

        if ($value === '' || strlen($value) > 2048) {
            return null;
        }

        // Domains never contain whitespace or control characters. Rejecting
        // them here also catches pasted page titles and malformed input.
        if (preg_match('/[\x00-\x20\x7f]/', $value)) {
            return null;
        }

        $hasScheme = preg_match('~^[a-z][a-z0-9+.-]*://~i', $value) === 1;

        if ($hasScheme && preg_match('~^(https?)://~i', $value) !== 1) {
            return null;
        }

        $parts = parse_url($hasScheme ? $value : '//'.$value);

        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower(rtrim($parts['host'] ?? '', '.'));

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        if ($host === '' || strlen($host) > 253) {
            return null;
        }

        return self::isValidHost($host) ? $host : null;
    }

    private static function isValidHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        return preg_match(
            '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i',
            $host
        ) === 1;
    }
}
