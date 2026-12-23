<?php
class CaptchaController extends Controller
{
    /** index.php?page=captcha : renvoie le jeton en JSON (après un court délai). */
    public function image()
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        $token = Captcha::reveal();
        if ($token === null) {
            echo json_encode(['ok' => false, 'attendre' => true]);
        } else {
            echo json_encode(['ok' => true, 'token' => $token]);
        }
        exit;
    }
}
