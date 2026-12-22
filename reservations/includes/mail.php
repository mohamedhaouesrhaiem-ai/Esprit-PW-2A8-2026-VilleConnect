<?php
// Gmail SMTP settings (used to send the confirmation e-mail when the admin confirms a booking).
// $smtp_pass must be a Google "App Password" (16 letters), NOT your normal Gmail password.
$smtp_host = 'smtp.gmail.com';
$smtp_port = 465;
$smtp_user = 'ville.connectt@gmail.com';
$smtp_pass = 'aott evei tjtf glay';
$smtp_from_name = 'VilleConnect';
// Mettre false uniquement en local si l'erreur "certificate verify failed" apparait.
$smtp_verify_ssl = false;

// Sends the confirmation e-mail through Gmail SMTP (port 465 SSL, or 587 STARTTLS).
// No library needed: PHP talks directly to the Gmail server.

// Read the answer of the SMTP server (it can have several lines).
function smtp_read($socket)
{
    $reply = '';

    while ($line = fgets($socket, 515)) {
        $reply .= $line;

        // The last line of an answer has a space after the 3-digit code.
        if (substr($line, 3, 1) === ' ') {
            break;
        }
    }

    return $reply;
}

// Send one command and check the answer code. Returns '' if OK, or the error text.
function smtp_step($socket, $command, $expected_code)
{
    fwrite($socket, $command . "\r\n");
    $reply = smtp_read($socket);

    if (substr($reply, 0, 3) !== $expected_code) {
        return 'erreur SMTP : ' . trim($reply);
    }

    return '';
}

// Returns '' when the e-mail was sent, or a text explaining the problem.
function send_confirmation_email($to_email, $to_name, $venue_name, $booking_date)
{
    global $smtp_host, $smtp_port, $smtp_user, $smtp_pass, $smtp_from_name, $smtp_verify_ssl;

    if ($smtp_pass === '') {
        return 'le mot de passe SMTP n\'est pas configuré dans config.php.';
    }

    // Remove line breaks so nobody can inject extra e-mail headers.
    $to_name = str_replace(["\r", "\n"], ' ', $to_name);
    $to_email = str_replace(["\r", "\n"], '', $to_email);

    // PHP needs the openssl extension to talk to Gmail.
    if (!extension_loaded('openssl')) {
        return 'l\'extension PHP openssl est désactivée (dans php.ini, enlever le ; devant extension=openssl, puis redémarrer Apache).';
    }

    // Port 465 = secure from the start. Port 587 = normal connection, then STARTTLS.
    $secure_from_start = ($smtp_port == 465);
    $prefix = $secure_from_start ? 'ssl://' : 'tcp://';

    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => $smtp_verify_ssl,
            'verify_peer_name' => $smtp_verify_ssl
        ]
    ]);
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client(
        $prefix . $smtp_host . ':' . $smtp_port,
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!$socket) {
        // Give the real reason: error text, or PHP's last warning if the text is empty.
        $last = error_get_last();
        $detail = $errstr;
        if ($detail === '' && $last) {
            $detail = $last['message'];
        }
        return 'connexion à ' . $smtp_host . ':' . $smtp_port . ' impossible (' . $detail . ' / code ' . $errno . ').';
    }

    stream_set_timeout($socket, 15);

    // The server must greet us with code 220.
    $reply = smtp_read($socket);
    if (substr($reply, 0, 3) !== '220') {
        fclose($socket);
        return 'réponse inattendue du serveur : ' . trim($reply);
    }

    // Hello. With port 587, switch to a secure connection (STARTTLS), then say hello again.
    $error = smtp_step($socket, 'EHLO localhost', '250');

    if ($error === '' && !$secure_from_start) {
        $error = smtp_step($socket, 'STARTTLS', '220');

        if ($error === '') {
            if (@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $error = smtp_step($socket, 'EHLO localhost', '250');
            } else {
                $error = 'échec du chiffrement TLS (essayez $smtp_verify_ssl = false; dans config.php).';
            }
        }
    }

    if ($error !== '') {
        fclose($socket);
        return $error;
    }

    // The e-mail content.
    $subject = 'Confirmation de votre réservation - ' . $venue_name;
    $body = "Bonjour $to_name,\r\n\r\n"
          . "Votre réservation est confirmée.\r\n\r\n"
          . "Établissement : $venue_name\r\n"
          . 'Date : ' . date('d/m/Y', strtotime($booking_date)) . "\r\n"
          . 'Heure : ' . date('H:i', strtotime($booking_date)) . "\r\n\r\n"
          . "À bientôt,\r\nL'équipe VilleConnect\r\n";

    $message = 'From: ' . $smtp_from_name . ' <' . $smtp_user . ">\r\n"
             . 'To: ' . $to_email . "\r\n"
             . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
             . "MIME-Version: 1.0\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n"
             . "Content-Transfer-Encoding: base64\r\n"
             . "\r\n"
             . chunk_split(base64_encode($body));

    // Each step: the command to send and the code the server must answer.
    $steps = [
        ['AUTH LOGIN', '334'],
        [base64_encode($smtp_user), '334'],
        [base64_encode($smtp_pass), '235'],
        ['MAIL FROM:<' . $smtp_user . '>', '250'],
        ['RCPT TO:<' . $to_email . '>', '250'],
        ['DATA', '354'],
        [$message . "\r\n.", '250']
    ];

    foreach ($steps as $step) {
        $error = smtp_step($socket, $step[0], $step[1]);

        if ($error !== '') {
            fclose($socket);
            return $error;
        }
    }

    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    return '';
}