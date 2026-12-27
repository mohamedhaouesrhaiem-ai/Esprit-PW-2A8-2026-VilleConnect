<?php
// Case anti-robot de Cloudflare (Turnstile), utilisée à l'inscription et pour « mot de passe oublié ».
// ATTENTION : ces deux clés sont les clés de TEST publiques de Cloudflare. Elles acceptent tout le monde.
// Pour une vraie protection : créer un site gratuit sur dash.cloudflare.com (Turnstile), ajouter « localhost »
// dans les domaines, puis remplacer les deux clés. Ne pas publier la vraie clé secrète sur GitHub.
return [
    'site_key' => '1x00000000000000000000AA',
    'secret_key' => '1x0000000000000000000000000000000AA',
];
