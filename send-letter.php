<?php

require 'includes/send-email.php';  // Function to send emails
require 'includes/db-connect.php';  // Database connection
global $conn;

// Get the current date in the necessary format
$current_date = date('Y-m-d');

// Query to get emails scheduled for today and their attachments
$query = "
    SELECT 
        email_queue.id AS queue_id,
        email_queue.letter_id AS letter_id, 
        email_queue.audio_id AS audio_id,
        email_queue.media_id AS media_id,
        email_queue.send_at, 
        email_queue.send_to,
        letters.content AS letter_content,
        audios.file_path AS audio_path,
        media.file_path AS media_path,
        users.username
    FROM 
        email_queue
    LEFT JOIN 
        letters ON email_queue.letter_id = letters.id
    LEFT JOIN 
        audios ON email_queue.audio_id = audios.id
    LEFT JOIN
        media ON email_queue.media_id = media.id
    LEFT JOIN 
        users ON email_queue.user_id = users.id
    WHERE 
        email_queue.is_sent = false 
        AND DATE(email_queue.send_at) = '$current_date'
";

$result = mysqli_query($conn, $query);


// Process each email
while ($row = mysqli_fetch_assoc($result)) {
    $queue_id = $row['queue_id'];
    $send_to = $row['send_to'];
    $username = $row['username'];
    $letter_id = $row['letter_id'] ?? null;
    $audio_id = $row['audio_id'] ?? null;
    $media_id = $row['media_id'] ?? null;
    $attachments = [];

    if($letter_id) {
        $content = $row['letter_content'];
        $templatePath = realpath(__DIR__ . '/templates/emails/modern-email.html');
        $subject = 'Timevault letter';
    } elseif ($audio_id) {
        $content = 'An audio message is attached.';
        $templatePath = realpath(__DIR__ . '/templates/emails/elegant-email.html');
        $subject = 'Timevault audio';
        $attachments = [realpath(__DIR__ . '/uploads/audios/' . $row['audio_path'])];
    }elseif ($media_id) {
        $content = 'Media is attached.';
        $templatePath = realpath(__DIR__ . '/templates/emails/playful-email.html');
        $subject = 'Timevault media';
        $attachments = array_map(function($path) {
            return realpath(__DIR__ . '/uploads/media/' . $path);
        }, explode(',', $row['media_path']));

    }
    else {
        continue;
    }

    $replacements = [
        'sender' => $username,
        'to_address' => $send_to,
        'content' => $content
    ];

    // Send Email
    $sent = sendEmail($send_to, $subject, $templatePath, $replacements, $attachments);

    if ($sent) {
        // Update `is_sent` status to true
        $updateQuery = "UPDATE email_queue SET is_sent = true WHERE id = $queue_id";
        mysqli_query($conn, $updateQuery);

        if ($letter_id) {
            $updateQuery = "UPDATE letters SET is_sent = true WHERE id = $letter_id";
        }
        mysqli_query($conn, $updateQuery);
    }
    echo $sent;


}
