<?php

include('db-connect.php');
global $conn;
function generateToken(): string
{
    return bin2hex(random_bytes(32));
}

function setToken($conn, $user_id, $token)
{
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));

    // Check if a token already exists for the user
    $query = "SELECT * FROM user_tokens WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare statement: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException('Failed to execute statement: ' . mysqli_stmt_error($stmt));
    }
    $result = mysqli_stmt_get_result($stmt);

    // If token exists, update it
    if (mysqli_num_rows($result) > 0) {
        $query = "UPDATE user_tokens SET token = ?, expiry_date = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new RuntimeException('Failed to prepare statement: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "ssi", $token, $expires_at, $user_id);
    } else {
        // If token does not exist, insert a new token
        $query = "INSERT INTO user_tokens (user_id, token, expiry_date) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new RuntimeException('Failed to prepare statement: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "iss", $user_id, $token, $expires_at);
    }

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException('Failed to execute statement: ' . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);

    // Set the cookie
    if (setcookie('remember_me', $token, time() + (30 * 24 * 60 * 60), "/", "", false, false)) {
        echo "Token generated and stored successfully.";
    } else {
        throw new RuntimeException('Failed to set cookie.');
    }
}



function validateToken($mysqli, $token)
{
    $query = "SELECT user_id FROM user_tokens WHERE token = ? AND expiry_date > NOW()";
    $stmt = mysqli_prepare($mysqli, $query);

    if (!$stmt) {
        throw new RuntimeException('Failed to prepare statement: ' . mysqli_error($mysqli));
    }

    mysqli_stmt_bind_param($stmt, "s", $token);

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException('Failed to execute statement: ' . mysqli_stmt_error($stmt));
    }

    $result = mysqli_stmt_get_result($stmt);
    $userId = null;

    if ($row = mysqli_fetch_assoc($result)) {
        $userId = $row['user_id'];
    }

    mysqli_stmt_close($stmt);

    return $userId;
}
?>

