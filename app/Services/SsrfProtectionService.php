<?php

namespace App\Services;

class SsrfProtectionService
{
    /**
     * Memvalidasi URL referensi eksternal agar aman dari serangan SSRF (OWASP A10).
     * Hanya mengizinkan HTTPS (port 443), menolak IP/host internal (IPv4 & IPv6),
     * serta bersikap fail-closed bila DNS tidak dapat di-resolve.
     *
     * @return array{valid: bool, url: ?string, message: ?string}
     */
    public static function validateExternalUrl(?string $rawUrl): array
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return ['valid' => true, 'url' => null, 'message' => null];
        }

        if (mb_strlen($url) > 500 || preg_match('/[\x00-\x1F\x7F]/', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return self::reject('Format Tautan Referensi tidak valid.');
        }

        $parts  = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = rtrim(strtolower(trim((string) ($parts['host'] ?? ''), '[]')), '.');

        if ($scheme !== 'https' || $host === '') {
            return self::reject('Hanya tautan dengan protokol https:// yang diizinkan.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return self::reject('Tautan tidak boleh mengandung kredensial (username/password).');
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return self::reject('Port non-standar pada tautan referensi tidak diizinkan (Perlindungan SSRF).');
        }

        $blockedHosts = [
            'localhost',
            'localhost.localdomain',
            'ip6-localhost',
            'ip6-loopback',
            'metadata.google.internal',
            'metadata',
        ];
        if (
            in_array($host, $blockedHosts, true) ||
            str_ends_with($host, '.local') ||
            str_ends_with($host, '.localhost') ||
            str_ends_with($host, '.internal') ||
            str_ends_with($host, '.lan') ||
            str_ends_with($host, '.home.arpa') ||
            str_ends_with($host, '.nip.io') ||
            str_ends_with($host, '.sslip.io')
        ) {
            return self::reject('Tautan menuju localhost atau jaringan internal diblokir (Perlindungan SSRF).');
        }

        // Tolak representasi IP integer desimal/heksadesimal/oktal yang sering dipakai bypass filter
        if (self::isObfuscatedNumericHost($host)) {
            return self::reject('Format alamat host tidak diizinkan (Perlindungan SSRF).');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! self::isPublicIp($host)) {
                return self::reject('Alamat IP privat, loopback, atau metadata cloud tidak diizinkan (Perlindungan SSRF).');
            }
            return ['valid' => true, 'url' => $url, 'message' => null];
        }

        // Pastikan domain memiliki setidaknya satu titik dan format hostname valid
        if (! str_contains($host, '.') || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return self::reject('Nama domain tautan referensi tidak valid.');
        }

        // Resolusi DNS IPv4 (A) & IPv6 (AAAA) — bersikap fail-closed bila gagal
        $resolvedIps = self::resolveAllIps($host);
        if (empty($resolvedIps)) {
            return self::reject('Domain tautan referensi tidak dapat diverifikasi (DNS gagal di-resolve).');
        }

        foreach ($resolvedIps as $ip) {
            if (! self::isPublicIp($ip)) {
                return self::reject('Domain tautan mengarah ke alamat IP internal/privat yang dilarang (Perlindungan SSRF).');
            }
        }

        return ['valid' => true, 'url' => $url, 'message' => null];
    }

    /**
     * Validasi ringan saat merender tautan di tampilan agar skema berbahaya (javascript:/data:)
     * tidak pernah tercetak ke atribut href, sembari tetap menoleransi data lama http://.
     */
    public static function isSafeDisplayUrl(?string $rawUrl): bool
    {
        $url = trim((string) $rawUrl);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['https', 'http'], true);
    }

    /**
     * @return list<string>
     */
    private static function resolveAllIps(string $host): array
    {
        $ips = [];

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip']) && is_string($record['ip'])) {
                        $ips[] = $record['ip'];
                    }
                    if (! empty($record['ipv6']) && is_string($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        if (empty($ips)) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                foreach ($v4 as $ip) {
                    if (is_string($ip)) {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }

    private static function isObfuscatedNumericHost(string $host): bool
    {
        // Integer tunggal desimal (mis. 2130706433) atau hex (mis. 0x7f000001)
        if (preg_match('/^(0x[0-9a-f]+|\d+)$/i', $host)) {
            return true;
        }

        // Hanya periksa jika SEMUA label berbentuk angka desimal/oktal atau hex 0x...
        // (agar domain valid seperti cafe.de tidak ikut terblokir)
        $labels = explode('.', $host);
        if (count($labels) < 2 || count($labels) > 4) {
            return false;
        }

        foreach ($labels as $label) {
            if (! preg_match('/^(0x[0-9a-f]+|\d+)$/i', $label)) {
                return false;
            }
        }

        // IPv4 shorthand seperti 127.1 atau 127.0.1
        if (count($labels) !== 4) {
            return true;
        }

        // IPv4 4-oktet dengan prefix hex (0x) atau leading zero oktal (mis. 0177.0.0.1)
        foreach ($labels as $label) {
            if (str_starts_with(strtolower($label), '0x') || (strlen($label) > 1 && str_starts_with($label, '0'))) {
                return true;
            }
        }

        return false;
    }

    private static function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Cek tambahan untuk IPv4-mapped IPv6 (mis. ::ffff:127.0.0.1 atau ::ffff:7f00:1)
        $lower = strtolower($ip);
        if (str_starts_with($lower, '::ffff:')) {
            $mapped = substr($lower, 7);
            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
            }
            $packed = @inet_pton($lower);
            if ($packed !== false && strlen($packed) === 16) {
                $v4 = @inet_ntop(substr($packed, 12, 4));
                if ($v4 !== false) {
                    return filter_var($v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
                }
            }
        }

        return true;
    }

    /**
     * @return array{valid: false, url: null, message: string}
     */
    private static function reject(string $message): array
    {
        return ['valid' => false, 'url' => null, 'message' => $message];
    }
}
