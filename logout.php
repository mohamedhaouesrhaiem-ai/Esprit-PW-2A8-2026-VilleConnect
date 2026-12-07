<?php
require 'config.php';

// Empty the session and go back to the home page.
$_SESSION = [];
session_destroy();

header('Location: index.php');
exit;
