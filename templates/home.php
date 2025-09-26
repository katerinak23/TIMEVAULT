<?php
// Check if the user is logged in
session_start();

// Check if the user is logged in
if (isset($_SESSION['user_id'])) {
    // Check if the user is an admin or normal user
    if ($_SESSION['role'] == 'admin') {
        // Include the admin navbar
        include 'adminnavbar.php';
    } else {
        // Include the normal user navbar
        include 'usernavbar.php';
    }
} else {
    // Include the navbar for not logged in users
    include 'navbar.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timevault - Home</title>
    <style>
        @import url('https://fonts.cdnfonts.com/css/inspiration');

        body {
            margin: 0;
            font-family: 'Arial', sans-serif;
            background-image: url("Images/bg.jpeg");
            background-size: cover;
            background-position: center;
            color: #333;
            line-height: 1.6;
        }

        header {
            padding: 5em 2em;
            text-align: center;
            background-image: url("Images/bg2.jpeg");
            background-size: cover;
            background-repeat: no-repeat;
            border-radius: 10px;
            margin: 20px;
            color: #fff;
        }

        header h1 {
            font-family: 'Calibri', cursive;
            font-size: 50px;
            color: rgba(140, 6, 6);
            margin-bottom: 20px;
            text-shadow: 2px 2px rgba(156, 79, 79);
        }

        header p {
            font-size: 1.2em;
            margin-bottom: 1em;
            color: #fff;
            max-width: 800px;
        }

        section {
            padding: 4em 2em;
        }

        .steps, .benefits {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 2em;
        }

        .step, .benefit {
            background: rgba(255, 255, 255, 0.8);
            padding: 2em;
            border-radius: 10px;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
            width: 200px;
            text-align: center;
            transition: transform 0.3s ease-in-out;
        }

        .step:hover, .benefit:hover {
            transform: scale(1.05);
        }

        .step h3, .benefit h3 {
            font-size: 22px;
            margin-bottom: 1em;
            color: #b30000;
        }

        footer {
            text-align: center;
            padding: 2em 0;
            background: rgba(0, 0, 0, 0.8);
            color: #fff;
        }

        footer p {
            font-size: 1.2em;
        }

        /* Container for steps */
        .steps-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.7);
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

    </style>
</head>
<body>

<header>
    <h1>Welcome to Timevault</h1>
    <p>Your future letters, delivered on your terms. Experience a new way to communicate with our unique platform.</p>
</header>

<section class="steps-container">
    <h2 style="text-align:center; margin-bottom: 2em; color: #b30000;">Simple Steps</h2>
    <div class="steps">
        <div class="step">
            <h3>Sign Up</h3>
            <p>Create your account in just a few clicks. Choose between user or admin settings to suit your needs.</p>
        </div>
        <div class="step">
            <h3>Compose Your Letter</h3>
            <p>Write your letter with our user-friendly editor. Add attachments and decide on your preferred delivery method—anonymously or publicly.</p>
        </div>
        <div class="step">
            <h3>Schedule for Delivery</h3>
            <p>Select the date for your letter to be sent. With our scheduling options, you can plan your messages well in advance.</p>
        </div>
    </div>
</section>
<br>

<section class="steps-container">
    <h2 style="text-align:center; margin-bottom: 2em; color: #b30000;">Unlock Exclusive Benefits</h2>
    <div class="benefits">
        <div class="benefit">
            <h3>Premium Features</h3>
            <p>Upgrade to premium for enhanced features that elevate your experience.</p>
        </div>
        <div class="benefit">
            <h3>Send Audio</h3>
            <p>Record and send audio messages to make your communication more personal.</p>
        </div>
        <div class="benefit">
            <h3>Send Media</h3>
            <p>Create recaps and send media to make your communication more visual.</p>
        </div>
    </div>
</section>

<footer>
    <p>&copy; 2025 Timevault. All Rights Reserved.</p>
</footer>

</body>
</html>
