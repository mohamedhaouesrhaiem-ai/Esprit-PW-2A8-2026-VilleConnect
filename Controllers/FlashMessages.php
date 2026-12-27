<?php
/**
 * Fonctions communes aux contrôleurs du module Signalements :
 * messages flash, protection CSRF et redirection.
 * Les clés de session sont préfixées par "sig_" pour ne pas gêner les autres modules.
 */
trait FlashMessages
{
    protected function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /** Enregistre un message affiché une seule fois sur la prochaine page. */
    protected function setFlash(string $type, string $message): void
    {
        $this->startSession();
        $_SESSION['sig_flash'] = ['type' => $type, 'message' => $message];
    }

    /** Lit puis supprime le message flash. */
    protected function pullFlash(): ?array
    {
        $this->startSession();
        $flash = $_SESSION['sig_flash'] ?? null;
        unset($_SESSION['sig_flash']);
        return $flash;
    }

    /** Jeton CSRF à placer dans un champ caché de chaque formulaire POST. */
    protected function csrfToken(): string
    {
        $this->startSession();
        if (empty($_SESSION['sig_csrf'])) {
            $_SESSION['sig_csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['sig_csrf'];
    }

    /** Vérifie le jeton CSRF reçu en POST. */
    protected function csrfValid(): bool
    {
        $this->startSession();
        $sent = $_POST['csrf'] ?? '';
        return is_string($sent) && !empty($_SESSION['sig_csrf']) && hash_equals($_SESSION['sig_csrf'], $sent);
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
