<?php

namespace App\Services;

class SsrfProtectionService
{
    /**
     * Memvalidasi URL referensi eksternal agar aman dari serangan SSRF (OWASP A10).
     *
     * @return array{valid: bool, url: ?string, message: ?string}
     */
    public static function validateExternalUrl(?string $rawUrl): array
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return ['valid' => true, 'url' => null, 'message' => null];
        }

        if (mb_strlen($url) > 500 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'valid'   => false,
                'url'     => null,
                'message' => 'Format Tautan Referensi tidak valid.',
            ];
        }

        $parts  = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host   = strtolower(trim($parts['host'] ?? '', '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return [
                'valid'   => false,
                'url'     => null,
                'message' => 'Hanya tautan dengan protokol http:// atau https:// yang diizinkan.',
            ];
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return [
                'valid'   => false,
                'url'     => null,
                'message' => 'Tautan tidak boleh mengandung kredensial (username/password).',
            ];
        }

        if (isset($parts['port']) && ! in_array((int) $parts['port'], [80, 443], true)) {
            return [
                'valid'   => false,
                'url'     => null,
                'message' => 'Port non-standar pada tautan referensi tidak diizinkan (Perlindungan SSRF).',
            ];
        }

        $blockedHosts = ['localhost', 'localhost.localdomain', 'ip6-localhost', 'ip6-loopback', 'metadata.google.internal'];
        if (
            in_array($host, $blockedHosts, true) ||
            str_ends_with($host, '.local') ||
            str_ends_with($host, '.localhost') ||
            str_ends_with($host, '.internal') ||
            str_ends_with($host, '.lan')
        ) {
            return [
                'valid'   => false,
                'url'     => null,
                'message' => 'Tautan menuju localhost atau jaringan internal diblokir (Perlindungan SSRF).',
            ];
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! self::isPublicIp($host)) {
                return [
                    'valid'   => false,
                    'url'     => null,
                    'message' => 'Alamat IP privat, loopback, atau metadata cloud tidak diizinkan (Perlindungan SSRF).',
                ];
            }
            return ['valid' => true, 'url' => $url, 'message' => null];
        }

        $resolvedIps = @gethostbynamel($host);
        if (is_array($resolvedIps)) {
            foreach ($resolvedIps as $ip) {
                if (! self::isPublicIp($ip)) {
                    return [
                        'valid'   => false,
                        'url'     => null,
                        'message' => 'Domain tautan mengarah ke alamat IP internal/privat yang dilarang (Perlindungan SSRF).',
                    ];
                }
            }
        }

        return ['valid' => true, 'url' => $url, 'message' => null];
    }

    private static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
