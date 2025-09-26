<?php

global $conn;
// Helper Functions
function generateVerificationCode($length = 6): int {
    return random_int(pow(10, $length - 1), pow(10, $length) - 1);
}


function sendVerificationEmail($email, $username,  $code) {
    $toEmail = $email;
    $subject = 'Your Password Reset Code';
    $templatePath = '../templates/emails/password-reset-email.html';
    $replacements = [
        'username' => $username,
        'verification_code' => $code,
    ];

    sendEmail($toEmail, $subject, $templatePath, $replacements, $attachments = []);

}

// Handle Reset Request
if (isset($_POST['forgotPasswordEmail'])) {
    $email = $_POST['forgotPasswordEmail'];

    // Check if the email exists
    $query = "SELECT id, username FROM users WHERE email = ?";
    $stmt = mysqli_stmt_init($conn);
    if (mysqli_stmt_prepare($stmt, $query)) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $verificationCode = generateVerificationCode();
            $_SESSION['password_reset'] = [
                'code' => $verificationCode,
                'expires_at' => time() + (15 * 60), // 15 minutes
                'email' => $email
            ];
            sendVerificationEmail($email, $row['username'], $verificationCode);
            $_SESSION['forgot_password_message'] = "A verification code has been sent to your email.";
            header("Location: login.php?verification=1");
            exit();
        } else {
            $_SESSION['forgot_password_error'] = "No account found with that email.";
            header("Location: login.php?verification=1");
            exit();
        }
    }
}

// Handle Code Verification
if (isset($_POST['verificationCode'])) {
    $inputCode = $_POST['verificationCode'];
    if (!isset($_SESSION['password_reset'])) {
        $_SESSION['verification_error'] = "A verification code has been sent to your email.";
        header("Location: login.php");
        exit();
    } else {
        $storedCode = $_SESSION['password_reset']['code'];
        $expiresAt = $_SESSION['password_reset']['expires_at'];

        if (time() > $expiresAt) {
            unset($_SESSION['password_reset']);
            $_SESSION['verification_error'] = "The verification code has expired.";
            header("Location: login.php");
            exit();
        } elseif ($inputCode == $storedCode) {
            $_SESSION['verification_message'] = "Verification code is valid. You can now reset your password.";
            header("Location: login.php?reset_password=1");
            exit();
        } else {
            $_SESSION['verification_error'] = "Invalid verification code. Please resend a new code to your email.";
            header("Location: login.php?forgot_password=1");
            exit();
        }
    }
}

// Handle Password Reset
if (isset($_POST['newPassword']) && isset($_SESSION['password_reset'])) {


    $newPassword = password_hash($_POST['newPassword'], PASSWORD_DEFAULT);

    // Update password in the database
    $email = $_SESSION['password_reset']['email'];
    $query = "UPDATE users SET password = ? WHERE email = ?";
    $stmt = mysqli_stmt_init($conn);
    if (mysqli_stmt_prepare($stmt, $query)) {
        mysqli_stmt_bind_param($stmt, "ss", $newPassword, $email);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            unset($_SESSION['password_reset']);
            $_SESSION['reset_password_message'] = "Password reset successful! Try logging in.";
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['reset_password_error'] = "Error resetting password. Please try again.";
            header("Location: login.php?reset_password=1");
            exit();
        }

    }
}
