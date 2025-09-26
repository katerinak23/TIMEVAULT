<?php
require "includes/db-connect.php";
global $conn;

if (isset($_GET['code'])) {
    $verificationCode = $_GET['code'];

    // Use prepared statements to prevent SQL injection
    $query = "SELECT email, activated, id FROM users WHERE verification_code = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $verificationCode);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $email, $activated, $user_id);
    mysqli_stmt_fetch($stmt);

    if ($email) {
        mysqli_stmt_close($stmt);

        if ($activated == 1) {
            $activationStatus = "Your account is already verified. You can log in.";
        }else {

            $updateQuery = "UPDATE users SET activated = 1 WHERE verification_code = ?";
            $updateStmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($updateStmt, "s", $verificationCode);
            mysqli_stmt_execute($updateStmt);

            // Check if update was successful
            if (mysqli_stmt_affected_rows($updateStmt) > 0) {
                $activation_success_sql = "INSERT INTO activity_log (user_id, activity) VALUES ($user_id, 'Actiovation with email successful')";
                mysqli_query($conn, $activation_success_sql);
                $activationStatus = "Email verified successfully! Redirecting to login page...";
                header("Refresh: 3; url=templates/login.php");
            } else {
                $activationStatus = "Error activating your account. Please try again.";
            }

            mysqli_stmt_close($updateStmt);
        }
    } else {
        $activationStatus = "Invalid or expired verification code.";
    }
} else {
    $activationStatus = "No verification code provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirmation Status - Timevault</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            box-sizing: border-box;
        }
        .title {
            font-size: 24px;
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }
        .message {
            text-align: center;
            font-size: 16px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1 class="title">Confirmation Status</h1>
    <p class="message"><?php echo $activationStatus; ?></p>
</div>
</body>
</html>