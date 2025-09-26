<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require realpath(__DIR__ . '/PHPMailer/src/PHPMailer.php');
require realpath(__DIR__ . '/PHPMailer/src/SMTP.php');
require realpath(__DIR__ . '/PHPMailer/src/Exception.php');

function sendEmail($toEmail, $subject, $templatePath, $replacements = [], $attachments = []): string
{
    $mail = new PHPMailer(true);

    try {
        // Configure SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'thetimevaultinfo@gmail.com'; // Your email
        $mail->Password = 'qhjz blqd ekol xbxl'; // Your app password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Set sender and recipient
        $mail->setFrom('thetimevaultinfo@gmail.com', 'Time Vault');
        $mail->addAddress($toEmail);

        // Load and customize the email template
        if (file_exists($templatePath)) {
            $body = file_get_contents($templatePath);
            foreach ($replacements as $key => $value) {
                $body = str_replace("{{{$key}}}", $value, $body);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            foreach ((array)$attachments as $attachment) {
                if (file_exists($attachment)) {
                    $mail->addAttachment($attachment);
                } else {
                    return "Could not access file: {$attachment}";
                }
            }


            // Send the email
            $mail->send();
            return "Email sent successfully to {$toEmail}!";
        } else {
            return "Template not found: {$templatePath}";
        }
    } catch (Exception $e) {
        return "Error sending email: {$mail->ErrorInfo}";
    }
}
