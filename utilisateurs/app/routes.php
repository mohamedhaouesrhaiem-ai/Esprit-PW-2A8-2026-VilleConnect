<?php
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
    'password-update' => ['ProfileController', 'updatePassword'],
    'users'           => ['UserController', 'index'],
    'user-role'       => ['UserController', 'changeRole'],
    'user-status'     => ['UserController', 'toggleStatus'],
    'user-delete'     => ['UserController', 'delete'],
];
