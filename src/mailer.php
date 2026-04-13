<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // CHANGE THESE
        $mail->Username = 'jennifer.maglinte@nmsc.edu.ph';
        $mail->Password = '123456';

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('jennifer.maglinte@nmsc.edu.ph', 'Dictionary App');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}