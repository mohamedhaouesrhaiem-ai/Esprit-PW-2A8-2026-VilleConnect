<?php
/**
 * CAPTCHA auto-hébergé (aucun service externe, aucune clé API).
 *  - mode "image" : code de 5 caractères dessiné avec GD (extension activée par défaut dans XAMPP/WAMP)
 *  - mode "math"  : petite opération à résoudre, utilisé automatiquement si GD n'est pas disponible
 * La réponse est stockée en session, expire après 10 minutes et ne peut servir qu'une seule fois.
 */
class Captcha
{
    private const TTL = 600;
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sans I, O, 0, 1 (ambigus)

    public static function usesImage(): bool
    {
        return function_exists('imagecreatetruecolor') && function_exists('imagepng');
    }

    /** Crée un nouveau défi et le mémorise en session. */
    public static function generate(): array
    {
        if (self::usesImage()) {
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $challenge = ['mode' => 'image', 'answer' => $code, 'question' => ''];
        } else {
            $a = random_int(2, 9);
            $b = random_int(1, 9);
            if (random_int(0, 1) === 1) {
                $challenge = ['mode' => 'math', 'answer' => (string) ($a + $b), 'question' => "Combien font $a + $b ?"];
            } else {
                $big = max($a, $b);
                $small = min($a, $b);
                $challenge = ['mode' => 'math', 'answer' => (string) ($big - $small), 'question' => "Combien font $big - $small ?"];
            }
        }
        $_SESSION['captcha'] = $challenge + ['time' => time()];
        return $challenge;
    }

    /** Défi courant (le crée s'il n'existe pas ou s'il a expiré). */
    public static function current(): array
    {
        $c = $_SESSION['captcha'] ?? null;
        if (!$c || time() - $c['time'] > self::TTL) {
            return self::generate();
        }
        return $c;
    }

    /** Vérifie la réponse. Le défi est détruit dans tous les cas (usage unique). */
    public static function verify(string $input): bool
    {
        $c = $_SESSION['captcha'] ?? null;
        unset($_SESSION['captcha']);
        if (!$c || time() - $c['time'] > self::TTL) {
            return false;
        }
        $input = preg_replace('/\s+/', '', $input);
        if ($input === '') {
            return false;
        }
        return hash_equals(strtoupper($c['answer']), strtoupper($input));
    }

    /** Envoie l'image PNG du défi courant (mode image uniquement). */
    public static function outputImage(string $code): void
    {
        $scale = 3;                       // on dessine en petit (police GD 9x15) puis on agrandit x3
        $sw = 54; $sh = 18;
        $w = $sw * $scale; $h = $sh * $scale;   // 162 x 54
        $small = imagecreatetruecolor($sw, $sh);
        $bg = imagecolorallocate($small, 242, 247, 250);
        imagefilledrectangle($small, 0, 0, $sw, $sh, $bg);

        $len = strlen($code);
        for ($i = 0; $i < $len; $i++) {
            $color = imagecolorallocate($small, random_int(5, 70), random_int(40, 90), random_int(70, 130));
            imagestring($small, 5, 2 + $i * 10 + random_int(0, 1), random_int(0, 3), $code[$i], $color);
        }

        $img = imagecreatetruecolor($w, $h);
        imagecopyresampled($img, $small, 0, 0, 0, 0, $w, $h, $sw, $sh);
        imagedestroy($small);

        // bruit : lignes et points
        for ($i = 0; $i < 4; $i++) {
            $c = imagecolorallocate($img, random_int(120, 200), random_int(120, 200), random_int(120, 200));
            imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
        }
        for ($i = 0; $i < 150; $i++) {
            $c = imagecolorallocate($img, random_int(100, 220), random_int(100, 220), random_int(100, 220));
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        imagepng($img);
        imagedestroy($img);
    }
}
