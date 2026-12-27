<?php
// Modèle : copiez ce fichier sous le nom mail.php et remplissez-le.
// Gmail SMTP settings (used to send the confirmation e-mail when the admin confirms a booking).
// $smtp_pass must be a Google "App Password" (16 letters), NOT your normal Gmail password.
$smtp_host = 'smtp.gmail.com';
$smtp_port = 465;
$smtp_user = 'votre.compte@gmail.com';
$smtp_pass = '';
$smtp_from_name = 'VilleConnect';
// Mettre false uniquement en local si l'erreur "certificate verify failed" apparait.
$smtp_verify_ssl = false;
