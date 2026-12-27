<?php
// index.php?page=... -> contrôleur et action
return [
    'home'            => ['HomeController', 'index'],
    'signin'          => ['AuthController', 'signin'],
    'signup'          => ['AuthController', 'signup'],
    'logout'          => ['AuthController', 'logout'],
    'forgot-password' => ['AuthController', 'forgotPassword'],
    'reset-password'  => ['AuthController', 'resetPassword'],
    'captcha'         => ['CaptchaController', 'image'],
    'terms'           => ['PageController', 'terms'],
    'privacy'         => ['PageController', 'privacy'],
    'profile'         => ['ProfileController', 'show'],
    'profile-update'  => ['ProfileController', 'update'],
    'photo-update'    => ['ProfileController', 'updatePhoto'],
    'password-update' => ['ProfileController', 'updatePassword'],
];
