<?php
class CaptchaController extends Controller
{
    /** index.php?page=captcha  (&refresh=1 pour obtenir un nouveau code) */
    public function image()
    {
        if (!Captcha::usesImage()) {
            http_response_code(404);
            exit;
        }
        $challenge = isset($_GET['refresh']) ? Captcha::generate() : Captcha::current();
        if ($challenge['mode'] !== 'image') {
            $challenge = Captcha::generate();
        }
        Captcha::outputImage($challenge['answer']);
    }
}
