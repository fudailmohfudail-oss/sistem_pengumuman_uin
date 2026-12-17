<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    private const CHARSET     = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const CODE_LENGTH = 6;
    private const TTL_SECONDS = 300;
    private const WIDTH       = 220;
    private const HEIGHT      = 60;

    /**
     * Matriks glif bitmap 5x7 untuk CHARSET sehingga tidak bergantung pada file font TTF
     * dan tidak pernah mencetak teks plaintext (<text>) ke dalam XML/SVG.
     *
     * @var array<string, list<string>>
     */
    private const GLYPHS = [
        'A' => ['01110', '10001', '10001', '11111', '10001', '10001', '10001'],
        'B' => ['11110', '10001', '10001', '11110', '10001', '10001', '11110'],
        'C' => ['01111', '10000', '10000', '10000', '10000', '10000', '01111'],
        'D' => ['11110', '10001', '10001', '10001', '10001', '10001', '11110'],
        'E' => ['11111', '10000', '10000', '11110', '10000', '10000', '11111'],
        'F' => ['11111', '10000', '10000', '11110', '10000', '10000', '10000'],
        'G' => ['01111', '10000', '10000', '10111', '10001', '10001', '01110'],
        'H' => ['10001', '10001', '10001', '11111', '10001', '10001', '10001'],
        'J' => ['00111', '00010', '00010', '00010', '10010', '10010', '01100'],
        'K' => ['10001', '10010', '10100', '11000', '10100', '10010', '10001'],
        'L' => ['10000', '10000', '10000', '10000', '10000', '10000', '11111'],
        'M' => ['10001', '11011', '10101', '10101', '10001', '10001', '10001'],
        'N' => ['10001', '11001', '10101', '10011', '10001', '10001', '10001'],
        'P' => ['11110', '10001', '10001', '11110', '10000', '10000', '10000'],
        'Q' => ['01110', '10001', '10001', '10001', '10101', '10010', '01101'],
        'R' => ['11110', '10001', '10001', '11110', '10100', '10010', '10001'],
        'S' => ['01111', '10000', '10000', '01110', '00001', '00001', '11110'],
        'T' => ['11111', '00100', '00100', '00100', '00100', '00100', '00100'],
        'U' => ['10001', '10001', '10001', '10001', '10001', '10001', '01110'],
        'V' => ['10001', '10001', '10001', '10001', '10001', '01010', '00100'],
        'W' => ['10001', '10001', '10001', '10101', '10101', '11011', '10001'],
        'X' => ['10001', '10001', '01010', '00100', '01010', '10001', '10001'],
        'Y' => ['10001', '10001', '01010', '00100', '00100', '00100', '00100'],
        'Z' => ['11111', '00001', '00010', '00100', '01000', '10000', '11111'],
        '2' => ['01110', '10001', '00001', '00110', '01000', '10000', '11111'],
        '3' => ['11110', '00001', '00001', '01110', '00001', '00001', '11110'],
        '4' => ['00010', '00110', '01010', '10010', '11111', '00010', '00010'],
        '5' => ['11111', '10000', '11110', '00001', '00001', '10001', '01110'],
        '6' => ['01110', '10000', '10000', '11110', '10001', '10001', '01110'],
        '7' => ['11111', '00001', '00010', '00100', '01000', '01000', '01000'],
        '8' => ['01110', '10001', '10001', '01110', '10001', '10001', '01110'],
        '9' => ['01110', '10001', '10001', '01111', '00001', '00001', '01110'],
    ];

    public function image(Request $request): Response
    {
        $code     = '';
        $maxIndex = strlen(self::CHARSET) - 1;
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CHARSET[random_int(0, $maxIndex)];
        }

        $request->session()->put('captcha_hash', self::hashCode($code));
        $request->session()->put('captcha_expires_at', time() + self::TTL_SECONDS);

        $headers = [
            'Cache-Control'          => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'                 => 'no-cache',
            'Expires'                => '0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            $png = $this->renderPng($code);
            if ($png !== null) {
                $headers['Content-Type'] = 'image/png';
                return response($png, 200, $headers);
            }
        }

        $headers['Content-Type'] = 'image/svg+xml; charset=utf-8';
        return response($this->renderVectorSvg($code), 200, $headers);
    }

    public static function verify(Request $request, ?string $input): bool
    {
        $hash      = $request->session()->pull('captcha_hash');
        $expiresAt = (int) $request->session()->pull('captcha_expires_at', 0);

        if (! is_string($hash) || $hash === '' || time() > $expiresAt) {
            return false;
        }

        $cleanInput = strtoupper(trim((string) $input));
        if (! preg_match('/^[A-Z0-9]{6}$/', $cleanInput)) {
            return false;
        }

        return hash_equals($hash, self::hashCode($cleanInput));
    }

    private static function hashCode(string $code): string
    {
        $key = (string) config('app.key', 'captcha-fallback-key');
        return hash_hmac('sha256', strtoupper($code), $key);
    }

    private function renderPng(string $code): ?string
    {
        $w  = self::WIDTH;
        $h  = self::HEIGHT;
        $im = imagecreatetruecolor($w, $h);
        if (! $im) {
            return null;
        }

        // Latar belakang gradien lembut
        for ($y = 0; $y < $h; $y++) {
            $ratio = $y / max(1, $h - 1);
            $r     = (int) round(241 - (15 * $ratio));
            $g     = (int) round(245 - (13 * $ratio));
            $b     = (int) round(249 - (9 * $ratio));
            $col   = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $w, $y, $col);
        }

        // Garis noise latar belakang
        $linePalette = [
            imagecolorallocate($im, 148, 163, 184),
            imagecolorallocate($im, 100, 116, 139),
            imagecolorallocate($im, 197, 155, 39),
            imagecolorallocate($im, 11, 70, 25),
        ];
        for ($i = 0; $i < 9; $i++) {
            imageline(
                $im,
                random_int(0, $w),
                random_int(0, $h),
                random_int(0, $w),
                random_int(0, $h),
                $linePalette[random_int(0, count($linePalette) - 1)]
            );
        }

        // Titik-titik noise
        $dotColor = imagecolorallocate($im, 100, 116, 139);
        for ($i = 0; $i < 160; $i++) {
            imagesetpixel($im, random_int(2, $w - 3), random_int(2, $h - 3), $dotColor);
        }

        // Gambar karakter dengan rotasi, pergeseran, dan jitter piksel
        $textPalette = [
            imagecolorallocate($im, 15, 23, 42),
            imagecolorallocate($im, 11, 70, 25),
            imagecolorallocate($im, 30, 41, 59),
            imagecolorallocate($im, 124, 45, 18),
        ];
        $cell = 4;
        $len  = strlen($code);
        for ($i = 0; $i < $len; $i++) {
            $glyph = self::GLYPHS[$code[$i]] ?? null;
            if (! $glyph) {
                continue;
            }
            $cx    = 24 + ($i * 33) + random_int(-3, 3);
            $cy    = 30 + random_int(-5, 5);
            $angle = deg2rad(random_int(-18, 18));
            $cos   = cos($angle);
            $sin   = sin($angle);
            $color = $textPalette[random_int(0, count($textPalette) - 1)];

            for ($row = 0; $row < 7; $row++) {
                for ($col = 0; $col < 5; $col++) {
                    if ($glyph[$row][$col] !== '1') {
                        continue;
                    }
                    $lx = ($col - 2.0) * $cell;
                    $ly = ($row - 3.0) * $cell;
                    $rx = (int) round($cx + ($lx * $cos) - ($ly * $sin));
                    $ry = (int) round($cy + ($lx * $sin) + ($ly * $cos));
                    imagefilledrectangle($im, $rx - 2, $ry - 2, $rx + 2, $ry + 2, $color);
                }
            }
        }

        // Border tipis
        $border = imagecolorallocate($im, 203, 213, 225);
        imagerectangle($im, 0, 0, $w - 1, $h - 1, $border);

        ob_start();
        imagepng($im, null, 6);
        $data = ob_get_clean();
        unset($im);

        return is_string($data) ? $data : null;
    }

    /**
     * Fallback SVG berbasis vektor/persegi panjang (tanpa tag <text>) bila ekstensi GD tidak aktif.
     */
    private function renderVectorSvg(string $code): string
    {
        $w = self::WIDTH;
        $h = self::HEIGHT;

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        $svg .= '<rect width="' . $w . '" height="' . $h . '" rx="8" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1.5"/>';

        $lineColors = ['#94a3b8', '#64748b', '#c59b27', '#0b4619'];
        for ($i = 0; $i < 9; $i++) {
            $x1    = random_int(0, $w);
            $y1    = random_int(0, $h);
            $x2    = random_int(0, $w);
            $y2    = random_int(0, $h);
            $color = $lineColors[random_int(0, count($lineColors) - 1)];
            $svg  .= "<line x1='{$x1}' y1='{$y1}' x2='{$x2}' y2='{$y2}' stroke='{$color}' stroke-width='1.3' opacity='0.5'/>";
        }

        for ($i = 0; $i < 45; $i++) {
            $cx   = random_int(6, $w - 6);
            $cy   = random_int(6, $h - 6);
            $r    = random_int(1, 2);
            $svg .= "<circle cx='{$cx}' cy='{$cy}' r='{$r}' fill='#64748b' opacity='0.35'/>";
        }

        $textColors = ['#0f172a', '#0b4619', '#1e293b', '#7c2d12'];
        $cell       = 4;
        $len        = strlen($code);
        for ($i = 0; $i < $len; $i++) {
            $glyph = self::GLYPHS[$code[$i]] ?? null;
            if (! $glyph) {
                continue;
            }
            $cx    = 24 + ($i * 33) + random_int(-3, 3);
            $cy    = 30 + random_int(-5, 5);
            $rot   = random_int(-18, 18);
            $color = $textColors[random_int(0, count($textColors) - 1)];
            $svg  .= "<g transform='translate({$cx} {$cy}) rotate({$rot})' fill='{$color}'>";
            for ($row = 0; $row < 7; $row++) {
                for ($col = 0; $col < 5; $col++) {
                    if ($glyph[$row][$col] === '1') {
                        $x    = ($col - 2) * $cell - 2;
                        $y    = ($row - 3) * $cell - 2;
                        $svg .= "<rect x='{$x}' y='{$y}' width='4.2' height='4.2'/>";
                    }
                }
            }
            $svg .= '</g>';
        }

        $svg .= '</svg>';
        return $svg;
    }
}
