<?php
class Captcha
{
    public static function config(): array
    {
        return require __DIR__ . '/../../config/turnstile.php';
    }

    public static function siteKey(): string
    {
        return self::config()['site_key'];
    }

    public static function generate(): array
    {
        return ['mode' => 'turnstile', 'answer' => '', 'question' => ''];
    }

    public static function verify(string $input = ''): bool
    {
        $token = trim((string) ($_POST['cf-turnstile-response'] ?? ''));
        if ($token === '') {
            return false;
        }

        $donnees = http_build_query([
            'secret' => self::config()['secret_key'],
            'response' => $token,
            'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
        $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $donnees);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $reponse = curl_exec($ch);
            curl_close($ch);
        } else {
            $contexte = stream_context_create(['http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/x-www-form-urlencoded',
                'content' => $donnees,
                'timeout' => 10,
            ]]);
            $reponse = @file_get_contents($url, false, $contexte);
        }

        if ($reponse === false || $reponse === null) {
            return false;
        }
        $resultat = json_decode($reponse, true);
        return !empty($resultat['success']);
    }
}
