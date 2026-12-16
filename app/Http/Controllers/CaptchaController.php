<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class CaptchaController extends Controller
{
    private const CHARSET     = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const CODE_LENGTH = 6;
    private const TTL_SECONDS = 300;

    public function image(Request $request): Response
    {
        $code     = '';
        $maxIndex = strlen(self::CHARSET) - 1;
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CHARSET[random_int(0, $maxIndex)];
        }

        $request->session()->put('captcha_hash', Hash::make(strtoupper($code)));
        $request->session()->put('captcha_expires_at', time() + self::TTL_SECONDS);

        return response($this->renderSvg($code), 200, [
            'Content-Type'  => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ]);
    }

    public static function verify(Request $request, ?string $input): bool
    {
        $hash      = $request->session()->pull('captcha_hash');
        $expiresAt = (int) $request->session()->pull('captcha_expires_at', 0);

        if (! is_string($hash) || $hash === '' || time() > $expiresAt) {
            return false;
        }

        $cleanInput = strtoupper(trim((string) $input));
        if ($cleanInput === '') {
            return false;
        }

        return Hash::check($cleanInput, $hash);
    }

    private function renderSvg(string $code): string
    {
        $width  = 210;
        $height = 58;

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        $svg .= '<defs><linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">';
        $svg .= '<stop offset="0%" stop-color="#f1f5f9"/><stop offset="100%" stop-color="#e2e8f0"/>';
        $svg .= '</linearGradient></defs>';
        $svg .= '<rect width="' . $width . '" height="' . $height . '" rx="8" fill="url(#bg)" stroke="#cbd5e1" stroke-width="1.5"/>';

        $lineColors = ['#94a3b8', '#64748b', '#c59b27', '#0b4619'];
        for ($i = 0; $i < 7; $i++) {
            $x1    = random_int(0, $width);
            $y1    = random_int(0, $height);
            $x2    = random_int(0, $width);
            $y2    = random_int(0, $height);
            $color = $lineColors[random_int(0, count($lineColors) - 1)];
            $svg  .= "<line x1='{$x1}' y1='{$y1}' x2='{$x2}' y2='{$y2}' stroke='{$color}' stroke-width='1.2' opacity='0.45'/>";
        }

        for ($i = 0; $i < 32; $i++) {
            $cx   = random_int(6, $width - 6);
            $cy   = random_int(6, $height - 6);
            $r    = random_int(1, 2);
            $svg .= "<circle cx='{$cx}' cy='{$cy}' r='{$r}' fill='#64748b' opacity='0.35'/>";
        }

        $textColors = ['#0f172a', '#0b4619', '#1e293b', '#7c2d12'];
        $len        = strlen($code);
        for ($i = 0; $i < $len; $i++) {
            $x     = 20 + ($i * 30) + random_int(-3, 3);
            $y     = random_int(35, 44);
            $rot   = random_int(-20, 20);
            $size  = random_int(23, 27);
            $color = $textColors[random_int(0, count($textColors) - 1)];
            $ch    = $code[$i];

            $svg .= "<text x='{$x}' y='{$y}' font-family='monospace' font-size='{$size}' font-weight='bold' fill='{$color}' transform='rotate({$rot} {$x} {$y})'>{$ch}</text>";
        }

        $svg .= '</svg>';

        return $svg;
    }
}
